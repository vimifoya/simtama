<?php

namespace App\Models;

use App\Enums\Izin;
use App\Support\KredensialPenyimpanan;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Berkas extends Model
{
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
        if ($this->diunggah_oleh === $user->id || $user->can(Izin::KelolaPengumuman->value) || $user->can(Izin::KelolaMaster->value)) {
            return true;
        }
        $p = $this->pemilik;
        $dosen = $user->dosen;

        return match (true) {
            $p instanceof Persyaratan => true, // template syarat
            $p instanceof Ujian => $p->skripsi->mahasiswa->user_id === $user->id
                || ($dosen && $p->dosen()->where('dosen_id', $dosen->id)->exists())
                || $user->can(Izin::KelolaUjian->value) || $user->can(Izin::PutuskanJudul->value),
            $p instanceof Skripsi => $p->mahasiswa->user_id === $user->id
                || ($dosen && $p->pembimbing()->where('dosen_id', $dosen->id)->exists()) // termasuk pembimbing sebelum perubahan judul
                || $user->can(Izin::PutuskanJudul->value) || $user->can(Izin::SetujuiSidang->value) || $user->can(Izin::KelolaKelulusan->value),
            $p instanceof Mahasiswa => $p->user_id === $user->id
                || ($dosen && $p->dosen_pa_id === $dosen->id)
                || ($dosen && $p->skripsiAktif?->peranDosen($dosen) !== null)
                || $user->can(Izin::PutuskanJudul->value) || $user->can(Izin::KelolaKompre->value),
            default => false,
        };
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
