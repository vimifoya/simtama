<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Artikel jalur publikasi: satu baris per pengiriman ke satu jurnal/prosiding. */
class Artikel extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'artikel';

    protected $guarded = ['id'];

    public const STATUS = [
        'disubmit' => ['Disubmit', 'chip-neutral'],
        'review' => ['Dalam review', 'chip-warn'],
        'revisi' => ['Revisi dari jurnal', 'chip-warn'],
        'diterima' => ['Diterima (LoA)', 'chip-ok'],
        'terbit' => ['Terbit', 'chip-ok'],
        'ditolak' => ['Ditolak', 'chip-bad'],
    ];

    public const JENIS = ['jurnal' => 'Jurnal', 'prosiding' => 'Prosiding internasional'];

    protected function casts(): array
    {
        return ['tgl_submit' => 'date', 'tgl_diterima' => 'date'];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function naskah(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'naskah_id');
    }

    public function loa(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'loa_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(ArtikelRiwayat::class)->latest('tanggal')->latest('id');
    }

    public function diterima(): bool
    {
        return in_array($this->status, ['diterima', 'terbit'], true);
    }

    public function berjalan(): bool
    {
        return in_array($this->status, ['disubmit', 'review', 'revisi'], true);
    }

    public function peringkatLabel(): string
    {
        return pengaturan('publikasi.peringkat')[$this->peringkat][0] ?? $this->peringkat;
    }

    /** Isian awal indikator peringkat Lamp. 30 (null = dinilai dosen). */
    public function skorPeringkat(): ?int
    {
        return pengaturan('publikasi.peringkat')[$this->peringkat][1] ?? null;
    }
}
