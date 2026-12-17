<?php

namespace App\Models;

use App\Enums\StatusKompre;
use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomprePendaftaran extends Model
{
    use DicatatLog;

    protected string $modulLog = 'kompre';

    protected $table = 'kompre_pendaftaran';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => StatusKompre::class,
            'pernyataan_tanpa_de' => 'boolean',
            'data_lama' => 'boolean',
            'pa_at' => 'datetime',
            'diverifikasi_at' => 'datetime',
            'dinilai_at' => 'datetime',
            'jadwal' => 'datetime',
            'nilai_klaster1' => 'float',
            'nilai_klaster2' => 'float',
            'nilai_akhir' => 'float',
            'ipk_saat_daftar' => 'decimal:2',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function pa(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pa_id');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'penguji_id');
    }

    public function transkrip(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'transkrip_id');
    }

    public function scopeBerjalan(Builder $q): void
    {
        $q->whereIn('status', array_map(fn ($s) => $s->value, array_filter(StatusKompre::cases(), fn ($s) => $s->berjalan())));
    }

    /** Nilai akhir = 50% Klaster 1 + 50% Klaster 2. */
    public static function hitungAkhir(float $k1, float $k2): float
    {
        $b = max(0, min(100, (float) pengaturan('kompre.bobot_klaster1'))) / 100;

        return round($b * $k1 + (1 - $b) * $k2, 2);
    }
}
