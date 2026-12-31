<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use App\Support\RantaiPersetujuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanAcc extends Model
{
    use DicatatLog;

    protected string $modulLog = 'bimbingan';

    /** Label lengkap (dokumen & halaman verifikasi). */
    public const JENIS = [
        'acc_proposal' => 'ACC proposal & rekomendasi Seminar Proposal',
        'rekomendasi_semhas' => 'Rekomendasi pendaftaran Seminar Hasil',
        'acc_artikel' => 'Persetujuan artikel untuk disubmit ke jurnal/prosiding',
        'rekomendasi_sidang' => 'Persetujuan naskah & rekomendasi Sidang Skripsi',
        'ganti_judul' => 'Persetujuan perubahan judul skripsi',
        'pindah_jalur' => 'Persetujuan pindah jalur skripsi',
    ];

    /** Jenis permohonan perubahan (tanpa syarat log bimbingan; isi di kolom data). Lihat LayananPerubahan. */
    public const PERUBAHAN = ['ganti_judul', 'pindah_jalur'];

    /**
     * Aturan tiap jenis: judul singkat, fase bimbingan yang dihitung, ujian yang direkomendasikan.
     * Siapa yang menyetujui diatur admin: App\Support\RantaiPersetujuan.
     */
    public const ATURAN = [
        'acc_proposal' => ['judul' => 'ACC proposal', 'naskah' => 'Naskah proposal final', 'fase' => 'proposal', 'ujian' => 'sempro'],
        'acc_artikel' => ['judul' => 'Persetujuan submit artikel', 'naskah' => 'Naskah artikel', 'fase' => 'artikel', 'ujian' => null],
        'rekomendasi_semhas' => ['judul' => 'Rekomendasi Seminar Hasil', 'naskah' => 'Naskah hasil penelitian', 'fase' => 'hasil', 'ujian' => 'semhas'],
        'rekomendasi_sidang' => ['judul' => 'Rekomendasi Sidang', 'naskah' => 'Naskah skripsi lengkap', 'fase' => 'pra_sidang', 'ujian' => 'sidang'],
        'ganti_judul' => ['judul' => 'Perubahan judul', 'naskah' => 'Draf proposal judul baru', 'fase' => null, 'ujian' => null],
        'pindah_jalur' => ['judul' => 'Pindah jalur', 'naskah' => 'Pernyataan komitmen publikasi (Lamp. 20)', 'fase' => null, 'ujian' => null],
    ];

    /** @return array{judul: string, naskah: string, fase: ?string, ujian: ?string} */
    public function aturan(): array
    {
        return self::ATURAN[$this->jenis];
    }

    /** Permohonan yang menunggu keputusan peran ini sekarang (semua giliran sebelumnya sudah setuju). */
    public function scopeGiliran(Builder $q, string $peran): Builder
    {
        return $q->where('status', 'menunggu')
            ->whereHas('persetujuan', fn ($p) => $p->where('peran', $peran)->where('status', 'menunggu'))
            ->whereDoesntHave('persetujuan', fn ($p) => $p->whereIn('peran', RantaiPersetujuan::sebelum($peran))->where('status', '!=', 'setuju'));
    }

    /** Permohonan yang nanti sampai ke peran ini, masih di giliran sebelumnya. */
    public function scopeBelumGiliran(Builder $q, string $peran): Builder
    {
        return $q->where('status', 'menunggu')
            ->whereHas('persetujuan', fn ($p) => $p->where('peran', $peran)->where('status', 'menunggu'))
            ->whereHas('persetujuan', fn ($p) => $p->whereIn('peran', RantaiPersetujuan::sebelum($peran))->where('status', 'menunggu'));
    }

    public function perubahan(): bool
    {
        return in_array($this->jenis, self::PERUBAHAN, true);
    }

    public const STATUS = ['menunggu' => ['Menunggu persetujuan', 'chip-warn'], 'disetujui' => ['Disetujui', 'chip-ok'], 'ditolak' => ['Dikembalikan', 'chip-bad']];

    protected $table = 'permohonan_acc';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime', 'data' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class)->orderByRaw("case peran when 'pu' then 0 when 'pp' then 1 when 'koord' then 2 else 3 end");
    }
}
