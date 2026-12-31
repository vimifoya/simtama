<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\DicatatLog;
use App\Support\Tur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Artikel Pusat Panduan, dikelola staf. Isi: baris "1. …" / "- …" = daftar langkah, **tebal**,
 * [gambar N] = gambar ke-N, baris kosong = paragraf baru. Angka [[kunci]] pengaturan seperti FAQ.
 */
class Panduan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'informasi';

    protected $table = 'panduan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['peran' => 'array', 'halaman' => 'array', 'gambar' => 'array', 'aktif' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Panduan aktif yang berlaku untuk akun (salah satu perannya; $peran = hanya peran itu).
     *
     * @return Collection<int, self>
     */
    public static function untuk(?User $u, ?string $peran = null): Collection
    {
        $milik = $peran ? [$peran] : ($u ? $u->getRoleNames()->all() : []);

        return self::query()->where('aktif', true)->orderBy('urutan')->orderBy('judul')->get()
            ->filter(fn (self $p) => ! $p->peran || array_intersect($p->peran, $milik))->values();
    }

    public function berlakuUntuk(User $u): bool
    {
        return $this->aktif && (! $this->peran || array_intersect($this->peran, $u->getRoleNames()->all()));
    }

    public function labelPeran(): string
    {
        return $this->peran ? collect($this->peran)->map(fn ($p) => Peran::tryFrom($p)?->label())->filter()->join(', ') : 'Semua peran';
    }

    public function isiTeks(): string
    {
        return Faq::isiAngka((string) $this->isi);
    }

    /** @return Collection<int, Berkas> urut sesuai kolom gambar */
    public function berkasGambar(): Collection
    {
        $id = $this->gambar ?? [];
        if (! $id) {
            return collect();
        }
        $ada = Berkas::query()->whereIn('id', $id)->get()->keyBy('id');

        return collect($id)->map(fn ($i) => $ada[$i] ?? null)->filter()->values();
    }

    /**
     * Isi sebagai HTML aman. $gambar(Berkas, nomor) mengembalikan src gambar (web: tautan, PDF: data URI).
     */
    public function isiHtml(?callable $gambar = null): HtmlString
    {
        $gambar ??= fn (Berkas $b) => route('berkas.show', [$b, 'tampil' => 1]);
        $daftarGambar = $this->berkasGambar();
        $dipakai = [];
        $html = '';
        $daftar = null; // 'ol' | 'ul'
        $tutup = function () use (&$html, &$daftar) {
            if ($daftar) {
                $html .= "</{$daftar}>";
                $daftar = null;
            }
        };
        $sebaris = fn (string $t) => preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($t));
        $img = function (int $n) use ($daftarGambar, $gambar, &$dipakai) {
            $b = $daftarGambar[$n - 1] ?? null;
            if (! $b) {
                return '';
            }
            $dipakai[] = $n;

            return '<figure class="panduan-gambar"><img src="'.e($gambar($b, $n)).'" alt="Gambar '.$n.'"></figure>';
        };

        foreach (preg_split('/\R/', $this->isiTeks()) as $baris) {
            $t = trim($baris);
            if ($t === '') {
                $tutup();

                continue;
            }
            if (preg_match('/^\[gambar\s*(\d+)\]$/i', $t, $m)) {
                $tutup();
                $html .= $img((int) $m[1]);
            } elseif (preg_match('/^(\d+)[.)]\s+(.+)$/', $t, $m) || preg_match('/^[-*•]\s+(.+)$/u', $t, $m2)) {
                $jenis = isset($m[2]) ? 'ol' : 'ul';
                if ($daftar !== $jenis) {
                    $tutup();
                    $html .= "<{$jenis}>";
                    $daftar = $jenis;
                }
                $html .= '<li>'.$sebaris($m[2] ?? $m2[1]).'</li>';
                $m = $m2 = [];
            } elseif (preg_match('/^#{1,3}\s+(.+)$/', $t, $m)) {
                $tutup();
                $html .= '<h3>'.$sebaris($m[1]).'</h3>';
            } else {
                $tutup();
                $html .= '<p>'.$sebaris($t).'</p>';
            }
        }
        $tutup();
        foreach ($daftarGambar as $i => $b) {
            if (! in_array($i + 1, $dipakai, true)) {
                $html .= $img($i + 1);
            }
        }

        return new HtmlString($html);
    }

    /** Langkah sebagai teks polos untuk asisten (daftar bernomor saja bila ada). @return list<string> */
    public function langkah(): array
    {
        $baris = array_filter(array_map('trim', preg_split('/\R/', $this->isiTeks())), fn ($b) => $b !== '' && ! preg_match('/^\[gambar/i', $b));
        $nomor = array_values(array_filter($baris, fn ($b) => preg_match('/^(\d+[.)]|[-*•])\s+/u', $b)));
        $pakai = $nomor ?: array_values($baris);

        return array_map(fn ($b) => str_replace('**', '', preg_replace('/^#{1,3}\s+/', '', $b)), $pakai);
    }

    public function urlHalaman(): ?string
    {
        return $this->rute && Route::has($this->rute) && ! str_contains(Route::getRoutes()->getByName($this->rute)?->uri() ?? '{', '{') ? route($this->rute) : null;
    }

    /** Tautan "Tunjukkan di layar": halaman tujuan + ?tur=. */
    public function urlTunjukkan(): ?string
    {
        if (! $this->tur || ! Tur::ada($this->tur)) {
            return null;
        }
        $url = $this->urlHalaman() ?? (str_starts_with($this->tur, 'hal.') && Route::has($r = substr($this->tur, 4)) ? route($r) : route('dashboard'));

        return $url.'?tur='.urlencode($this->tur);
    }

    public static function slugBaru(string $judul, ?int $kecuali = null): string
    {
        $dasar = Str::slug($judul) ?: 'panduan';
        $slug = $dasar;
        $i = 2;
        while (self::query()->where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }
}
