<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Foto profil. Browser memotong & mengatur posisi (komponen x-unggah-foto), lalu server
 * selalu mengompres ulang ke JPEG persegi kecil agar storage tidak cepat penuh
 * (±40–70 KB per foto, 600 px agar tetap tajam saat diperbesar) dan isi unggahan tidak pernah disimpan mentah.
 * Wajib untuk mahasiswa, opsional untuk peran lain.
 */
class FotoProfil
{
    public const UKURAN = 600;

    public const KUALITAS = 78;

    /** Batas masukan sebelum dikompres (data URL / berkas mentah). */
    public const MAKS_MASUKAN = 8 * 1024 * 1024;

    public function __construct(protected PenyimpananBerkas $penyimpanan) {}

    public static function wajib(User $user): bool
    {
        return config('simtama.foto_wajib_mahasiswa', true) && $user->hasRole(Peran::Mahasiswa->value);
    }

    /** Ubah data URL (atau isi gambar mentah) menjadi JPEG persegi terkompres. */
    public function olah(string $masukan, string $kolom = 'foto'): string
    {
        $gagal = fn (string $pesan) => throw ValidationException::withMessages([$kolom => $pesan]);

        if (strlen($masukan) > self::MAKS_MASUKAN * 1.4) {
            $gagal('Ukuran foto terlalu besar.');
        }
        if (preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $masukan, $m)) {
            $masukan = base64_decode(substr($masukan, strlen($m[0])), true) ?: '';
        }
        if ($masukan === '' || strlen($masukan) > self::MAKS_MASUKAN) {
            $gagal('Foto tidak terbaca. Pilih ulang foto berformat JPG/PNG.');
        }
        $info = @getimagesizefromstring($masukan);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            $gagal('Foto harus berupa gambar JPG, PNG, atau WEBP.');
        }
        if ($info[0] * $info[1] > 40_000_000) {
            $gagal('Resolusi foto terlalu besar.');
        }
        $src = @imagecreatefromstring($masukan);
        if (! $src) {
            $gagal('Foto tidak terbaca. Pilih ulang foto berformat JPG/PNG.');
        }

        // Potong persegi di tengah (komponen sudah mengirim persegi; ini pengaman), lalu perkecil.
        $w = imagesx($src);
        $h = imagesy($src);
        $sisi = min($w, $h);
        $n = min(self::UKURAN, $sisi);
        $dst = imagecreatetruecolor($n, $n);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $sisi, 2), intdiv($h - $sisi, 2), $n, $n, $sisi, $sisi);
        imageinterlace($dst, true);

        ob_start();
        imagejpeg($dst, null, self::KUALITAS);
        $hasil = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $hasil;
    }

    /** Simpan JPEG hasil olah() sebagai foto pengguna; foto lama dihapus. */
    public function simpan(User $user, string $jpeg, ?int $olehId = null): Berkas
    {
        $lama = $user->foto;
        $berkas = $this->penyimpanan->simpanIsi($jpeg, 'jpg', 'image/jpeg', 'foto-'.$user->username.'.jpg', 'foto', $user, $olehId ?? $user->id);
        $user->forceFill(['foto_id' => $berkas->id])->save();
        $this->tulisCache($berkas, $jpeg);
        if ($lama) {
            $this->buang($lama);
        }

        return $berkas;
    }

    public function hapus(User $user): void
    {
        if ($lama = $user->foto) {
            $user->forceFill(['foto_id' => null])->save();
            $this->buang($lama);
        }
    }

    /** Kirim foto; salinan lokal kecil dipakai agar tidak mengambil dari cloud tiap kali tampil. */
    public function respons(Berkas $berkas): Response
    {
        $cache = $this->pathCache($berkas);
        if (! is_file($cache)) {
            $this->tulisCache($berkas, $berkas->storage()->get($berkas->path) ?? '');
        }

        return response()->file($cache, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function buang(Berkas $berkas): void
    {
        File::delete($this->pathCache($berkas));
        rescue(fn () => $this->penyimpanan->hapus($berkas), report: false);
    }

    private function pathCache(Berkas $berkas): string
    {
        return storage_path('app/foto-cache/'.$berkas->uuid.'.jpg');
    }

    private function tulisCache(Berkas $berkas, string $isi): void
    {
        File::ensureDirectoryExists(storage_path('app/foto-cache'));
        File::put($this->pathCache($berkas), $isi);
    }
}
