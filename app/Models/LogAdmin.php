<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Jejak tindakan admin (masuk sebagai pengguna lain, koreksi data). */
class LogAdmin extends Model
{
    protected $table = 'log_admin';

    protected $fillable = ['user_id', 'aksi', 'subjek_type', 'subjek_id', 'keterangan', 'data', 'ip'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public const AKSI = [
        'masuk_sebagai' => 'Masuk sebagai',
        'kembali' => 'Kembali ke admin',
        'koreksi_skripsi' => 'Koreksi skripsi',
        'koreksi_ujian' => 'Koreksi ujian',
        'koreksi_kompre' => 'Koreksi Kompre',
        'ganti_foto' => 'Ganti foto akun',
    ];

    public static function catat(string $aksi, string $keterangan, ?Model $subjek = null, array $data = [], ?int $userId = null): self
    {
        return static::query()->create([
            'user_id' => $userId ?? (session('penyamar_id') ?: auth()->id()),
            'aksi' => $aksi,
            'subjek_type' => $subjek?->getMorphClass(),
            'subjek_id' => $subjek?->getKey(),
            'keterangan' => $keterangan,
            'data' => $data ?: null,
            'ip' => request()?->ip(),
        ]);
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subjek(): MorphTo
    {
        return $this->morphTo();
    }
}
