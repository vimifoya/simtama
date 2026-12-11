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
        $judul = $m && array_intersect(['PU', 'PP'], $this->peranTerhadap($m, $d)) ? $m->skripsiAktif?->judul : null;
        $hasil = [];
        if ($d->kontak_wa && ($wa = $this->nomorWa($d))) {
            $teks = $m
                ? "Assalamu'alaikum / Selamat pagi, {$d->nama_lengkap}. Saya {$m->nama} (NPM {$m->nim})".($judul ? ", mahasiswa bimbingan dengan judul \"{$judul}\"" : '').'. '
                : '';
            $hasil['wa'] = 'https://wa.me/'.$wa.($teks ? '?text='.rawurlencode($teks) : '');
        }
        if ($d->kontak_email && ($email = $this->emailDosen($d))) {
            $subjek = $m ? "[Bimbingan] {$m->nim} - {$m->nama}" : '';
            $hasil['email'] = 'mailto:'.$email.($subjek ? '?subject='.rawurlencode($subjek) : '');
        }

        return $hasil;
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
