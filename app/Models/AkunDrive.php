<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Akun Google Drive yang dihubungkan admin. Disk Laravel-nya = "gdrive_{id}". */
class AkunDrive extends Model
{
    protected $table = 'akun_drive';

    protected $guarded = [];

    protected $hidden = ['refresh_token'];

    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
            'giliran' => 'boolean',
            'kuota_batas' => 'integer',
            'kuota_pakai' => 'integer',
            'kuota_dicek_at' => 'datetime',
            'diuji_at' => 'datetime',
        ];
    }

    public const AWALAN = 'gdrive_';

    public function disk(): string
    {
        return self::AWALAN.$this->id;
    }

    public static function dariDisk(?string $disk): ?self
    {
        if (! $disk || ! str_starts_with($disk, self::AWALAN)) {
            return null;
        }

        return static::find((int) substr($disk, strlen(self::AWALAN)));
    }

    public function persen(): ?float
    {
        return $this->kuota_batas ? round($this->kuota_pakai / $this->kuota_batas * 100, 1) : null;
    }

    public function sisa(): ?int
    {
        return $this->kuota_batas ? max(0, $this->kuota_batas - $this->kuota_pakai) : null;
    }

    /** Penuh menurut ambang admin (mis. 90%) setelah ditambah ukuran berkas yang akan diunggah. */
    public function penuh(int $tambah = 0): bool
    {
        if (! $this->kuota_batas) {
            return false;
        }
        $ambang = (float) pengaturan('drive.ambang');

        return ($this->kuota_pakai + $tambah) / $this->kuota_batas * 100 >= $ambang;
    }

    public function jumlahBerkas(): int
    {
        return Berkas::query()->where('disk', $this->disk())->count();
    }
}
