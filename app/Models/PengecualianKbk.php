<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Koordinator Skripsi membolehkan mahasiswa memilih KBK walau syarat MK pilihan belum terpenuhi (wajib alasan). */
class PengecualianKbk extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    protected $table = 'pengecualian_kbk';

    protected $guarded = ['id'];

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pemberi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh');
    }
}
