<?php

namespace App\Services;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengumumanDosen;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Jadwal bimbingan, cara menghubungi, dan pengumuman dosen untuk mahasiswa bimbingannya.
 * Dilihat mahasiswa bimbingan (PU/PP skripsi aktif + mahasiswa wali PA), staf, admin, dan semua dosen; tidak publik.
 */
class LayananKontakDosen
{
    /** Peran dosen terhadap mahasiswa: PU, PP, PA. */
    public function peranTerhadap(Mahasiswa $m, Dosen $d): array
    {
        $peran = $m->skripsiAktif?->pembimbingAktif()->where('dosen_id', $d->id)->pluck('peran')->map(fn ($p) => strtoupper($p))->all() ?? [];
        if ($m->dosen_pa_id === $d->id) {
            $peran[] = 'PA';
        }

        return $peran;
    }

    /** Dosen pembimbing & PA mahasiswa: list of [dosen, peran[]]. */
    public function dosenSaya(Mahasiswa $m): Collection
    {
        $hasil = [];
        foreach ($m->skripsiAktif?->pembimbingAktif()->with('dosen.jadwalBimbingan', 'dosen.user')->get() ?? [] as $p) {
            $hasil[$p->dosen_id] ??= ['dosen' => $p->dosen, 'peran' => []];
            $hasil[$p->dosen_id]['peran'][] = strtoupper($p->peran);
        }
        if ($m->dosenPa) {
            $hasil[$m->dosen_pa_id] ??= ['dosen' => $m->dosenPa->load('jadwalBimbingan', 'user'), 'peran' => []];
            $hasil[$m->dosen_pa_id]['peran'][] = 'PA';
        }

        // Koordinator Skripsi & Koordinator Prodi tampil untuk semua mahasiswa.
        foreach ($this->dosenKoordinator() as $d) {
            $hasil[$d->id] ??= ['dosen' => $d, 'peran' => []];
            array_push($hasil[$d->id]['peran'], ...$this->jabatan($d));
        }

        return collect($hasil)->values();
    }

    /** Dosen berperan Koordinator Skripsi / Koordinator Prodi (aktif). */
    public function dosenKoordinator(): Collection
    {
        return Dosen::query()->aktif()->whereHas('user', fn ($q) => $q->where('is_active', true)
            ->role([Peran::KoordinatorSkripsi->value, Peran::KoordinatorProdi->value]))
            ->with('jadwalBimbingan', 'user')->orderBy('nama')->get();
    }

    /** Jabatan prodi dosen yang membuat jadwal & kontaknya terbuka untuk semua mahasiswa: KS, KP. */
    public function jabatan(Dosen $d): array
    {
        $u = $d->user;
        if (! $u || ! $u->is_active) {
            return [];
        }

        return array_values(array_filter([
            $u->hasRole(Peran::KoordinatorSkripsi->value) ? 'KS' : null,
            $u->hasRole(Peran::KoordinatorProdi->value) ? 'KP' : null,
        ]));
    }

    /** Mahasiswa bimbingan dosen menurut kelompok: semua | skripsi | wali. */
    public function mahasiswaBimbingan(Dosen $d, string $kelompok = 'semua'): Collection
    {
        $skripsi = in_array($kelompok, ['semua', 'skripsi'], true)
            ? Mahasiswa::query()->whereHas('skripsi', fn ($q) => $q->where('aktif', true)
                ->whereHas('pembimbing', fn ($p) => $p->where('dosen_id', $d->id)->where('aktif', true)))->get()
            : collect();
        $wali = in_array($kelompok, ['semua', 'wali'], true)
            ? Mahasiswa::query()->aktif()->where('dosen_pa_id', $d->id)->get()
            : collect();

        return $skripsi->concat($wali)->unique('id')->sortBy('nim')->values()->each(fn (Mahasiswa $m) => $m->loadMissing('user'));
    }

    public function bolehLihat(User $u, Dosen $d): bool
    {
        if ($u->hasRole(Peran::Admin->value) || $u->hasRole(Peran::Staf->value) || $u->can(Izin::KelolaMaster->value) || $u->dosen) {
            return true;
        }

        return $u->mahasiswa && ($this->jabatan($d) !== [] || $this->peranTerhadap($u->mahasiswa, $d) !== []);
    }

    public function bolehKelola(User $u, Dosen $d): bool
    {
        return $u->dosen?->id === $d->id || $u->can(Izin::KelolaMaster->value);
    }

    public function emailDosen(Dosen $d): ?string
    {
        return $d->email ?: $d->user?->email;
    }

    /** Nomor WA format internasional tanpa +, mis. 6281234567890. */
    public function nomorWa(Dosen $d): ?string
    {
        $n = preg_replace('/\D/', '', (string) ($d->wa ?: $d->phone));
        if ($n === '') {
            return null;
        }

        return str_starts_with($n, '0') ? '62'.substr($n, 1) : (str_starts_with($n, '8') ? '62'.$n : $n);
    }

    /** Tautan sesuai kanal yang dipilih dosen: ['wa' => url, 'email' => url]. Pesan pembuka terisi bila ada mahasiswa. */
    public function tautan(Dosen $d, ?Mahasiswa $m = null): array
    {
        $isian = $m ? $this->isianTemplat($d, $m) : null;
        $hasil = [];
        if ($d->kontak_wa && ($wa = $this->nomorWa($d))) {
            $teks = $isian ? self::isiTemplat($d->templat_wa ?: (string) pengaturan('kontak.templat_wa'), $isian) : '';
            $hasil['wa'] = 'https://wa.me/'.$wa.($teks !== '' ? '?text='.rawurlencode($teks) : '');
        }
        if ($d->kontak_email && ($email = $this->emailDosen($d))) {
            $subjek = $isian ? self::isiTemplat($d->templat_email ?: (string) pengaturan('kontak.templat_email'), $isian) : '';
            $hasil['email'] = 'mailto:'.$email.($subjek !== '' ? '?subject='.rawurlencode($subjek) : '');
        }

        return $hasil;
    }

    /** Nilai isian templat untuk pasangan dosen–mahasiswa. Judul hanya untuk mahasiswa bimbingan (PU/PP). */
    public function isianTemplat(Dosen $d, Mahasiswa $m): array
    {
        $peran = array_merge($this->peranTerhadap($m, $d), $this->jabatan($d));
        $label = ['PU' => 'Pembimbing Utama', 'PP' => 'Pembimbing Pendamping', 'PA' => 'Dosen PA', 'KS' => 'Koordinator Skripsi', 'KP' => 'Koordinator Prodi'];

        return [
            'dosen' => $d->nama_lengkap,
            'nama' => $m->nama,
            'npm' => $m->nim,
            'judul' => array_intersect(['PU', 'PP'], $peran) ? (string) $m->skripsiAktif?->judul : '',
            'peran' => implode(', ', array_map(fn ($p) => $label[$p] ?? $p, array_unique($peran))),
        ];
    }

    /** Ganti {isian}; bagian dalam [ ] dihapus bila ada isian di dalamnya yang kosong. */
    public static function isiTemplat(string $templat, array $isian): string
    {
        $ganti = fn (string $t) => preg_replace_callback('/\{(\w+)\}/', fn ($x) => array_key_exists($x[1], $isian) ? (string) $isian[$x[1]] : $x[0], $t);
        $t = preg_replace_callback('/\[([^\[\]]*)\]/', function ($x) use ($isian, $ganti) {
            preg_match_all('/\{(\w+)\}/', $x[1], $k);
            if ($k[1] === []) {
                return $x[0]; // tanpa isian: kurung siku tetap, mis. "[Bimbingan]"
            }
            foreach ($k[1] as $kunci) {
                if (array_key_exists($kunci, $isian) && trim((string) $isian[$kunci]) === '') {
                    return '';
                }
            }

            return $ganti($x[1]);
        }, $templat);

        return trim(preg_replace('/[ \t]+/', ' ', $ganti($t)));
    }

    /** Buat pengumuman, tetapkan penerima, kirim notifikasi (in-app + email lewat antrean). */
    public function umumkan(Dosen $d, User $oleh, array $data, ?Berkas $lampiran, array $pilihIds = []): PengumumanDosen
    {
        $penerima = $data['sasaran'] === 'pilih'
            ? $this->mahasiswaBimbingan($d)->whereIn('id', array_map('intval', $pilihIds))->values()
            : $this->mahasiswaBimbingan($d, $data['sasaran']);

        $p = DB::transaction(function () use ($d, $oleh, $data, $lampiran, $penerima) {
            $p = $d->pengumumanDosen()->create([
                'judul' => $data['judul'], 'isi' => $data['isi'], 'sasaran' => $data['sasaran'],
                'tayang_sampai' => $data['tayang_sampai'] ?: null, 'disematkan' => (bool) ($data['disematkan'] ?? false),
                'lampiran_id' => $lampiran?->id, 'dibuat_oleh' => $oleh->id,
            ]);
            $p->penerima()->sync($penerima->pluck('id'));

            return $p;
        });

        $pesan = Str::limit($p->judul.': '.$p->isi, 180);
        $penerima->each(fn (Mahasiswa $m) => $m->user?->notify(new Pemberitahuan('Pengumuman dari '.$d->nama_lengkap, $pesan, route('mahasiswa.dosen'), 'megaphone')));

        return $p;
    }

    /** Pengumuman yang masih tayang untuk mahasiswa, disematkan dulu. */
    public function pengumumanUntuk(Mahasiswa $m, int $batas = 20): Collection
    {
        return PengumumanDosen::query()->tayang()->whereHas('penerima', fn ($q) => $q->whereKey($m->id))
            ->with(['dosen', 'lampiran'])->orderByDesc('disematkan')->latest()->limit($batas)->get();
    }
}
