<?php

namespace App\Support;

use App\Enums\Izin;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Routing\Route;

/**
 * Tombol Kembali + breadcrumb di kepala halaman (layouts.app).
 * Halaman yang ada di menu sidebar akun ini tidak punya tombol Kembali; halaman turunan kembali ke induknya (INDUK),
 * halaman lain yang tidak di menu (notifikasi, profil, tautan dari halaman lain) kembali ke Beranda.
 */
class Navigasi
{
    /** Route turunan → route induk (string) atau closure (User, Route) → nama route induk atau [nama, parameter]. */
    public static function induk(): array
    {
        return [
            'kelola.ujian.hari' => function (User $u, Route $r) {
                $ujian = $r->parameter('ujian');
                $periode = is_object($ujian) ? $ujian->periode_id : Ujian::query()->whereKey($ujian)->value('periode_id');

                return ['kelola.ujian', $periode ? ['periode' => $periode] : []];
            },
            'master.dosen.jadwal' => 'master.dosen',
            'kelola.kesediaan.dosen' => 'kelola.kesediaan',
            'kelola.transisi.qr' => 'kelola.transisi',
            'panduan.show' => 'panduan.index',
            'akun.kartu' => fn (User $u) => $u->can(Izin::KelolaAkun->value) ? 'akun.index' : 'master.mahasiswa',
            'akun.foto' => function (User $u, Route $r) {
                $target = $r->parameter('user');
                $target = $target instanceof User ? $target : User::find($target);
                if ($target?->is($u)) {
                    return 'profile.edit';
                }
                if ($u->can(Izin::KelolaAkun->value)) {
                    return 'akun.index';
                }

                return $target?->dosen ? 'master.dosen' : 'master.mahasiswa';
            },
            'dosen.profil' => fn (User $u) => match (true) {
                (bool) $u->mahasiswa => 'mahasiswa.dosen',
                $u->dosen !== null || $u->can(Izin::KelolaMaster->value) || $u->hasRole('admin') => 'dosen.direktori',
                default => 'dashboard',
            },
        ];
    }

    /** Label route yang tidak ada di menu. */
    public const LABEL = [
        'dashboard' => 'Beranda',
        'profile.edit' => 'Profil',
        'notifikasi.index' => 'Notifikasi',
        'panduan.index' => 'Pusat panduan',
        'panduan.alur' => 'Peta alur skripsi',
        'dosen.direktori' => 'Direktori dosen',
        'mahasiswa.dosen' => 'Dosen & jadwal',
    ];

    /**
     * @return array{kembali: ?array{url: string, label: string}, jejak: list<array{label: string, url: ?string}>, induk: ?string}
     */
    public static function untuk(User $user, ?Route $route, string $judul = '', ?array $menu = null): array
    {
        $nama = $route?->getName();
        $hasil = ['kembali' => null, 'jejak' => [], 'induk' => null];
        if (! $nama || $nama === 'dashboard') {
            return $hasil;
        }

        $menu = self::petaMenu($user, $menu);
        $judul = trim($judul);

        // Halaman menu: tanpa tombol kembali, jejak = grup › halaman.
        if (isset($menu[$nama])) {
            $hasil['jejak'] = [
                ['label' => $menu[$nama]['grup'], 'url' => null],
                ['label' => $judul !== '' ? $judul : $menu[$nama]['label'], 'url' => null],
            ];

            return $hasil;
        }

        $eksplisit = isset(self::induk()[$nama]);
        $induk = self::induk()[$nama] ?? 'dashboard';
        if ($induk instanceof \Closure) {
            $induk = $induk($user, $route);
        }
        [$induk, $param] = is_array($induk) ? $induk : [$induk, []];
        if (! \Illuminate\Support\Facades\Route::has($induk)) {
            [$induk, $param] = ['dashboard', []];
        }

        $labelInduk = $menu[$induk]['label'] ?? self::LABEL[$induk] ?? 'Kembali';
        $urlInduk = route($induk, $param);
        $hasil['kembali'] = ['url' => $urlInduk, 'label' => $labelInduk];
        // Menu induk ikut disorot di sidebar (hanya induk yang ditetapkan, bukan Beranda cadangan).
        $hasil['induk'] = $eksplisit ? $induk : null;

        $jejak = [];
        if (isset($menu[$induk])) {
            $jejak[] = ['label' => $menu[$induk]['grup'], 'url' => null];
        } elseif ($induk !== 'dashboard') {
            $jejak[] = ['label' => 'Beranda', 'url' => route('dashboard')];
        }
        $jejak[] = ['label' => $labelInduk, 'url' => $urlInduk];
        $jejak[] = ['label' => $judul !== '' ? $judul : (self::LABEL[$nama] ?? 'Halaman ini'), 'url' => null];
        $hasil['jejak'] = $jejak;

        return $hasil;
    }

    /** @return array<string, array{grup: string, label: string}> route menu → grup & label. */
    private static function petaMenu(User $user, ?array $menu = null): array
    {
        $peta = [];
        foreach ($menu ?? Menu::untuk($user) as $g) {
            foreach ($g['item'] as $i) {
                $peta[$i['route']] ??= ['grup' => $g['grup'], 'label' => $i['label']];
            }
        }
        $peta['panduan.index'] = ['grup' => 'Lainnya', 'label' => 'Pusat panduan'];
        $peta['panduan.alur'] = ['grup' => 'Lainnya', 'label' => 'Peta alur skripsi'];

        return $peta;
    }
}
