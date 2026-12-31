<?php

namespace App\Livewire\Admin;

use App\Listeners\CatatLogSistem;
use App\Models\AkunDrive;
use App\Models\Cadangan;
use App\Models\LogSistem;
use App\Services\PenyimpananBerkas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Kesehatan sistem (khusus admin): cron, antrean & email gagal, penyimpanan/Drive, cadangan, versi, log & galat terbaru.
 * Setiap pemeriksaan menghasilkan status ok | perhatian | masalah.
 */
#[Title('Kesehatan sistem')]
class Kesehatan extends Component
{
    public ?array $keutuhan = null;

    public function cobaUlang(string $uuid): void
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        LogSistem::catat('sistem', 'antrean_ulang', 'Mencoba ulang antrean gagal '.$uuid);
        session()->flash('status', 'Dimasukkan kembali ke antrean. Akan diproses pada putaran tugas terjadwal berikutnya.');
    }

    public function cobaUlangSemua(): void
    {
        $n = DB::table('failed_jobs')->count();
        Artisan::call('queue:retry', ['id' => ['all']]);
        LogSistem::catat('sistem', 'antrean_ulang', "Mencoba ulang semua antrean gagal ($n)");
        session()->flash('status', "$n antrean gagal dimasukkan kembali.");
    }

    public function buang(string $uuid): void
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        LogSistem::catat('sistem', 'antrean_buang', 'Membuang antrean gagal '.$uuid);
    }

    public function cekKeutuhan(): void
    {
        $this->keutuhan = LogSistem::cekKeutuhan();
    }

    protected function cron(): array
    {
        $terakhir = Cache::get(CatatLogSistem::CRON_TERAKHIR);
        $t = $terakhir ? Carbon::parse($terakhir) : null;
        $menit = $t ? (int) $t->diffInMinutes(now()) : null;

        return [
            'status' => $t === null || $menit > 60 ? 'masalah' : ($menit > 10 ? 'perhatian' : 'ok'),
            'terakhir' => $t,
            'pesan' => $t === null
                ? 'Tugas terjadwal belum pernah berjalan. Email, pengingat, dan cadangan tidak akan terkirim sampai cron dipasang di server.'
                : ($menit > 10 ? 'Tugas terjadwal terakhir berjalan '.$t->diffForHumans().'. Seharusnya tiap menit.' : 'Berjalan normal.'),
        ];
    }

    protected function antrean(): array
    {
        $tunggu = DB::table('jobs')->count();
        $tertua = DB::table('jobs')->min('created_at');
        $tertua = $tertua ? Carbon::createFromTimestamp($tertua) : null;
        $gagal = DB::table('failed_jobs')->orderByDesc('id')->limit(20)->get()->map(function ($j) {
            $p = json_decode($j->payload, true) ?: [];
            $nama = class_basename($p['displayName'] ?? 'Tugas');

            return [
                'uuid' => $j->uuid,
                'nama' => match ($nama) {
                    'SendQueuedNotifications' => 'Kirim notifikasi/email',
                    'SendQueuedMailable' => 'Kirim email',
                    default => $nama,
                },
                'waktu' => Carbon::parse($j->failed_at),
                'pesan' => Str::limit(strtok((string) $j->exception, "\n"), 220),
            ];
        });
        $jumlahGagal = DB::table('failed_jobs')->count();
        $notifGagal = LogSistem::query()->where('modul', 'notifikasi')->where('aksi', 'gagal')->where('created_at', '>=', now()->subDays(7))->count()
            + DB::table('failed_jobs')->where('failed_at', '>=', now()->subDays(7))->where('payload', 'like', '%SendQueuedNotifications%')->count();
        $macet = $tertua && $tertua->lt(now()->subMinutes(30));

        return [
            'status' => $jumlahGagal > 0 || $macet ? ($macet ? 'masalah' : 'perhatian') : 'ok',
            'tunggu' => $tunggu, 'tertua' => $tertua, 'gagal' => $gagal, 'jumlah_gagal' => $jumlahGagal, 'notif_gagal' => $notifGagal,
            'pesan' => $macet ? 'Ada antrean menunggu lebih dari 30 menit. Periksa tugas terjadwal.'
                : ($jumlahGagal ? $jumlahGagal.' tugas gagal. Coba ulang setelah penyebabnya diperbaiki (mis. pengaturan email).' : 'Tidak ada antrean gagal.'),
        ];
    }

    protected function penyimpanan(PenyimpananBerkas $s): array
    {
        $aktif = $s->diskAktif();
        $akun = AkunDrive::query()->orderBy('urutan')->get();
        $bebas = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        $bermasalah = $akun->whereNotNull('galat')->count();
        $siap = $akun->filter(fn ($a) => $a->giliran && ! $a->galat && ! $a->penuh())->count();
        $serverSempit = $bebas !== false && $total && $bebas / $total < 0.1;

        $status = 'ok';
        $pesan = 'Unggahan tersimpan dengan baik.';
        if ($aktif === 'gdrive' && $siap === 0) {
            [$status, $pesan] = ['masalah', 'Tidak ada akun Google Drive yang siap; unggahan sementara disimpan di server.'];
        } elseif ($bermasalah) {
            [$status, $pesan] = ['perhatian', $bermasalah.' akun Google Drive bermasalah.'];
        } elseif ($aktif === 'gdrive' && $siap === 1 && $akun->count() > 0 && ($akun->firstWhere(fn ($a) => $a->giliran && ! $a->galat)?->persen() ?? 0) >= 80) {
            [$status, $pesan] = ['perhatian', 'Akun Google Drive terakhir hampir penuh. Siapkan akun tambahan.'];
        } elseif ($serverSempit) {
            [$status, $pesan] = ['perhatian', 'Ruang disk server tinggal sedikit.'];
        }

        return [
            'status' => $status, 'pesan' => $pesan, 'aktif' => config("simtama.disk_berkas.$aktif.label", $aktif),
            'akun' => $akun, 'bebas' => $bebas ?: null, 'total' => $total ?: null,
            'lokal' => DB::table('berkas')->where('disk', 'berkas_lokal')->whereNull('deleted_at')->count(),
        ];
    }

    protected function cadangan(): array
    {
        $ok = Cadangan::query()->where('status', 'ok')->latest('id')->first();
        $gagal = Cadangan::query()->where('status', 'gagal')->latest('id')->first();
        $aktif = (bool) pengaturan('cadangan.aktif');
        $lama = ! $ok || $ok->created_at->lt(now()->subHours(36));

        return [
            'status' => ! $aktif ? 'perhatian' : ($lama ? 'masalah' : ($ok->disk ? 'ok' : 'perhatian')),
            'terakhir' => $ok, 'gagal' => $gagal && (! $ok || $gagal->id > $ok->id) ? $gagal : null,
            'pesan' => ! $aktif ? 'Cadangan otomatis dimatikan.'
                : ($lama ? 'Belum ada cadangan dalam 36 jam terakhir.' : ($ok->disk ? 'Cadangan terbaru tersimpan di server dan Google Drive.' : 'Cadangan terbaru hanya ada di server.')),
        ];
    }

    protected function versi(): array
    {
        $db = DB::connection();
        try {
            $versiDb = $db->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (\Throwable) {
            $versiDb = null;
        }
        $wajib = ['gd', 'zip', 'mbstring', 'openssl', 'curl', 'fileinfo', 'intl', 'pdo_'.($db->getDriverName() === 'sqlite' ? 'sqlite' : 'mysql')];
        $ekstensi = collect($wajib)->mapWithKeys(fn ($e) => [$e => extension_loaded($e)])->all();
        $kurang = array_keys(array_filter($ekstensi, fn ($ada) => ! $ada));
        $debug = (bool) config('app.debug') && app()->environment('production');
        $https = str_starts_with((string) config('app.url'), 'https://');

        $status = $kurang ? 'masalah' : ($debug || ! $https ? 'perhatian' : 'ok');

        return [
            'status' => $status,
            'pesan' => $kurang ? 'Ekstensi PHP belum aktif: '.implode(', ', $kurang).'.'
                : ($debug ? 'Mode debug menyala di server produksi; matikan agar galat tidak tampil ke pengguna.'
                : (! $https ? 'Alamat aplikasi belum HTTPS; notifikasi perangkat & pasang aplikasi butuh HTTPS.' : 'Lingkungan server sesuai.')),
            'baris' => [
                'SIMTAMA' => $this->versiAplikasi(),
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Basis data' => ucfirst($db->getDriverName()).($versiDb ? ' '.$versiDb : ''),
                'Batas unggah PHP' => ini_get('upload_max_filesize').' / post '.ini_get('post_max_size'),
                'Memori PHP' => ini_get('memory_limit'),
                'Zona waktu' => config('app.timezone'),
            ],
            'ekstensi' => $ekstensi,
        ];
    }

    protected function versiAplikasi(): string
    {
        $git = base_path('.git');
        try {
            $head = trim((string) @file_get_contents($git.'/HEAD'));
            if (str_starts_with($head, 'ref: ')) {
                $ref = substr($head, 5);
                $hash = trim((string) @file_get_contents($git.'/'.$ref));
                if ($hash === '' && is_file($git.'/packed-refs')) {
                    preg_match('/^([0-9a-f]{40}) '.preg_quote($ref, '/').'$/m', (string) file_get_contents($git.'/packed-refs'), $m);
                    $hash = $m[1] ?? '';
                }

                return $hash ? substr($hash, 0, 7) : '–';
            }

            return $head ? substr($head, 0, 7) : '–';
        } catch (\Throwable) {
            return '–';
        }
    }

    protected function log(): array
    {
        $folder = storage_path('logs');
        $ukuran = collect(glob($folder.'/*.log') ?: [])->sum(fn ($f) => filesize($f));
        $galat = [];
        $berkas = $folder.'/laravel.log';
        if (is_file($berkas)) {
            $h = fopen($berkas, 'r');
            $panjang = filesize($berkas);
            fseek($h, max(0, $panjang - 300_000));
            $isi = (string) stream_get_contents($h);
            fclose($h);
            preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $isi, $m, PREG_SET_ORDER);
            foreach (array_slice(array_reverse($m), 0, 8) as $x) {
                $galat[] = ['waktu' => Carbon::parse($x[1]), 'pesan' => Str::limit(preg_replace('/ \{".*$/', '', $x[3]), 200)];
            }
        }
        $hariIni = collect($galat)->filter(fn ($g) => $g['waktu']->isToday())->count();
        $besar = $ukuran > 200 * 1048576;

        return [
            'status' => $hariIni >= 5 ? 'masalah' : ($hariIni > 0 || $besar ? 'perhatian' : 'ok'),
            'pesan' => $hariIni ? $hariIni.' galat tercatat hari ini.' : ($besar ? 'Berkas log server sudah besar; bisa dikosongkan.' : 'Tidak ada galat hari ini.'),
            'ukuran' => $ukuran, 'galat' => $galat,
            'log_sistem' => LogSistem::query()->count(),
        ];
    }

    public function render(PenyimpananBerkas $s)
    {
        $cek = [
            'cron' => ['judul' => 'Tugas terjadwal', 'ikon' => 'clock'] + $this->cron(),
            'antrean' => ['judul' => 'Antrean email & notifikasi', 'ikon' => 'mail'] + $this->antrean(),
            'penyimpanan' => ['judul' => 'Penyimpanan berkas', 'ikon' => 'cloud'] + $this->penyimpanan($s),
            'cadangan' => ['judul' => 'Cadangan database', 'ikon' => 'database'] + $this->cadangan(),
            'versi' => ['judul' => 'Server & versi', 'ikon' => 'gauge'] + $this->versi(),
            'log' => ['judul' => 'Galat & log', 'ikon' => 'alert'] + $this->log(),
        ];
        $ringkas = collect($cek)->countBy('status');

        return view('livewire.admin.kesehatan', ['cek' => $cek, 'ringkas' => $ringkas]);
    }
}
