<?php

namespace App\Services;

use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Models\KehadiranAudiens;
use App\Models\Ujian;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Kehadiran audiens lewat QR (opsional; utama tetap pencatatan manual staf).
 * Staf menyalakan QR per seminar di hari-H; layar menampilkan tautan berisi kode yang berganti tiap
 * `ujian.qr_detik` detik (HMAC rahasia ujian + slot waktu). Mahasiswa yang sudah masuk memindai lalu menekan "Saya hadir".
 * Kode yang difoto dan dikirim ke luar ruangan kedaluwarsa dalam ±1 menit.
 */
class HadirQr
{
    /** Kode slot sebelumnya masih diterima saat halaman dibuka (memberi waktu memindai). */
    public const SLOT_TOLERANSI = 2;

    /** Setelah halaman dibuka dengan kode sah, tombol "Saya hadir" berlaku selama ini (detik). */
    public const SESI_DETIK = 300;

    public function __construct(protected Pengaturan $pengaturan, protected LayananUjian $ujian) {}

    public function diizinkan(): bool
    {
        return (bool) $this->pengaturan->get('ujian.qr_audiens');
    }

    public function detik(): int
    {
        return max(10, (int) $this->pengaturan->get('ujian.qr_detik'));
    }

    /** @return list<string> alasan QR tidak bisa dinyalakan untuk seminar ini */
    public function hambatan(Ujian $u): array
    {
        $a = [];
        if (! $this->diizinkan()) {
            $a[] = 'Absen QR belum diizinkan di Syarat & aturan seminar.';
        }
        if ($u->jenis === JenisUjian::Sidang) {
            $a[] = 'Sidang tidak memakai daftar hadir audiens.';
        }
        if (! in_array($u->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung], true)) {
            $a[] = 'Hanya untuk seminar yang terjadwal atau sedang berlangsung.';
        }
        if (! $u->jadwal_mulai?->isToday()) {
            $a[] = 'QR hanya bisa dinyalakan pada hari pelaksanaan.';
        }

        return $a;
    }

    public function atur(Ujian $u, bool $aktif): void
    {
        if ($aktif && ($h = $this->hambatan($u))) {
            throw ValidationException::withMessages(['qr' => implode(' ', $h)]);
        }
        // Rahasia baru tiap kali dinyalakan: kode lama tidak bisa dipakai lagi.
        $u->update(['qr_aktif' => $aktif, 'qr_rahasia' => $aktif ? Str::random(40) : null]);
    }

    public function slot(?int $waktu = null): int
    {
        return intdiv($waktu ?? now()->getTimestamp(), $this->detik());
    }

    public function kode(Ujian $u, ?int $slot = null): string
    {
        return substr(hash_hmac('sha256', $u->kode.'|'.($slot ?? $this->slot()), (string) $u->qr_rahasia), 0, 12);
    }

    public function url(Ujian $u): string
    {
        return route('hadir', ['ujian' => $u->kode, 'kode' => $this->kode($u)]);
    }

    public function sah(Ujian $u, string $kode): bool
    {
        if (! $u->qr_aktif || ! $u->qr_rahasia || ! $u->jadwal_mulai?->isToday()) {
            return false;
        }
        $kini = $this->slot();
        for ($i = 0; $i <= self::SLOT_TOLERANSI; $i++) {
            if (hash_equals($this->kode($u, $kini - $i), $kode)) {
                return true;
            }
        }

        return false;
    }

    /** Catat kehadiran pemindai (mahasiswa yang masuk). Kode sudah diperiksa saat halaman dibuka. */
    public function hadir(Ujian $u, User $user): KehadiranAudiens
    {
        $m = $user->mahasiswa;
        if (! $m) {
            throw ValidationException::withMessages(['hadir' => 'Absen QR hanya untuk akun mahasiswa.']);
        }
        if (! $u->qr_aktif || ! in_array($u->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung], true)) {
            throw ValidationException::withMessages(['hadir' => 'Absen QR untuk seminar ini sudah ditutup.']);
        }

        return $this->ujian->tambahAudiens($u, $m->nim, $user, 'qr');
    }
}
