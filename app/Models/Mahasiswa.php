<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mahasiswa extends Model
{
    use DicatatLog;

    protected string $modulLog = 'akun';

    use HasFactory;

    public const STATUS = ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus', 'keluar' => 'Keluar'];

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id', 'nim', 'nama', 'angkatan', 'tgl_lahir', 'nik4', 'daftar_mandiri_at', 'ditinjau_at', 'dosen_pa_id', 'sks_lulus', 'ipk', 'ada_de', 'mk_pilihan', 'status', 'email', 'phone',
    ];

    protected function casts(): array
    {
        return ['ipk' => 'decimal:2', 'angkatan' => 'integer', 'sks_lulus' => 'integer', 'ada_de' => 'boolean', 'mk_pilihan' => 'array', 'tgl_lahir' => 'date', 'daftar_mandiri_at' => 'datetime', 'ditinjau_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dosenPa(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pa_id');
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('status', 'aktif');
    }

    public function kompre(): HasMany
    {
        return $this->hasMany(KomprePendaftaran::class);
    }

    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class);
    }

    public function skripsi(): HasMany
    {
        return $this->hasMany(Skripsi::class);
    }

    public function skripsiAktif(): HasOne
    {
        return $this->hasOne(Skripsi::class)->where('aktif', true)->latestOfMany();
    }

    public function minatTawaran(): HasMany
    {
        return $this->hasMany(MinatTawaran::class);
    }

    public function dataAkademik(): HasMany
    {
        return $this->hasMany(DataAkademik::class);
    }

    public function riwayatTransisi(): HasOne
    {
        return $this->hasOne(RiwayatTransisi::class);
    }

    /** Mahasiswa transisi yang riwayat skripsinya belum disahkan: belum bisa mengajukan judul / daftar ujian. */
    public function menungguRiwayat(): bool
    {
        return $this->riwayatTransisi()->belumSah()->exists();
    }

    public function lulusKompre(): bool
    {
        return $this->kompre()->where('status', 'lulus')->exists();
    }

    /**
     * Mahasiswa aktif untuk dasar kuota bimbingan: berstatus aktif dan sudah
     * mengajukan judul (pengajuan selain yang ditolak), belum lulus.
     */
    public function scopeAktifSkripsi(Builder $q): void
    {
        $q->aktif()->whereHas('pengajuanJudul', fn ($w) => $w->where('status', '!=', 'ditolak'));
    }
}
