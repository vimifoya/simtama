<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Syarat berkas pendaftaran seminar/sidang, diatur prodi. */
class Persyaratan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'pengaturan';

    protected $table = 'persyaratan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['wajib' => 'boolean', 'ttd_basah' => 'boolean', 'aktif' => 'boolean'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'template_id');
    }

    /** Syarat aktif untuk jenis ujian & jalur tertentu, terurut. */
    public function scopeUntuk(Builder $q, string $jenis, ?string $jalur): void
    {
        $q->where('untuk', $jenis)->where('aktif', true)
            ->where(fn ($w) => $w->whereNull('jalur')->when($jalur, fn ($w) => $w->orWhere('jalur', $jalur)))
            ->orderBy('urutan')->orderBy('id');
    }

    /** @return list<string> */
    public function ekstensi(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($this->tipe)))));
    }

    public function maksKb(): int
    {
        return (int) ($this->maks_mb ?: pengaturan('penyimpanan.maks_mb', 20)) * 1024;
    }
}
