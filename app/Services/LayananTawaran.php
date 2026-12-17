<?php

namespace App\Services;

use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MinatTawaran;
use App\Models\TawaranJudul;
use App\Notifications\Pemberitahuan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Judul tawaran dosen. Tawaran langsung tampil (tanpa persetujuan Koordinator Skripsi); yang boleh menawarkan
 * hanya dosen yang memenuhi syarat PU dan kuota bimbingannya masih ada. Semua mahasiswa bisa melihat; yang
 * bisa menyatakan minat hanya yang sudah lulus Kompre, maksimal pengaturan tawaran.maks_minat minat aktif. Tawaran penuh tetap
 * tampil, tombol "Berminat" nonaktif. Mahasiswa terpilih mengajukan judul biasa (usulan PU = dosen penawar).
 */
class LayananTawaran
{
    public function __construct(protected BebanBimbingan $beban, protected LayananJudul $judul) {}

    /** Alasan dosen belum boleh membuat tawaran baru, null bila boleh. */
    public function alasanTidakBolehMenawarkan(Dosen $d): ?string
    {
        return $this->beban->alasanTidakBisa($d, 'pu');
    }

    /** @param array{judul: string, deskripsi: string, kbk: string, jalur: string, syarat: ?string, kuota: int} $data */
    public function simpan(Dosen $d, array $data, ?TawaranJudul $t = null): TawaranJudul
    {
        if ($t) {
            abort_unless($t->dosen_id === $d->id, 403);
            if ((int) $data['kuota'] < $t->terisi()) {
                throw ValidationException::withMessages(['tawaran.kuota' => 'Kuota tidak boleh kurang dari mahasiswa yang sudah dipilih ('.$t->terisi().').']);
            }
            $t->update($data);

            return $t;
        }
        if ($a = $this->alasanTidakBolehMenawarkan($d)) {
            throw ValidationException::withMessages(['tawaran.judul' => "Belum bisa membuat tawaran: {$a}."]);
        }

        return $d->tawaranJudul()->create($data + ['terbuka' => true]);
    }

    public function aturTerbuka(TawaranJudul $t, Dosen $d, bool $terbuka): void
    {
        abort_unless($t->dosen_id === $d->id, 403);
        $t->update(['terbuka' => $terbuka]);
    }

    /** @return list<string> alasan mahasiswa belum bisa menyatakan minat pada tawaran ini; kosong = bisa. */
    public function hambatanMinat(Mahasiswa $m, TawaranJudul $t): array
    {
        $alasan = [];
        if (! $m->lulusKompre()) {
            return ['Belum lulus Ujian Komprehensif.'];
        }
        if ($m->skripsiAktif()->exists()) {
            return ['Anda sudah punya judul skripsi aktif.'];
        }
        if ($m->minatTawaran()->where('status', 'dipilih')->exists()) {
            return ['Anda sudah terpilih di tawaran lain. Ajukan judulnya di Skripsi saya.'];
        }
        foreach ($this->judul->hambatan($m) as $h) {
            if ($h !== 'Belum lulus Ujian Komprehensif.') {
                $alasan[] = $h;
            }
        }
        if (! $t->terbuka) {
            $alasan[] = 'Tawaran sudah ditutup dosen.';
        } elseif ($t->penuh()) {
            $alasan[] = 'Kuota tawaran sudah penuh.';
        }
        if ($m->minatTawaran()->where('tawaran_judul_id', $t->id)->exists()) {
            $alasan[] = 'Anda sudah menyatakan minat pada tawaran ini.';
        } elseif ($m->minatTawaran()->where('status', 'menunggu')->count() >= (int) pengaturan('tawaran.maks_minat')) {
            $alasan[] = 'Maksimal '.pengaturan('tawaran.maks_minat').' minat yang menunggu sekaligus. Batalkan salah satu dulu.';
        }

        return $alasan;
    }

    public function minat(Mahasiswa $m, TawaranJudul $t, string $alasan): MinatTawaran
    {
        if ($h = $this->hambatanMinat($m, $t)) {
            throw ValidationException::withMessages(['alasanMinat' => implode(' ', $h)]);
        }
        if (mb_strlen(trim($alasan)) < 10) {
            throw ValidationException::withMessages(['alasanMinat' => 'Tulis alasan singkat (minimal 10 karakter).']);
        }
        $minat = $t->minat()->create(['mahasiswa_id' => $m->id, 'alasan' => trim($alasan), 'status' => 'menunggu']);
        $t->dosen->user?->notify(new Pemberitahuan('Peminat tawaran judul', "{$m->nama} ({$m->nim}) berminat pada \"{$t->judul}\".", route('dosen.tawaran'), 'send'));

        return $minat;
    }

    public function batalMinat(MinatTawaran $minat, Mahasiswa $m): void
    {
        abort_unless($minat->mahasiswa_id === $m->id && $minat->status === 'menunggu', 422);
        $minat->update(['status' => 'batal', 'diputuskan_at' => now()]);
    }

    /** Dosen memilih peminat. Minat lain mahasiswa itu batal; bila kuota penuh, peminat lain yang menunggu tidak dipilih. */
    public function pilih(MinatTawaran $minat, Dosen $d): void
    {
        $t = $minat->tawaran;
        abort_unless($t->dosen_id === $d->id && $minat->status === 'menunggu', 422);
        if ($t->penuh()) {
            throw ValidationException::withMessages(['pilih' => 'Kuota tawaran sudah penuh. Tambah kuota dulu bila ingin memilih lagi.']);
        }
        $m = $minat->mahasiswa;
        if ($m->skripsiAktif()->exists() || $m->minatTawaran()->where('status', 'dipilih')->exists()) {
            throw ValidationException::withMessages(['pilih' => "{$m->nama} sudah punya judul atau terpilih di tawaran lain."]);
        }

        $tertolak = DB::transaction(function () use ($minat, $t, $m) {
            $minat->update(['status' => 'dipilih', 'diputuskan_at' => now()]);
            $m->minatTawaran()->where('status', 'menunggu')->update(['status' => 'batal', 'diputuskan_at' => now()]);
            if (! $t->penuh()) {
                return collect();
            }
            $sisa = $t->minat()->where('status', 'menunggu')->with('mahasiswa.user')->get();
            $t->minat()->where('status', 'menunggu')->update(['status' => 'ditolak', 'diputuskan_at' => now()]);

            return $sisa;
        });

        $m->user?->notify(new Pemberitahuan('Anda terpilih', "{$d->nama_lengkap} memilih Anda untuk \"{$t->judul}\". Ajukan judulnya di Skripsi saya.", route('mahasiswa.skripsi', ['dariTawaran' => $t->id]), 'check-circle'));
        foreach ($tertolak as $x) {
            $x->mahasiswa->user?->notify(new Pemberitahuan('Tawaran judul penuh', "Kuota \"{$t->judul}\" sudah terisi. Silakan pilih tawaran lain atau ajukan judul sendiri.", route('mahasiswa.tawaran'), 'info'));
        }
    }

    public function tolak(MinatTawaran $minat, Dosen $d): void
    {
        abort_unless($minat->tawaran->dosen_id === $d->id && $minat->status === 'menunggu', 422);
        $minat->update(['status' => 'ditolak', 'diputuskan_at' => now()]);
        $minat->mahasiswa->user?->notify(new Pemberitahuan('Minat tidak dipilih', "Minat Anda pada \"{$minat->tawaran->judul}\" tidak dipilih dosen. Silakan pilih tawaran lain.", route('mahasiswa.tawaran'), 'info'));
    }

    /** Tawaran tempat mahasiswa terpilih dan belum diajukan sebagai judul (pengajuan selain ditolak). */
    public function terpilihBelumDiajukan(Mahasiswa $m): ?TawaranJudul
    {
        $minat = $m->minatTawaran()->where('status', 'dipilih')->with('tawaran.dosen')->latest('diputuskan_at')->first();
        if (! $minat || $m->skripsiAktif()->exists()) {
            return null;
        }
        $sudah = $m->pengajuanJudul()->where('tawaran_judul_id', $minat->tawaran_judul_id)->where('status', '!=', StatusJudul::Ditolak->value)->exists();

        return $sudah ? null : $minat->tawaran;
    }
}
