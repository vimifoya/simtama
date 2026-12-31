<?php

namespace App\Models;

use App\Enums\FaseBimbingan;
use App\Enums\Jalur;
use App\Enums\TahapSkripsi;
use App\Models\Concerns\DicatatLog;
use App\Models\Concerns\PunyaTokenJudul;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Skripsi extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    use PunyaTokenJudul;

    protected $table = 'skripsi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'jalur' => Jalur::class, 'tahap' => TahapSkripsi::class, 'aktif' => 'boolean', 'transisi' => 'boolean', 'data_migrasi' => 'boolean', 'tgl_mulai' => 'date',
            'akhir_diajukan_at' => 'datetime', 'arsip_publik' => 'boolean', 'nilai_akhir' => 'float', 'rincian_nilai' => 'array', 'tgl_lulus' => 'date', 'disahkan_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    /** Skripsi sebelum perubahan judul (bila skripsi ini hasil Lamp. 24). */
    public function asal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'skripsi_asal_id');
    }

    /** Pengajuan judul asal (draf proposal awal = berkas pertama riwayat bimbingan). */
    public function pengajuanJudul(): HasOne
    {
        return $this->hasOne(PengajuanJudul::class)->latestOfMany();
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(Pembimbing::class);
    }

    public function pembimbingAktif(): HasMany
    {
        return $this->hasMany(Pembimbing::class)->where('aktif', true)->orderByDesc('peran');
    }

    public function pu(): HasOne
    {
        return $this->hasOne(Pembimbing::class)->where('aktif', true)->where('peran', 'pu');
    }

    public function pp(): HasOne
    {
        return $this->hasOne(Pembimbing::class)->where('aktif', true)->where('peran', 'pp');
    }

    public function log(): HasMany
    {
        return $this->hasMany(BimbinganLog::class);
    }

    public function artikel(): HasMany
    {
        return $this->hasMany(Artikel::class)->latest('id');
    }

    public function berkasAkhir(): HasMany
    {
        return $this->hasMany(BerkasAkhir::class);
    }

    public function pengesah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh');
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class)->latest('id');
    }

    public function permohonanAcc(): HasMany
    {
        return $this->hasMany(PermohonanAcc::class);
    }

    /** Fase bimbingan yang sedang berjalan menurut tahap dan jalur. */
    public function faseBimbingan(): FaseBimbingan
    {
        return match ($this->tahap) {
            TahapSkripsi::Proposal, TahapSkripsi::Sempro => FaseBimbingan::Proposal,
            TahapSkripsi::Penelitian, TahapSkripsi::Semhas, TahapSkripsi::Artikel => $this->jalur === Jalur::Publikasi ? FaseBimbingan::Artikel : FaseBimbingan::Hasil,
            // Jalur publikasi: bimbingan setelah Sempro sampai rekomendasi sidang dihitung satu fase (artikel).
            TahapSkripsi::Sidang => $this->jalur === Jalur::Publikasi ? FaseBimbingan::Artikel : FaseBimbingan::PraSidang,
            default => FaseBimbingan::PraSidang,
        };
    }

    /**
     * Mahasiswa transisi: Kompre wajib lulus sebelum daftar Sidang (bukan sebelum Sempro).
     * Diatur staf (kolom transisi), atau otomatis: data migrasi, atau dimulai sebelum pengaturan kompre.transisi_sebelum.
     */
    public function isTransisi(): bool
    {
        if ($this->transisi !== null) {
            return $this->transisi;
        }
        if ($this->data_migrasi) {
            return true;
        }
        $batas = pengaturan('kompre.transisi_sebelum');

        return $batas && $this->tgl_mulai && $this->tgl_mulai->lt(CarbonImmutable::parse($batas));
    }

    /** Dosen ini pembimbing aktif skripsi ini? Mengembalikan peran (pu/pp) atau null. */
    public function peranDosen(?Dosen $dosen): ?string
    {
        return $dosen ? $this->pembimbingAktif->firstWhere('dosen_id', $dosen->id)?->peran : null;
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }
}
