<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    use DicatatLog;

    protected string $modulLog = 'akun';

    use HasFactory;

    protected $table = 'dosen';

    protected $fillable = [
        'user_id', 'nip', 'nidn', 'nama', 'gelar_depan', 'gelar_belakang',
        'homebase', 'instansi', 'kbk', 'jabatan', 'pendidikan', 'email', 'phone', 'aktif',
        'kontak_email', 'kontak_wa', 'wa', 'kontak_jam', 'kontak_catatan', 'templat_wa', 'templat_email', 'cuti_dari', 'cuti_sampai', 'cuti_ket',
    ];

    protected function casts(): array
    {
        return ['homebase' => 'boolean', 'aktif' => 'boolean', 'kontak_email' => 'boolean', 'kontak_wa' => 'boolean', 'cuti_dari' => 'date', 'cuti_sampai' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mahasiswaBimbinganAkademik(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'dosen_pa_id');
    }

    public function jadwalBimbingan(): HasMany
    {
        return $this->hasMany(JadwalBimbingan::class)->orderBy('hari')->orderBy('mulai');
    }

    public function pengumumanDosen(): HasMany
    {
        return $this->hasMany(PengumumanDosen::class);
    }

    /** Sedang tidak tersedia untuk bimbingan (cuti/dinas/studi) pada rentang yang diisi. */
    public function sedangCuti(): bool
    {
        return $this->cuti_sampai && ! $this->cuti_sampai->lt(today()) && (! $this->cuti_dari || ! $this->cuti_dari->gt(today()));
    }

    public function tawaranJudul(): HasMany
    {
        return $this->hasMany(TawaranJudul::class);
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(Pembimbing::class);
    }

    public function bimbinganAktif(): HasMany
    {
        return $this->hasMany(Pembimbing::class)->where('aktif', true)
            ->whereHas('skripsi', fn ($q) => $q->where('aktif', true));
    }

    public function getJabatanLabelAttribute(): ?string
    {
        return config('simtama.jabatan')[$this->jabatan] ?? null;
    }

    /**
     * Syarat PU/PP (pengaturan admin, bawaan Panduan Skripsi 2026):
     *  - PU: homebase Informatika, jabatan min. Lektor, atau Asisten Ahli dengan S3.
     *  - PP: jabatan akademik min. Asisten Ahli.
     * Mengembalikan alasan bila tidak memenuhi, null bila memenuhi. Kuota dicek terpisah.
     */
    public function alasanTidakMemenuhi(string $peran): ?string
    {
        if (! $this->aktif) {
            return 'Dosen tidak aktif';
        }
        $urut = array_keys(config('simtama.jabatan'));
        $nama = config('simtama.jabatan');
        $min = (string) pengaturan($peran === 'pu' ? 'pembimbing.pu_jabatan_min' : 'pembimbing.pp_jabatan_min');
        if ($min !== '' && ! $this->jabatan) {
            return 'Jabatan akademik belum diisi di data dosen';
        }
        $label = $peran === 'pu' ? 'PU' : 'PP';
        if ($peran === 'pu' && pengaturan('pembimbing.pu_homebase') && ! $this->homebase) {
            return 'PU harus dosen homebase Informatika';
        }
        if ($min !== '' && array_search($this->jabatan, $urut, true) < array_search($min, $urut, true)) {
            $s3 = $peran === 'pu' && pengaturan('pembimbing.pu_aa_s3') && $this->pendidikan === 's3';
            if (! $s3) {
                return $label.' minimal '.($nama[$min] ?? $min).($peran === 'pu' && pengaturan('pembimbing.pu_aa_s3') ? ', atau bergelar S3' : '');
            }
        }

        return null;
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }

    public function scopeHomebase(Builder $q): void
    {
        $q->where('homebase', true);
    }

    public function getNamaLengkapAttribute(): string
    {
        return trim(collect([$this->gelar_depan, $this->nama])->filter()->join(' ')
            .($this->gelar_belakang ? ', '.$this->gelar_belakang : ''));
    }
}
