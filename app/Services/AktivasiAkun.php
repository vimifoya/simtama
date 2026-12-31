<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\FormatData;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pendaftaran & aktivasi akun mahasiswa mandiri lewat QR yang tampil di layar (sosialisasi skripsi).
 * QR berisi kode HMAC yang berganti tiap `aktivasi.qr_detik` detik. Mahasiswa mendata dirinya sendiri
 * (NPM, nama, email, HP, Dosen PA, data verifikasi, foto, sandi); NPM yang sudah diimpor staf diverifikasi.
 * Satu NPM hanya sekali; setelah itu lupa sandi lewat staf / "Lupa kata sandi". Staf meninjau hasilnya.
 * Sesi `transisi` memakai QR & rahasia sendiri (sosialisasi mahasiswa transisi) dan membuka formulir riwayat skripsi.
 */
class AktivasiAkun
{
    /** Kode slot sebelumnya masih diterima (yang memindai tepat saat QR berganti). */
    public const SLOT_TOLERANSI = 1;

    /** Setelah QR sah dipindai, formulir boleh dikirim selama ini (detik). */
    public const SESI_DETIK = 300;

    public const VERIFIKASI = ['tgl_lahir' => 'Tanggal lahir', 'nik4' => '4 digit terakhir NIK'];

    /** Jenis sesi: akun (pendaftaran biasa) | transisi (sosialisasi khusus mahasiswa transisi, QR & rahasia sendiri). */
    public const JENIS = ['akun', 'transisi'];

    protected string $jenis = 'akun';

    public function __construct(protected Pengaturan $pengaturan, protected AkunOtomatis $akun) {}

    /** Salinan layanan untuk sesi jenis lain (QR transisi terpisah dari QR akun biasa). */
    public function untuk(string $jenis): static
    {
        abort_unless(in_array($jenis, self::JENIS, true), 404);
        $c = clone $this;
        $c->jenis = $jenis;

        return $c;
    }

    public function jenis(): string
    {
        return $this->jenis;
    }

    public function transisi(): bool
    {
        return $this->jenis === 'transisi';
    }

    /** Awalan kunci pengaturan rahasia & batas sesi. */
    protected function awalan(): string
    {
        return $this->transisi() ? 'transisi' : 'aktivasi';
    }

    public function detik(): int
    {
        return max(15, (int) $this->pengaturan->get('aktivasi.qr_detik'));
    }

    public function verifikasi(): string
    {
        $v = (string) $this->pengaturan->get('aktivasi.verifikasi');

        return isset(self::VERIFIKASI[$v]) ? $v : 'tgl_lahir';
    }

    public function sampai(): ?CarbonImmutable
    {
        $s = $this->pengaturan->get($this->awalan().'.sampai');

        return $s ? CarbonImmutable::parse($s) : null;
    }

    public function aktif(): bool
    {
        return (bool) $this->pengaturan->get($this->awalan().'.rahasia') && ($this->sampai()?->isFuture() ?? false);
    }

    /** Mulai sesi aktivasi (rahasia baru: kode lama tidak berlaku lagi). */
    public function mulai(int $jam = 2): void
    {
        $this->pengaturan->set([$this->awalan().'.rahasia' => Str::random(40), $this->awalan().'.sampai' => now()->addHours(max(1, min(12, $jam)))->toIso8601String()]);
    }

    public function akhiri(): void
    {
        $this->pengaturan->set([$this->awalan().'.rahasia' => null, $this->awalan().'.sampai' => null]);
    }

    public function slot(?int $waktu = null): int
    {
        return intdiv($waktu ?? now()->getTimestamp(), $this->detik());
    }

    public function kode(?int $slot = null): string
    {
        return substr(hash_hmac('sha256', $this->awalan().'|'.($slot ?? $this->slot()), (string) $this->pengaturan->get($this->awalan().'.rahasia')), 0, 12);
    }

    public function url(): string
    {
        return route($this->transisi() ? 'aktivasi.transisi' : 'aktivasi', ['kode' => $this->kode()]);
    }

    public function sah(string $kode): bool
    {
        if (! $this->aktif()) {
            return false;
        }
        $kini = $this->slot();
        for ($i = 0; $i <= self::SLOT_TOLERANSI; $i++) {
            if (hash_equals($this->kode($kini - $i), $kode)) {
                return true;
            }
        }

        return false;
    }

    public static function sudahAktif(?User $u): bool
    {
        return $u && ($u->diaktifkan_at || $u->last_login_at);
    }

    /**
     * Pendaftaran mandiri lewat QR: mahasiswa mendata dirinya sendiri sekaligus membuat akun.
     * NPM & nama dirapikan otomatis, angkatan dibaca dari NPM. Bila NPM sudah ada di data master
     * (mis. hasil impor staf) dan data verifikasinya tersimpan, isian harus cocok; bila belum ada,
     * isian disimpan sebagai data verifikasi untuk ke depan.
     *
     * @param  array{nim: string, nama: string, email: string, phone?: ?string, dosen_pa_id: int, bukti: string, password: string}  $d
     */
    public function daftar(array $d): User
    {
        $nim = FormatData::npm($d['nim']);
        $kunci = 'aktivasi:'.$nim;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['nim' => 'Terlalu banyak percobaan. Coba lagi '.ceil(RateLimiter::availableIn($kunci) / 60).' menit lagi.']);
        }
        $gagal = function (string $pesan, string $kolom = 'bukti') use ($kunci) {
            RateLimiter::hit($kunci, 15 * 60);
            throw ValidationException::withMessages([$kolom => $pesan]);
        };

        if (! FormatData::npmSah($nim)) {
            throw ValidationException::withMessages(['nim' => 'Format NPM tidak sesuai. Contoh: '.config('simtama.npm.contoh').'.']);
        }

        $m = Mahasiswa::query()->with('user')->where('nim', $nim)->first();
        if ($m && self::sudahAktif($m->user)) {
            throw ValidationException::withMessages(['nim' => 'NPM ini sudah punya akun aktif. Lupa sandi? Pakai "Lupa kata sandi" atau hubungi Staf Prodi.']);
        }
        if ($this->transisi() && $m?->skripsiAktif()->exists()) {
            throw ValidationException::withMessages(['nim' => 'Skripsi NPM ini sudah tercatat di SIMTAMA. Daftar lewat QR pendaftaran akun biasa atau hubungi Staf Prodi.']);
        }
        if ($m && $m->status !== 'aktif') {
            throw ValidationException::withMessages(['nim' => 'Status NPM ini di data prodi bukan aktif. Hubungi Staf Prodi.']);
        }

        $jenis = $this->verifikasi();
        $diisi = $jenis === 'tgl_lahir' ? rescue(fn () => CarbonImmutable::parse($d['bukti'])->toDateString(), '', false) : substr(preg_replace('/\D/', '', $d['bukti']), -4);
        if ($diisi === '' || ($jenis === 'nik4' && strlen($diisi) !== 4)) {
            throw ValidationException::withMessages(['bukti' => self::VERIFIKASI[$jenis].' tidak valid.']);
        }
        $disimpan = $m ? ($jenis === 'tgl_lahir' ? $m->tgl_lahir?->toDateString() : $m->nik4) : null;
        if ($disimpan && ! hash_equals((string) $disimpan, (string) $diisi)) {
            $gagal(self::VERIFIKASI[$jenis].' tidak cocok dengan data prodi.');
        }

        $email = strtolower(trim($d['email']));
        if (User::query()->where('email', $email)->when($m?->user_id, fn ($q, $id) => $q->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah dipakai akun lain.']);
        }

        RateLimiter::clear($kunci);

        return DB::transaction(function () use ($m, $nim, $d, $jenis, $diisi, $email) {
            $m ??= new Mahasiswa(['nim' => $nim, 'status' => 'aktif']);
            $m->fill([
                'nama' => FormatData::nama($d['nama']),
                'angkatan' => FormatData::angkatan($nim) ?? $m->angkatan ?? (int) date('Y'),
                'email' => $email,
                'phone' => filled($d['phone'] ?? null) ? preg_replace('/[^\d+]/', '', $d['phone']) : $m->phone,
                'dosen_pa_id' => $d['dosen_pa_id'],
                $jenis => $diisi,
                'daftar_mandiri_at' => now(),
                'ditinjau_at' => null,
            ])->save();

            $user = $m->user;
            if (! $user) {
                [$user] = $this->akun->pastikan($m->nim, $m->nama, $email, Peran::Mahasiswa);
                $m->update(['user_id' => $user->id]);
            }
            $user->forceFill([
                'name' => $m->nama,
                'email' => $email,
                'phone' => $m->phone,
                'password' => $d['password'],
                'must_change_password' => false,
                'diaktifkan_at' => now(),
                'undangan_antri_at' => null,
                'is_active' => true,
            ])->save();

            if ($this->transisi()) {
                $m->riwayatTransisi()->firstOrCreate([], ['status' => 'draf', 'langkah' => 2, 'sumber' => 'qr', 'dibuat_oleh' => $user->id]);
            }

            return $user;
        });
    }
}
