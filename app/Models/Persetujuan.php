<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persetujuan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'bimbingan';

    public const PERAN = ['pu' => 'Pembimbing Utama', 'pp' => 'Pembimbing Pendamping', 'koord' => 'Koordinator Skripsi', 'kaprodi' => 'Koordinator Program Studi'];

    /** Singkatan untuk lencana. */
    public const SINGKAT = ['pu' => 'PU', 'pp' => 'PP', 'koord' => 'KS', 'kaprodi' => 'KP'];

    protected $table = 'persetujuan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diputuskan_at' => 'datetime'];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(PermohonanAcc::class, 'permohonan_acc_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
