<?php

namespace App\Services;

use App\Models\Berkas;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Satu pintu untuk menyimpan & mengambil berkas.
 * Unggahan baru masuk ke disk aktif; berkas lama tetap dibaca dari disk yang tercatat.
 */
class PenyimpananBerkas
{
    public function __construct(protected Pengaturan $pengaturan, protected KredensialPenyimpanan $kredensial)
    {
        $kredensial->terapkan();
    }

    /** @return array<string, array{label: string, siap: bool}> */
    public function daftarDisk(): array
    {
        return collect(config('simtama.disk_berkas'))->map(fn ($d, $nama) => [
            'label' => $d['label'],
            'siap' => $this->diskSiap($nama),
        ])->all();
    }

    public function diskSiap(string $nama): bool
    {
        $def = config("simtama.disk_berkas.$nama");
        if (! $def || ! config("filesystems.disks.$nama")) {
            return false;
        }

        $cfg = config("filesystems.disks.$nama");
        if (($cfg['driver'] ?? null) === 's3' && ! class_exists(AwsS3V3Adapter::class)) {
            return false;
        }
        foreach ($def['wajib'] as $kunci) {
            $adaSalahSatu = collect(explode('|', $kunci))->contains(fn ($k) => filled($cfg[$k] ?? null));
            if (! $adaSalahSatu) {
                return false;
            }
        }

        return true;
    }

    /** Disk cloud harus lolos uji koneksi (setelah kredensial terakhir diubah) sebelum dipakai. */
    public function sudahDiuji(string $disk): bool
    {
        return $disk === 'berkas_lokal' || filled($this->pengaturan->get("penyimpanan.uji_ok.$disk"));
    }

    public function diskAktif(): string
    {
        $pilihan = $this->pengaturan->get('penyimpanan.disk_aktif');

        return $pilihan && array_key_exists($pilihan, config('simtama.disk_berkas'))
            ? $pilihan
            : config('simtama.disk_default');
    }

    public function simpan(UploadedFile $file, string $folder, ?Model $pemilik = null, ?int $userId = null): Berkas
    {
        $disk = $this->diskAktif();
        $uuid = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $folder = trim($folder, '/').'/'.now()->format('Y/m');
        $path = $file->storeAs($folder, $uuid.'.'.$ext, ['disk' => $disk]);

        return Berkas::create([
            'uuid' => $uuid,
            'disk' => $disk,
            'path' => $path,
            'nama_asli' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime' => $file->getMimeType(),
            'ukuran' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'pemilik_type' => $pemilik?->getMorphClass(),
            'pemilik_id' => $pemilik?->getKey(),
            'diunggah_oleh' => $userId ?? auth()->id(),
        ]);
    }

    /** Simpan isi yang dibuat sistem (mis. foto profil hasil kompresi), bukan unggahan mentah. */
    public function simpanIsi(string $isi, string $ext, string $mime, string $namaAsli, string $folder, ?Model $pemilik = null, ?int $userId = null): Berkas
    {
        $disk = $this->diskAktif();
        $uuid = (string) Str::uuid();
        $path = trim($folder, '/').'/'.now()->format('Y/m').'/'.$uuid.'.'.$ext;
        Storage::disk($disk)->put($path, $isi);

        return Berkas::create([
            'uuid' => $uuid,
            'disk' => $disk,
            'path' => $path,
            'nama_asli' => Str::limit($namaAsli, 250, ''),
            'mime' => $mime,
            'ukuran' => strlen($isi),
            'sha256' => hash('sha256', $isi),
            'pemilik_type' => $pemilik?->getMorphClass(),
            'pemilik_id' => $pemilik?->getKey(),
            'diunggah_oleh' => $userId ?? auth()->id(),
        ]);
    }

    /**
     * Kirim berkas lewat aplikasi (berkas tetap privat di cloud).
     * Inline hanya untuk PDF/gambar (pratinjau); jenis lain selalu diunduh agar HTML/SVG unggahan tidak dijalankan browser.
     */
    public function unduh(Berkas $berkas, bool $inline = false): StreamedResponse
    {
        $inline = $inline && $berkas->jenisPratinjau() !== null;

        return $berkas->storage()->download($berkas->path, $berkas->nama_asli, [
            'Content-Type' => $inline ? $berkas->mimePratinjau() : ($berkas->mime ?: 'application/octet-stream'),
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.addslashes($berkas->nama_asli).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function hapus(Berkas $berkas): void
    {
        $berkas->storage()->delete($berkas->path);
        $berkas->forceDelete();
    }

    /** Uji tulis-baca-hapus ke sebuah disk. */
    public function uji(string $disk): array
    {
        try {
            $fs = Storage::disk($disk);
            $path = '_uji/'.Str::random(12).'.txt';
            $fs->put($path, 'SIMTAMA '.now());
            $ok = $fs->exists($path);
            $fs->delete($path);
            if ($ok) {
                $this->pengaturan->set(["penyimpanan.uji_ok.$disk" => now()->toDateTimeString()]);
            }

            return ['ok' => $ok, 'pesan' => $ok ? 'Berhasil menulis, membaca, dan menghapus berkas uji.' : 'Berkas uji tidak ditemukan setelah ditulis.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'pesan' => Str::limit($e->getMessage(), 300)];
        }
    }
}
