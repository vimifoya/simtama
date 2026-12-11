<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Aktivasi akun mahasiswa mandiri lewat QR yang tampil di layar prodi (mis. sesi sosialisasi angkatan).
 * QR berisi kode HMAC yang berganti tiap `aktivasi.qr_detik` detik; hanya NIM yang sudah ada di data master
 * (status aktif) yang bisa diaktifkan, dengan verifikasi tanggal lahir atau 4 digit terakhir NIK.
 * Satu NIM hanya bisa diaktifkan sekali; setelah itu lupa sandi lewat staf / "Lupa kata sandi".
 */
class AktivasiAkun
{
    public const SLOT_TOLERANSI = 2;

    /** Setelah QR sah dipindai, formulir boleh dikirim selama ini (detik). */
    public const SESI_DETIK = 600;

    public const VERIFIKASI = ['tgl_lahir' => 'Tanggal lahir', 'nik4' => '4 digit terakhir NIK'];

    public function __construct(protected Pengaturan $pengaturan, protected AkunOtomatis $akun) {}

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
        $s = $this->pengaturan->get('aktivasi.sampai');

        return $s ? CarbonImmutable::parse($s) : null;
    }

    public function aktif(): bool
    {
        return (bool) $this->pengaturan->get('aktivasi.rahasia') && ($this->sampai()?->isFuture() ?? false);
    }

    /** Mulai sesi aktivasi (rahasia baru: kode lama tidak berlaku lagi). */
    public function mulai(int $jam = 2): void
    {
        $this->pengaturan->set(['aktivasi.rahasia' => Str::random(40), 'aktivasi.sampai' => now()->addHours(max(1, min(12, $jam)))->toIso8601String()]);
    }

    public function akhiri(): void
    {
        $this->pengaturan->set(['aktivasi.rahasia' => null, 'aktivasi.sampai' => null]);
    }

    public function slot(?int $waktu = null): int
    {
        return intdiv($waktu ?? now()->getTimestamp(), $this->detik());
    }

    public function kode(?int $slot = null): string
    {
        return substr(hash_hmac('sha256', 'aktivasi|'.($slot ?? $this->slot()), (string) $this->pengaturan->get('aktivasi.rahasia')), 0, 12);
    }

    public function url(): string
    {
        return route('aktivasi', ['kode' => $this->kode()]);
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

    /** Aktifkan akun: cek NIM + data verifikasi, lalu set sandi pilihan mahasiswa. */
    public function aktifkan(string $nim, string $bukti, string $sandi): User
    {
        $nim = strtoupper(trim($nim));
        $kunci = 'aktivasi:'.$nim;
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['nim' => 'Terlalu banyak percobaan. Coba lagi '.ceil(RateLimiter::availableIn($kunci) / 60).' menit lagi.']);
        }
        $gagal = function (string $pesan, string $kolom = 'bukti') use ($kunci) {
            RateLimiter::hit($kunci, 15 * 60);
            throw ValidationException::withMessages([$kolom => $pesan]);
        };

        $m = Mahasiswa::query()->with('user')->where('nim', $nim)->first();
        if (! $m || $m->status !== 'aktif') {
            $gagal('NIM tidak ditemukan di data mahasiswa aktif prodi. Hubungi Staf Prodi.', 'nim');
        }
        if (self::sudahAktif($m->user)) {
            throw ValidationException::withMessages(['nim' => 'Akun NIM ini sudah aktif. Lupa sandi? Pakai "Lupa kata sandi" atau hubungi Staf Prodi.']);
        }

        $jenis = $this->verifikasi();
        $disimpan = $jenis === 'tgl_lahir' ? $m->tgl_lahir?->toDateString() : $m->nik4;
        if (! $disimpan) {
            $gagal('Data '.strtolower(self::VERIFIKASI[$jenis]).' Anda belum ada di sistem. Hubungi Staf Prodi.');
        }
        $diisi = $jenis === 'tgl_lahir' ? rescue(fn () => CarbonImmutable::parse($bukti)->toDateString(), '', false) : substr(preg_replace('/\D/', '', $bukti), -4);
        if (! hash_equals((string) $disimpan, (string) $diisi)) {
            $gagal(self::VERIFIKASI[$jenis].' tidak cocok dengan data prodi.');
        }

        RateLimiter::clear($kunci);

        return DB::transaction(function () use ($m, $sandi) {
            $user = $m->user;
            if (! $user) {
                [$user] = $this->akun->pastikan($m->nim, $m->nama, $m->email, Peran::Mahasiswa);
                $m->update(['user_id' => $user->id]);
            }
            $user->forceFill([
                'password' => $sandi,
                'must_change_password' => false,
                'diaktifkan_at' => now(),
                'undangan_antri_at' => null,
                'is_active' => true,
            ])->save();

            return $user;
        });
    }
}
