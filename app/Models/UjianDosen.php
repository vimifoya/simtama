<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianDosen extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'ujian_dosen';

    protected $guarded = ['id'];

    /** Revisi setelah seminar/sidang hanya diperiksa pembimbing (keputusan prodi 2026-12). */
    public const PERAN_REVISI = ['pu', 'pp'];

    public const KEHADIRAN = ['luring' => 'Luring', 'daring' => 'Daring', 'tidak' => 'Tidak hadir'];

    protected function casts(): array
    {
        return [
            'skor' => 'array', 'nilai' => 'decimal:2', 'nilai_artikel' => 'decimal:2', 'naskah_diterima_at' => 'datetime',
            'dinilai_at' => 'datetime', 'revisi_at' => 'datetime',
        ];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function buktiNilai(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'bukti_nilai_id');
    }

    public function buktiRevisi(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'bukti_revisi_id');
    }

    public function peranLabel(): string
    {
        return Ujian::PERAN[$this->peran] ?? $this->peran;
    }

    public function periksaRevisi(): bool
    {
        return in_array($this->peran, self::PERAN_REVISI, true);
    }

    public function penguji(): bool
    {
        return in_array($this->peran, ['ketua', 'anggota'], true);
    }
}
