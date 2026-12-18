<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Carbon as SupportCarbon;

/**
 * Sandi sementara saat staf/admin mereset akun: tanggal lahir ddmmyyyy (mahasiswa dari
 * `tgl_lahir`, dosen dari 8 digit awal NIP yyyymmdd). Tanpa tanggal yang sah: kode acak.
 * Sandi sementara berlaku `akun.sandi_sementara_hari` hari dan wajib diganti setelah masuk.
 */
class SandiReset
{
    public const KETERANGAN = 'Tanggal lahir (ddmmyyyy)';

    /** Tanggal lahir akun bila diketahui. */
    public static function tanggalLahir(User $u): ?Carbon
    {
        $u->loadMissing('mahasiswa', 'dosen');
        if ($u->mahasiswa?->tgl_lahir) {
            return SupportCarbon::parse($u->mahasiswa->tgl_lahir);
        }

        $nip = preg_replace('/\D/', '', (string) $u->dosen?->nip);
        if (strlen($nip) >= 8) {
            [$y, $m, $d] = [(int) substr($nip, 0, 4), (int) substr($nip, 4, 2), (int) substr($nip, 6, 2)];
            if ($y >= 1940 && $y <= (int) date('Y') - 15 && checkdate($m, $d, $y)) {
                return SupportCarbon::create($y, $m, $d);
            }
        }

        return null;
    }

    /**
     * Pasang sandi sementara baru pada akun.
     *
     * @return array{sandi: string, lahir: bool} lahir = true bila sandi = tanggal lahir
     */
    public static function terapkan(User $u): array
    {
        $tgl = self::tanggalLahir($u);
        $sandi = $tgl ? $tgl->format('dmY') : self::acak();
        $u->forceFill([
            'password' => $sandi,
            'must_change_password' => true,
            'sandi_sementara_sampai' => now()->addDays(max(1, (int) pengaturan('akun.sandi_sementara_hari'))),
        ])->save();

        return ['sandi' => $sandi, 'lahir' => (bool) $tgl];
    }

    /** Mudah dibacakan: tanpa karakter mirip (0/O, 1/l). */
    public static function acak(): string
    {
        return collect(str_split('abcdefghjkmnpqrstuvwxyz23456789'))->random(10)->join('');
    }

    public static function kedaluwarsa(User $u): bool
    {
        return $u->must_change_password && $u->sandi_sementara_sampai && $u->sandi_sementara_sampai->isPast();
    }
}
