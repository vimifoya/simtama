<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tanda "tidak bisa" dosen: per tanggal (slot `jam` atau sehari penuh) atau pola rutin per hari (`hari_iso`, berlaku_dari–sampai). Tanpa tanda = bersedia. */
class KesediaanDosen extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'kesediaan_dosen';

    protected $guarded = ['id'];

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'berlaku_dari' => 'date', 'berlaku_sampai' => 'date', 'hari_iso' => 'integer'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function rutin(): bool
    {
        return $this->tanggal === null;
    }

    /** Berlaku pada tanggal ini (belum memeriksa jam). */
    public function kena(\DateTimeInterface $tgl): bool
    {
        $t = $tgl->format('Y-m-d');
        if ($this->tanggal) {
            return $this->tanggal->format('Y-m-d') === $t;
        }

        return (int) $tgl->format('N') === $this->hari_iso
            && (! $this->berlaku_dari || $this->berlaku_dari->format('Y-m-d') <= $t)
            && (! $this->berlaku_sampai || $this->berlaku_sampai->format('Y-m-d') >= $t);
    }

    public function keterangan(): string
    {
        $jam = $this->jam ? 'pukul '.$this->jam : 'sehari penuh';

        return $this->rutin()
            ? 'Setiap '.self::HARI[$this->hari_iso].' '.$jam.($this->berlaku_sampai ? ' s.d. '.$this->berlaku_sampai->translatedFormat('j M Y') : '')
            : $this->tanggal->translatedFormat('D, j M Y').' '.$jam;
    }
}
