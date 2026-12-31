<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\LaporanMasalah;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Laporan masalah sistem: semua pemilik akun melapor, hanya admin yang menangani (izin kelola-laporan-masalah).
 * Tanggapan berurutan per laporan, laporan sama bisa digabung, galat 500 tercatat otomatis per jenis galat + halaman.
 */
class LayananLaporanMasalah
{
    public const MAKS_LAMPIRAN = 3;

    /** @return list<string> */
    public static function jenis(): array
    {
        return array_values(array_filter(array_map('trim', (array) pengaturan('masalah.jenis')))) ?: ['Lainnya'];
    }

    public function aktif(): bool
    {
        return (bool) pengaturan('masalah.aktif');
    }

    public function sisaHariIni(User $u): int
    {
        $dipakai = LaporanMasalah::query()->where('user_id', $u->id)->where('otomatis', false)->where('created_at', '>=', today())->count();

        return max(0, (int) pengaturan('masalah.per_hari') - $dipakai);
    }

    /**
     * @param  array{jenis: string, isi: string, langkah?: ?string}  $isi
     * @param  list<UploadedFile>  $tangkapan
     * @param  array<string, mixed>  $data  halaman & perangkat dari browser
     */
    public function kirim(User $u, array $isi, array $tangkapan = [], array $data = []): LaporanMasalah
    {
        if (! $this->aktif()) {
            throw ValidationException::withMessages(['isi' => 'Laporan masalah sedang tidak dibuka.']);
        }
        if ($this->sisaHariIni($u) < 1) {
            throw ValidationException::withMessages(['isi' => 'Batas laporan hari ini sudah tercapai. Coba lagi besok.']);
        }
        $galat = Cache::get('galat.akun.'.$u->id);

        $l = DB::transaction(function () use ($u, $isi, $tangkapan, $data, $galat) {
            $l = LaporanMasalah::query()->create([
                'user_id' => $u->id,
                'peran' => $u->peranAktif()?->value,
                'jenis' => in_array($isi['jenis'], self::jenis(), true) ? $isi['jenis'] : 'Lainnya',
                'isi' => trim($isi['isi']),
                'langkah' => filled($isi['langkah'] ?? null) ? trim($isi['langkah']) : null,
                'data' => array_filter($data + ['waktu' => now()->toDateTimeString(), 'galat_terakhir' => $galat]),
                'terakhir_at' => now(),
            ]);
            $id = [];
            foreach (array_slice($tangkapan, 0, self::MAKS_LAMPIRAN) as $f) {
                $id[] = app(PenyimpananBerkas::class)->simpan($f, 'laporan_masalah', $l, $u->id)->id;
            }
            $id && $l->update(['lampiran' => $id]);

            return $l;
        });
        $l->refresh();

        $u->notify(Pemberitahuan::dari('laporan_diterima', ['nomor' => $l->label()], route('laporan.masalah', ['buka' => $l->id]), 'alert'));
        Notification::send(self::admin(), Pemberitahuan::dari('laporan_baru', [
            'nomor' => $l->label(), 'pelapor' => $u->name.($u->peranAktif() ? ' ('.$u->peranAktif()->label().')' : ''), 'jenis' => $l->jenis,
        ], route('admin.laporan-masalah', ['buka' => $l->id]), 'alert'));

        return $l;
    }

    /** Admin membuka laporan baru: status jadi Dilihat (tanpa pemberitahuan). */
    public function dilihat(LaporanMasalah $l): void
    {
        if ($l->status === 'baru' && ! $l->otomatis) {
            $l->update(['status' => 'dilihat']);
        }
    }

    /** Tanggapan admin (boleh sekaligus mengubah status/prioritas). Pelapor (dan pelapor laporan yang digabung) dikabari. */
    public function tanggapi(LaporanMasalah $l, User $admin, ?string $isi, ?string $status = null, ?string $prioritas = null): void
    {
        $isi = filled($isi) ? trim($isi) : null;
        $status = $status && $status !== $l->status && isset(LaporanMasalah::STATUS[$status]) ? $status : null;
        if (! $isi && ! $status && (! $prioritas || $prioritas === $l->prioritas)) {
            throw ValidationException::withMessages(['tanggapan' => 'Tulis tanggapan atau ubah status.']);
        }
        if ($status === 'menunggu_info' && ! $isi) {
            throw ValidationException::withMessages(['tanggapan' => 'Tulis informasi yang perlu dilengkapi pelapor.']);
        }

        DB::transaction(function () use ($l, $admin, $isi, $status, $prioritas) {
            if ($isi || $status) {
                $l->tanggapan()->create(['user_id' => $admin->id, 'dari_admin' => true, 'isi' => $isi, 'status' => $status]);
            }
            $ubah = ['terakhir_at' => now()];
            if ($prioritas && isset(LaporanMasalah::PRIORITAS[$prioritas])) {
                $ubah['prioritas'] = $prioritas;
            }
            if ($status) {
                $ubah += $this->kolomStatus($status);
                $l->anak()->get()->each->update($this->kolomStatus($status));
            }
            $l->update($ubah);
        });

        if ($isi || $status) {
            $baru = $l->fresh();
            $kode = $baru->status === 'selesai' && $status ? 'laporan_selesai' : 'laporan_ditanggapi';
            foreach ($this->pelaporTerkait($baru) as $p) {
                $p['user']->notify(Pemberitahuan::dari($kode, ['nomor' => $p['laporan']->label(), 'status' => $baru->labelStatus()],
                    route('laporan.masalah', ['buka' => $p['laporan']->id]), $kode === 'laporan_selesai' ? 'check-circle' : 'alert'));
            }
        }
    }

    /** Pelapor menambah informasi (mis. setelah diminta admin). */
    public function balas(LaporanMasalah $l, User $u, string $isi): void
    {
        abort_unless($l->user_id === $u->id, 403);
        $target = $l->statusTampil();
        if ($target->status === 'ditutup') {
            throw ValidationException::withMessages(['balasan' => 'Laporan sudah ditutup. Buat laporan baru bila masalahnya muncul lagi.']);
        }
        $l->tanggapan()->create(['user_id' => $u->id, 'dari_admin' => false, 'isi' => trim($isi)]);
        $ubah = ['terakhir_at' => now()];
        if ($target->status === 'menunggu_info') {
            $ubah += $this->kolomStatus('diproses');
        }
        $target->update($ubah);
        if ($target->isNot($l)) {
            $l->update(['terakhir_at' => now()]);
        }
    }

    /** "Sudah beres?" setelah admin menandai selesai: ya = ditutup, belum = dibuka lagi dengan catatan. */
    public function konfirmasi(LaporanMasalah $l, User $u, bool $beres, ?string $catatan = null): void
    {
        abort_unless($l->user_id === $u->id, 403);
        $target = $l->statusTampil();
        abort_unless($target->status === 'selesai', 422);
        if (! $beres && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Ceritakan apa yang masih bermasalah.']);
        }
        $l->tanggapan()->create(['user_id' => $u->id, 'dari_admin' => false, 'isi' => $beres ? ($catatan ?: 'Sudah beres.') : trim($catatan),
            'status' => $beres ? 'ditutup' : 'diproses']);
        if ($target->is($l)) {
            $l->update($this->kolomStatus($beres ? 'ditutup' : 'diproses') + ['terakhir_at' => now()]);
        } elseif ($beres) {
            $l->update($this->kolomStatus('ditutup')); // laporan gabungan: hanya miliknya yang ditutup
        } else {
            $target->update($this->kolomStatus('diproses') + ['terakhir_at' => now()]);
        }
    }

    /** Gabungkan laporan yang sama ke laporan induk. */
    public function gabung(LaporanMasalah $l, LaporanMasalah $induk, User $admin): void
    {
        $induk = $induk->induk ?? $induk;
        if ($induk->is($l) || $l->anak()->exists()) {
            throw ValidationException::withMessages(['gabung' => 'Laporan ini tidak bisa digabung ke laporan itu.']);
        }
        $l->tanggapan()->create(['user_id' => $admin->id, 'dari_admin' => true, 'isi' => 'Digabung dengan laporan '.$induk->label().' yang membahas masalah yang sama.']);
        $l->update(['induk_id' => $induk->id] + $this->kolomStatus($induk->status));
        if ($l->pelapor) {
            $l->pelapor->notify(Pemberitahuan::dari('laporan_ditanggapi', ['nomor' => $l->label(), 'status' => $induk->labelStatus()], route('laporan.masalah', ['buka' => $l->id]), 'alert'));
        }
    }

    /** Selesai / menunggu info tanpa jawaban pelapor selama pengaturan masalah.tutup_hari → ditutup. */
    public function tutupOtomatis(): int
    {
        $batas = now()->subDays(max(1, (int) pengaturan('masalah.tutup_hari')));
        $n = 0;
        LaporanMasalah::query()->whereIn('status', ['selesai', 'menunggu_info'])->whereNull('induk_id')->where('otomatis', false)
            ->where('terakhir_at', '<', $batas)->get()->each(function (LaporanMasalah $l) use (&$n) {
                $l->tanggapan()->create(['dari_admin' => true, 'isi' => 'Ditutup otomatis karena tidak ada jawaban.', 'status' => 'ditutup']);
                $l->update($this->kolomStatus('ditutup'));
                $l->anak()->whereIn('status', ['selesai', 'menunggu_info'])->get()->each->update($this->kolomStatus('ditutup'));
                $n++;
            });

        return $n;
    }

    /** Jumlah untuk lencana admin: laporan baru + laporan yang dijawab/dibuka lagi pelapor. */
    public static function jumlahPerluAdmin(): int
    {
        return LaporanMasalah::query()->whereNull('induk_id')->where(fn ($q) => $q->where('status', 'baru')
            ->orWhere(fn ($w) => $w->whereNotIn('status', LaporanMasalah::AKHIR)->where('otomatis', false)
                ->whereRaw('(select t.dari_admin from laporan_masalah_tanggapan t where t.laporan_masalah_id = laporan_masalah.id order by t.id desc limit 1) = 0')))
            ->count();
    }

    /** Jumlah laporan milik akun yang menunggu jawaban/konfirmasi pelapor. */
    public static function jumlahPerluPelapor(User $u): int
    {
        return LaporanMasalah::query()->where('user_id', $u->id)->whereNotIn('status', ['ditutup'])
            ->where(fn ($q) => $q->whereIn('status', ['menunggu_info', 'selesai'])->orWhereHas('induk', fn ($i) => $i->whereIn('status', ['selesai'])))
            ->count();
    }

    /**
     * Galat server (500) tanpa laporan: dikelompokkan per jenis galat + halaman, jumlah kejadian & akun terdampak.
     * Dipanggil dari pelapor galat aplikasi; tidak boleh melempar galat lagi.
     */
    public static function catatGalat(\Throwable $e): void
    {
        try {
            if (app()->runningInConsole() && ! app()->runningUnitTests() || ! pengaturan('masalah.aktif')) {
                return;
            }
            $req = request();
            $route = $req->route()?->getName() ?? $req->path();
            $user = $req->user();
            $pesan = Str::limit(get_class($e).': '.$e->getMessage(), 500);
            $tempat = str_replace(base_path().DIRECTORY_SEPARATOR, '', $e->getFile()).':'.$e->getLine();
            if ($user) {
                Cache::put('galat.akun.'.$user->id, ['waktu' => now()->toDateTimeString(), 'pesan' => Str::limit($pesan, 200), 'halaman' => $req->fullUrl()], now()->addDay());
            }
            $sidik = sha1(get_class($e).'|'.$tempat.'|'.$route);
            $l = LaporanMasalah::query()->where('otomatis', true)->where('sidik', $sidik)->whereNotIn('status', ['ditutup', 'tidak_bisa_diulang'])->latest('id')->first();
            if ($l) {
                $akun = array_values(array_unique(array_filter(array_merge((array) $l->akun_terdampak, [$user?->id]))));
                $l->forceFill(['jumlah' => $l->jumlah + 1, 'terakhir_at' => now(), 'akun_terdampak' => array_slice($akun, -100),
                    'status' => $l->status === 'selesai' ? 'baru' : $l->status])->saveQuietly();

                return;
            }
            LaporanMasalah::query()->create([
                'otomatis' => true, 'jenis' => 'Galat server', 'isi' => $pesan, 'sidik' => $sidik, 'status' => 'baru',
                'user_id' => null, 'peran' => $user?->peranAktif()?->value, 'akun_terdampak' => array_filter([$user?->id]),
                'data' => ['halaman' => $req->fullUrl(), 'rute' => $route, 'metode' => $req->method(), 'tempat' => $tempat, 'waktu' => now()->toDateTimeString()],
                'terakhir_at' => now(),
            ]);
        } catch (\Throwable) {
            // diam: pencatatan galat tidak boleh menimbulkan galat baru
        }
    }

    /** Baris log server (laravel.log) di sekitar waktu tertentu. @return list<array{waktu: string, pesan: string}> */
    public static function galatSekitar(\DateTimeInterface $waktu, int $menit = 10): array
    {
        $berkas = storage_path('logs/laravel.log');
        if (! is_file($berkas)) {
            return [];
        }
        $h = fopen($berkas, 'r');
        fseek($h, max(0, filesize($berkas) - 1_000_000));
        $isi = (string) stream_get_contents($h);
        fclose($h);
        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY|WARNING): (.*)$/m', $isi, $m, PREG_SET_ORDER);
        $dari = Carbon::instance($waktu)->subMinutes($menit);
        $sampai = Carbon::instance($waktu)->addMinutes($menit);

        return collect($m)->map(fn ($x) => ['waktu' => Carbon::parse($x[1]), 'pesan' => Str::limit(preg_replace('/ \{".*$/', '', $x[3]), 300)])
            ->filter(fn ($g) => $g['waktu']->between($dari, $sampai))->take(-20)
            ->map(fn ($g) => ['waktu' => $g['waktu']->format('d/m H:i:s'), 'pesan' => $g['pesan']])->values()->all();
    }

    /** @return Collection<int, User> */
    protected static function admin(): Collection
    {
        return User::role(Peran::Admin->value)->where('is_active', true)->get();
    }

    /** @return array<string, mixed> */
    protected function kolomStatus(string $status): array
    {
        return match ($status) {
            'selesai' => ['status' => $status, 'selesai_at' => now(), 'ditutup_at' => null],
            'ditutup' => ['status' => $status, 'ditutup_at' => now()],
            default => ['status' => $status, 'selesai_at' => null, 'ditutup_at' => null],
        };
    }

    /** @return list<array{user: User, laporan: LaporanMasalah}> */
    protected function pelaporTerkait(LaporanMasalah $l): array
    {
        return collect([$l])->merge($l->anak()->with('pelapor')->get())
            ->filter(fn ($x) => $x->pelapor)->map(fn ($x) => ['user' => $x->pelapor, 'laporan' => $x])->values()->all();
    }
}
