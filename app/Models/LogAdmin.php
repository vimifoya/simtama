<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Arsip jejak tindakan admin lama. Pencatatan baru lewat LogSistem. */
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

    /** Sejak Log sistem: tindakan admin dicatat ke log_sistem (modul admin). Tabel log_admin hanya arsip lama. */
    public static function catat(string $aksi, string $keterangan, ?Model $subjek = null, array $data = [], ?int $userId = null): ?LogSistem
    {
        $pelaku = User::query()->find($userId ?? (session('penyamar_id') ?: auth()->id()));

        return LogSistem::catat('admin', $aksi, $keterangan, $subjek, (array) ($data['sebelum'] ?? []), (array) ($data['sesudah'] ?? []),
            collect($data)->except(['sebelum', 'sesudah'])->all(), $pelaku);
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
