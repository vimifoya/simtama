<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use App\Support\TeksAlur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/** Tanya-jawab untuk Asisten SIMTAMA, dikelola staf. */
class Faq extends Model
{
    use DicatatLog;

    protected string $modulLog = 'informasi';

    protected $table = 'faq';

    protected $guarded = ['id'];

    /** Pengaturan yang boleh disisipkan ke jawaban sebagai [[kunci]] (jangan tambahkan pengaturan rahasia). Aturan alur & jadwal: lihat TeksAlur. */
    public const ANGKA = [
        'prodi.nama', 'prodi.fakultas', 'prodi.universitas', 'prodi.email', 'prodi.telepon', 'prodi.alamat', 'prodi.instagram', 'prodi.website',
        'kompre.sks_min', 'kompre.nilai_lulus', 'periode.ujian.hari_awal_bulan', 'periode.kompre.hari_akhir_bulan',
        'bimbingan.min_log', 'akademik.batas_pa_hari', 'kemiripan.ambang', 'kemiripan.merah', 'revisi.minor_hari', 'revisi.major_hari',
        'sempro.sks_min', 'semhas.sks_min', 'semhas.maks_bulan', 'sidang.sks_min', 'sidang.maks_bulan', 'sidang.publikasi_min_bulan',
        'sidang.publikasi_maks_bulan', 'sidang.toefl_min', 'sidang.turnitin_maks', 'ujian.min_audiens', 'ujian.naskah_hari', 'ujian.durasi_menit',
        'penyimpanan.maks_mb', 'akun.sandi_sementara_hari',
    ];

    /** Jawaban dengan [[kunci]] diganti nilai pengaturan saat ini. */
    public static function isiAngka(string $teks): string
    {
        return preg_replace_callback('/\[\[([a-z0-9_.]+)\]\]/', function ($m) {
            if (! in_array($m[1], self::ANGKA, true)) {
                return TeksAlur::isi($m[1]) ?? $m[0];
            }
            $v = pengaturan($m[1]);

            return is_array($v) ? implode(', ', $v) : (string) ($v ?? '-');
        }, $teks);
    }

    public function jawabanTampil(): string
    {
        return self::isiAngka((string) $this->jawaban);
    }

    protected function casts(): array
    {
        return ['publik' => 'boolean', 'aktif' => 'boolean'];
    }

    /** @return list<string> pertanyaan + variasi */
    public function kalimat(): array
    {
        return array_values(array_filter(array_map('trim', array_merge([$this->pertanyaan], preg_split('/\r\n|\n|\r/', (string) $this->variasi)))));
    }

    /** @return array{0: string, 1: string}|null [label, url] */
    public function tautan(): ?array
    {
        return $this->rute && Route::has($this->rute) ? [$this->label_rute ?: 'Buka halaman', route($this->rute)] : null;
    }
}
