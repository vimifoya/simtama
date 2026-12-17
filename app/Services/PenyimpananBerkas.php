<?php

namespace App\Services;

use App\Models\AkunDrive;
use App\Models\Berkas;
use App\Models\LogSistem;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\KlienGoogle;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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
        if ($nama === 'gdrive') {
            return KlienGoogle::ada() && AkunDrive::query()->where('giliran', true)->whereNotNull('folder_id')->exists();
        }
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
        if ($disk === 'gdrive') {
            return AkunDrive::query()->whereNotNull('diuji_at')->whereNull('galat')->exists();
        }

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
        $uuid = (string) Str::uuid();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $this->jalur($folder, $pemilik).'/'.$uuid.'.'.$ext;
        $disk = $this->tulis($path, fn (string $d) => Storage::disk($d)->putFileAs(dirname($path), $file, basename($path)), (int) $file->getSize());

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
        $uuid = (string) Str::uuid();
        $path = $this->jalur($folder, $pemilik).'/'.$uuid.'.'.$ext;
        $disk = $this->tulis($path, fn (string $d) => Storage::disk($d)->put($path, $isi), strlen($isi));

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
     * Folder berkas: berkas milik mahasiswa dikelompokkan berkas/{angkatan}/{NPM}/{jenis}; lainnya {jenis}/{tahun}/{bulan}.
     */
    public function jalur(string $folder, ?Model $pemilik = null): string
    {
        $folder = trim($folder, '/');
        $m = $this->mahasiswaDari($pemilik);
        if ($m && filled($m->nim)) {
            $angkatan = $m->angkatan ?: 'lain';

            return 'berkas/'.$angkatan.'/'.preg_replace('/[^A-Za-z0-9]/', '', $m->nim).'/'.$folder;
        }

        return $folder.'/'.now()->format('Y/m');
    }

    protected function mahasiswaDari(?Model $pemilik): ?Mahasiswa
    {
        try {
            return match (true) {
                $pemilik instanceof Mahasiswa => $pemilik,
                $pemilik instanceof User => $pemilik->mahasiswa,
                $pemilik === null => null,
                default => ($m = $pemilik->getAttribute('mahasiswa_id')) ? Mahasiswa::find($m)
                    : (method_exists($pemilik, 'mahasiswa') ? $pemilik->mahasiswa : (method_exists($pemilik, 'skripsi') ? $pemilik->skripsi?->mahasiswa : null)),
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Tulis ke disk aktif. Google Drive: akun giliran saat ini; bila tidak ada akun tersisa atau Google gagal,
     * berkas disimpan di server agar unggahan mahasiswa tidak gagal, dan admin dikabari.
     */
    protected function tulis(string $path, \Closure $tulis, int $ukuran): string
    {
        $disk = $this->diskAktif();
        if ($disk !== 'gdrive') {
            $tulis($disk);

            return $disk;
        }

        $drive = app(LayananDrive::class);
        $tujuan = $drive->diskUnggah($ukuran);
        if ($tujuan) {
            try {
                $tulis($tujuan);
                $drive->catatPakai($tujuan, $ukuran);

                return $tujuan;
            } catch (\Throwable $e) {
                report($e);
                LogSistem::catat('penyimpanan', 'drive_gagal_unggah', 'Gagal mengunggah ke Google Drive, berkas disimpan di server: '.Str::limit($e->getMessage(), 200));
            }
        }
        if (! Cache::has('drive.cadangan_lokal')) {
            Cache::put('drive.cadangan_lokal', true, now()->addHours(6));
            $drive->kabariAdmin('Unggahan disimpan di server', 'Google Drive tidak bisa dipakai saat ini (tidak ada akun yang siap atau semua penuh). Unggahan baru sementara disimpan di server.');
        }
        $tulis('berkas_lokal');

        return 'berkas_lokal';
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
        if ($akun = AkunDrive::dariDisk($berkas->disk)) {
            $akun->update(['kuota_pakai' => max(0, $akun->kuota_pakai - (int) $berkas->ukuran)]);
        }
        $berkas->forceDelete();
    }

    /** Uji tulis-baca-hapus ke sebuah disk. */
    public function uji(string $disk): array
    {
        if ($disk === 'gdrive') {
            $akun = app(LayananDrive::class)->akunUnggah();

            return $akun ? app(LayananDrive::class)->uji($akun) : ['ok' => false, 'pesan' => 'Belum ada akun Google Drive yang siap dipakai.'];
        }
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
