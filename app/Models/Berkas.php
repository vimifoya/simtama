<?php

namespace App\Models;

use App\Enums\Izin;
use App\Enums\StatusJudul;
use App\Models\Concerns\DicatatLog;
use App\Services\LayananTransisi;
use App\Support\KredensialPenyimpanan;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Berkas extends Model
{
    use DicatatLog;

    protected string $modulLog = 'berkas';

    use SoftDeletes;

    protected $table = 'berkas';

    protected $fillable = [
        'uuid', 'disk', 'path', 'nama_asli', 'mime', 'ukuran', 'sha256', 'pemilik_type', 'pemilik_id', 'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pemilik(): MorphTo
    {
        return $this->morphTo();
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /** Disk diambil dari kolom `disk`, bukan dari disk aktif saat ini. */
    public function storage(): Filesystem
    {
        app(KredensialPenyimpanan::class)->terapkan();

        return Storage::disk($this->disk);
    }

    /** Siapa boleh mengunduh berkas privat ini (pengunggah, pengelola, dan pihak terkait pemiliknya). */
    public function bolehDilihat(User $user): bool
    {
        // Tangkapan layar laporan masalah: hanya pelapor & admin penangan.
        if ($this->pemilik_type === (new LaporanMasalah)->getMorphClass()) {
            return $this->diunggah_oleh === $user->id || ($user->hasRole('admin') && $user->can(Izin::KelolaLaporanMasalah->value));
        }
        if ($this->diunggah_oleh === $user->id || $user->can(Izin::KelolaPengumuman->value) || $user->can(Izin::KelolaMaster->value)) {
            return true;
        }
        $p = $this->pemilik;
        $dosen = $user->dosen;

        return match (true) {
            $p instanceof Persyaratan => true, // template syarat
            $p instanceof Panduan => true, // gambar Pusat Panduan
            $p instanceof Ujian => $p->skripsi->mahasiswa->user_id === $user->id
                || ($dosen && $p->dosen()->where('dosen_id', $dosen->id)->exists())
                // berkas yang dipakai ulang di ujian berikutnya (mis. laporan PPL/KP) juga terbuka bagi dosen ujian itu
                || ($dosen && UjianBerkas::query()->where('berkas_id', $this->id)->whereHas('ujian.dosen', fn ($q) => $q->where('dosen_id', $dosen->id))->exists())
                || $user->can(Izin::KelolaUjian->value) || $user->can(Izin::PutuskanJudul->value),
            $p instanceof Skripsi => $p->mahasiswa->user_id === $user->id
                || ($dosen && $p->pembimbing()->where('dosen_id', $dosen->id)->exists()) // termasuk pembimbing sebelum perubahan judul
                || $user->can(Izin::PutuskanJudul->value) || $user->can(Izin::SetujuiSidang->value) || $user->can(Izin::KelolaKelulusan->value),
            $p instanceof Mahasiswa => $p->user_id === $user->id
                || ($dosen && $p->dosen_pa_id === $dosen->id)
                || ($dosen && ReviewJudul::query()->where('dosen_id', $dosen->id)->whereHas('pengajuan', fn ($q) => $q->where('mahasiswa_id', $p->id))->exists())
                || ($dosen && $p->skripsiAktif?->peranDosen($dosen) !== null)
                || $user->can(Izin::PutuskanJudul->value) || $user->can(Izin::KelolaKompre->value) || $user->can(Izin::SetujuiSidang->value),
            $p instanceof RiwayatTransisi => $p->mahasiswa->user_id === $user->id
                || app(LayananTransisi::class)->bolehVerifikasi($user, $p)
                || ($dosen && $p->skripsi?->peranDosen($dosen) !== null),
            // Berkas coretan reviewer: reviewer itu & Koordinator Skripsi; mahasiswa setelah hasil diteruskan (bukan lagi direview).
            $p instanceof ReviewJudul => $dosen?->id === $p->dosen_id || $user->can(Izin::PutuskanJudul->value)
                || ($p->pengajuan->mahasiswa->user_id === $user->id && ! in_array($p->pengajuan->status, StatusJudul::berjalan(), true)),
            $p instanceof Dosen => $dosen?->id === $p->id
                || ($user->mahasiswa && PengumumanDosen::query()->where('lampiran_id', $this->id)->whereHas('penerima', fn ($q) => $q->whereKey($user->mahasiswa->id))->exists()),
            default => false,
        };
    }

    /** Jenis pratinjau di browser: 'pdf', 'gambar', atau null (harus diunduh). SVG/HTML sengaja tidak ditampilkan langsung. */
    public function jenisPratinjau(): ?string
    {
        $ext = strtolower(pathinfo($this->nama_asli, PATHINFO_EXTENSION));
        $mime = strtolower((string) $this->mime);

        return match (true) {
            $mime === 'application/pdf' || $ext === 'pdf' => 'pdf',
            in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)
                || in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true) => 'gambar',
            default => null,
        };
    }

    /** MIME yang aman dikirim inline untuk pratinjau. */
    public function mimePratinjau(): string
    {
        if ($this->jenisPratinjau() === 'pdf') {
            return 'application/pdf';
        }
        $ext = strtolower(pathinfo($this->nama_asli, PATHINFO_EXTENSION));

        return in_array($this->mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)
            ? $this->mime
            : ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream';
    }

    public function ukuranTerbaca(): string
    {
        $b = $this->ukuran;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($b < 1024 || $u === 'GB') {
                return round($b, 1).' '.$u;
            }
            $b /= 1024;
        }

        return $b.' B';
    }
}
