<?php

namespace App\Models;

use App\Enums\Jalur;
use App\Enums\StatusJudul;
use App\Models\Concerns\DicatatLog;
use App\Models\Concerns\PunyaTokenJudul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengajuanJudul extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    use PunyaTokenJudul;

    protected $table = 'pengajuan_judul';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => StatusJudul::class, 'jalur' => Jalur::class, 'diputuskan_at' => 'datetime'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function tawaran(): BelongsTo
    {
        return $this->belongsTo(TawaranJudul::class, 'tawaran_judul_id');
    }

    public function usulPu(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'usul_pu_id');
    }

    public function usulPp(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'usul_pp_id');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'proposal_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function review(): HasMany
    {
        return $this->hasMany(ReviewJudul::class, 'pengajuan_judul_id')->orderBy('putaran')->orderByRaw("case when peran_calon = 'pu' then 0 else 1 end")->orderBy('id');
    }

    /** Review putaran terakhir yang masih berlaku (tidak diganti). */
    public function reviewAktif(): HasMany
    {
        return $this->hasMany(ReviewJudul::class, 'pengajuan_judul_id')->where('aktif', true)
            ->where('putaran', fn ($q) => $q->selectRaw('max(putaran)')->from('review_judul as r2')->whereColumn('r2.pengajuan_judul_id', 'review_judul.pengajuan_judul_id'))
            ->orderByRaw("case when peran_calon = 'pu' then 0 else 1 end");
    }
}
