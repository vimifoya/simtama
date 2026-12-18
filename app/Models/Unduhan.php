<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unduhan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'informasi';

    public const KATEGORI = ['panduan' => 'Panduan', 'template' => 'Template lampiran', 'formulir' => 'Formulir', 'lainnya' => 'Lainnya'];

    protected $table = 'unduhan';

    protected $fillable = ['judul', 'keterangan', 'kategori', 'berkas_id', 'utama', 'publik', 'urutan', 'jumlah_unduh'];

    protected function casts(): array
    {
        return ['utama' => 'boolean', 'publik' => 'boolean'];
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    /** Menjadikan berkas ini satu-satunya "utama" (tombol Unduh Panduan). */
    public function jadikanUtama(): void
    {
        static::query()->whereKeyNot($this->id)->update(['utama' => false]);
        $this->update(['utama' => true, 'publik' => true]);
    }
}
