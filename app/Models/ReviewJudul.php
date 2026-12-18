<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/** Review judul + draf proposal oleh calon PU/PP. */
class ReviewJudul extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    protected $table = 'review_judul';

    protected $guarded = ['id'];

    public const KEPUTUSAN = [
        'acc' => ['ACC, bersedia membimbing', 'chip-ok'],
        'revisi' => ['Perlu revisi', 'chip-info'],
        'tidak_bersedia' => ['Tidak bersedia', 'chip-bad'],
    ];

    public const PERAN = ['pu' => 'Calon PU', 'pp' => 'Calon PP'];

    protected function casts(): array
    {
        return ['tenggat' => 'date', 'diputuskan_at' => 'datetime', 'aktif' => 'boolean', 'otomatis' => 'boolean'];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanJudul::class, 'pengajuan_judul_id');
    }

    /** Untuk folder berkas mahasiswa (PenyimpananBerkas::jalur). */
    public function mahasiswa(): HasOneThrough
    {
        return $this->hasOneThrough(Mahasiswa::class, PengajuanJudul::class, 'id', 'id', 'pengajuan_judul_id', 'mahasiswa_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    /** Masih menunggu keputusan reviewer. */
    public function scopeMenunggu(Builder $q): Builder
    {
        return $q->where('aktif', true)->whereNull('keputusan');
    }

    public function lewatTenggat(): bool
    {
        return $this->aktif && ! $this->keputusan && $this->tenggat && $this->tenggat->lt(today());
    }

    public function labelKeputusan(): string
    {
        return $this->keputusan ? self::KEPUTUSAN[$this->keputusan][0] : ($this->lewatTenggat() ? 'Lewat tenggat' : 'Menunggu');
    }

    public function chip(): string
    {
        return $this->keputusan ? self::KEPUTUSAN[$this->keputusan][1] : ($this->lewatTenggat() ? 'chip-bad' : 'chip-warn');
    }
}
