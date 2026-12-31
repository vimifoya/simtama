<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Log sistem: semua kejadian penting dalam satu tabel, khusus dibaca admin.
 * Tidak bisa diubah atau dihapus (model menolak update/delete, tanpa route ubah/hapus).
 * Tiap baris menyimpan hash baris sebelumnya (rantai hash) agar perubahan langsung di database ketahuan.
 */
class LogSistem extends Model
{
    protected $table = 'log_sistem';

    public const UPDATED_AT = null;

    protected $guarded = [];

    /** Matikan pencatatan sementara (seeder data contoh, tes). */
    public static bool $mati = false;

    protected function casts(): array
    {
        return ['sebelum' => 'array', 'sesudah' => 'array', 'data' => 'array', 'created_at' => 'datetime'];
    }

    public const MODUL = [
        'auth' => 'Masuk & akun',
        'admin' => 'Tindakan admin',
        'pengaturan' => 'Pengaturan',
        'akun' => 'Akun & data master',
        'akademik' => 'Data akademik',
        'kompre' => 'Kompre',
        'judul' => 'Judul & pembimbing',
        'bimbingan' => 'Bimbingan & ACC',
        'ujian' => 'Seminar & sidang',
        'kelulusan' => 'Kelulusan',
        'transisi' => 'Mahasiswa transisi',
        'periode' => 'Periode',
        'berkas' => 'Berkas',
        'informasi' => 'Pengumuman, FAQ & panduan',
        'notifikasi' => 'Notifikasi & email',
        'sistem' => 'Tugas terjadwal & antrean',
    ];

    public const AKSI = [
        'login' => 'Masuk',
        'login_gagal' => 'Gagal masuk',
        'terkunci' => 'Akun terkunci sementara',
        'logout' => 'Keluar',
        'reset_sandi' => 'Atur ulang sandi',
        'login_google' => 'Masuk dengan Google',
        'masuk_sebagai' => 'Masuk sebagai',
        'kembali' => 'Kembali ke admin',
        'koreksi_skripsi' => 'Koreksi skripsi',
        'koreksi_ujian' => 'Koreksi ujian',
        'koreksi_kompre' => 'Koreksi Kompre',
        'ganti_foto' => 'Ganti foto akun',
        'buat' => 'Buat',
        'ubah' => 'Ubah',
        'hapus' => 'Hapus',
        'unggah' => 'Unggah berkas',
        'unduh' => 'Buka/unduh berkas',
        'terkirim' => 'Terkirim',
        'gagal' => 'Gagal',
        'tugas_gagal' => 'Tugas terjadwal gagal',
        'antrean_gagal' => 'Antrean gagal',
        'arsip' => 'Arsip tahunan',
        'pemeliharaan' => 'Mode pemeliharaan',
        'pengecualian' => 'Pengecualian',
        'setujui' => 'ACC / setujui',
        'kembalikan' => 'Kembalikan',
    ];

    /** Kunci yang isinya tidak pernah dicatat. */
    public const RAHASIA = '/(password|sandi|token|secret|rahasia|private|privat|api_?key|refresh|vapid|kredensial|remember|oauth)/i';

    /** Jalankan tanpa pencatatan model otomatis (mis. koreksi admin yang dicatat sendiri). */
    public static function tanpa(callable $f): mixed
    {
        $lama = static::$mati;
        static::$mati = true;
        try {
            return $f();
        } finally {
            static::$mati = $lama;
        }
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log sistem tidak bisa diubah.'));
        static::deleting(fn () => throw new LogicException('Log sistem tidak bisa dihapus.'));
    }

    /**
     * Catat satu kejadian. Pelaku = akun yang sedang masuk (atau penyamar saat "Masuk sebagai").
     *
     * @param  array<string, mixed>  $sebelum
     * @param  array<string, mixed>  $sesudah
     * @param  array<string, mixed>  $data
     */
    public static function catat(string $modul, string $aksi, string $keterangan, ?Model $subjek = null, array $sebelum = [], array $sesudah = [], array $data = [], ?User $pelaku = null): ?self
    {
        if (static::$mati) {
            return null;
        }
        try {
            $user = $pelaku ?? auth()->user();
            $penyamar = session()->isStarted() ? session('penyamar_id') : null;

            return static::tulis([
                'user_id' => $user?->getKey(),
                'pelaku_nama' => $user?->name,
                'peran' => $user ? $user->getRoleNames()->join(', ') : null,
                'penyamar_id' => $penyamar,
                'modul' => $modul,
                'aksi' => $aksi,
                'subjek_type' => $subjek?->getMorphClass(),
                'subjek_id' => $subjek?->getKey(),
                'subjek_label' => $subjek ? Str::limit(static::labelSubjek($subjek), 250) : null,
                'keterangan' => Str::limit($keterangan, 2000),
                'sebelum' => static::samarkan($sebelum) ?: null,
                'sesudah' => static::samarkan($sesudah) ?: null,
                'data' => static::samarkan($data) ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
                'perangkat' => app()->runningInConsole() ? 'Sistem (terjadwal)' : Str::limit((string) request()->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Tulis baris dengan rantai hash (dipakai juga migrasi penyalin log lama). */
    public static function tulis(array $baris): self
    {
        $baris['created_at'] = isset($baris['created_at']) ? Carbon::parse($baris['created_at']) : now();

        return DB::transaction(function () use ($baris) {
            $sebelum = static::query()->latest('id')->lockForUpdate()->value('hash');
            $log = new static($baris);
            $log->hash_sebelum = $sebelum;
            $log->hash = $log->hitungHash();
            $log->save();

            return $log;
        });
    }

    public function hitungHash(): string
    {
        $isi = array_map(fn ($v) => static::kanonik($v), [
            $this->created_at?->format('Y-m-d H:i:s'), $this->user_id, $this->modul, $this->aksi, $this->subjek_type, $this->subjek_id,
            $this->keterangan, $this->sebelum, $this->sesudah, $this->data, $this->ip,
        ]);

        return hash('sha256', $this->hash_sebelum.'|'.json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected static function kanonik(mixed $v): mixed
    {
        if (! is_array($v)) {
            return $v === null ? null : (string) $v;
        }
        ksort($v);

        return array_map(fn ($x) => static::kanonik($x), $v);
    }

    /** @return array<string, mixed> */
    public static function samarkan(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match(self::RAHASIA, $k)) {
                $data[$k] = $v === null || $v === '' ? $v : '••••';
            } elseif (is_array($v)) {
                $data[$k] = static::samarkan($v);
            } elseif (is_string($v) && strlen($v) > 1000) {
                $data[$k] = Str::limit($v, 1000);
            }
        }

        return $data;
    }

    /** @var array<string, string> */
    protected static array $labelMhs = [];

    public static function labelSubjek(Model $m): string
    {
        if (method_exists($m, 'labelLog')) {
            return $m->labelLog();
        }
        $dasar = Str::headline(class_basename($m)).' #'.$m->getKey();
        foreach (['judul', 'nama', 'name', 'nama_asli', 'pertanyaan', 'key'] as $k) {
            if (filled($m->getAttribute($k)) && is_scalar($m->getAttribute($k))) {
                $dasar .= ' · '.Str::limit((string) $m->getAttribute($k), 120);
                break;
            }
        }
        if ($m instanceof Mahasiswa) {
            return $dasar.' · '.$m->nim;
        }
        if ($mhs = static::mahasiswaDari($m)) {
            $dasar .= ' · '.$mhs;
        }

        return $dasar;
    }

    /** NPM + nama mahasiswa pemilik data (agar log bisa dicari dengan NPM/nama). */
    protected static function mahasiswaDari(Model $m): ?string
    {
        try {
            $id = $m->getAttribute('mahasiswa_id');
            if (! $id && ($sid = $m->getAttribute('skripsi_id'))) {
                $id = DB::table('skripsi')->where('id', $sid)->value('mahasiswa_id');
            }
            if (! $id && ($uid = $m->getAttribute('ujian_id'))) {
                $id = DB::table('ujian')->join('skripsi', 'skripsi.id', '=', 'ujian.skripsi_id')->where('ujian.id', $uid)->value('skripsi.mahasiswa_id');
            }
            if (! $id && $m instanceof Ujian) {
                $id = DB::table('skripsi')->where('id', $m->skripsi_id)->value('mahasiswa_id');
            }
            if (! $id) {
                return null;
            }

            return static::$labelMhs[$id] ??= (function () use ($id) {
                $r = DB::table('mahasiswa')->where('id', $id)->first(['nim', 'nama']);

                return $r ? $r->nim.' '.$r->nama : '';
            })() ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Periksa keutuhan rantai hash. Mengembalikan id baris pertama yang rusak, null bila utuh.
     *
     * @return array{jumlah: int, rusak: ?int}
     */
    public static function cekKeutuhan(): array
    {
        $jumlah = 0;
        $rusak = null;
        $hashSebelum = null;
        static::query()->orderBy('id')->chunk(500, function ($baris) use (&$jumlah, &$rusak, &$hashSebelum) {
            foreach ($baris as $l) {
                $jumlah++;
                if ($l->hash_sebelum !== $hashSebelum || ! hash_equals($l->hitungHash(), (string) $l->hash)) {
                    $rusak = $l->id;

                    return false;
                }
                $hashSebelum = $l->hash;
            }
        });

        return ['jumlah' => $jumlah, 'rusak' => $rusak];
    }

    public function getAksiLabelAttribute(): string
    {
        return self::AKSI[$this->aksi] ?? Str::headline($this->aksi);
    }

    public function getModulLabelAttribute(): string
    {
        return self::MODUL[$this->modul] ?? Str::headline($this->modul);
    }
}
