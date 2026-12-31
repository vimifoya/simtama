<?php

namespace App\Models\Concerns;

use App\Models\Berkas;
use App\Models\LogSistem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Catat buat/ubah/hapus model ke Log sistem (sebelum → sesudah, kolom rahasia disamarkan).
 * Model boleh mengisi `$modulLog` (kunci LogSistem::MODUL) dan `$abaikanLog` (kolom yang tidak dicatat).
 */
trait DicatatLog
{
    public static function bootDicatatLog(): void
    {
        static::created(fn (Model $m) => $m->catatLog('buat', [], $m->nilaiLog($m->getAttributes())));
        static::updated(function (Model $m) {
            $ubah = $m->nilaiLog($m->getChanges());
            if ($ubah === []) {
                return;
            }
            $sebelum = array_intersect_key($m->nilaiLog($m->getOriginal()), $ubah);
            $m->catatLog('ubah', $sebelum, $ubah);
        });
        static::deleted(fn (Model $m) => $m->catatLog('hapus', $m->nilaiLog($m->getAttributes()), []));
    }

    protected function catatLog(string $aksi, array $sebelum, array $sesudah): void
    {
        if (LogSistem::$mati || ! config('simtama.log_model', true)) {
            return;
        }
        $nama = Str::of(class_basename($this))->headline()->lower();
        $label = LogSistem::labelSubjek($this);
        $kolom = array_keys($aksi === 'hapus' ? $sebelum : $sesudah);
        $ringkas = $aksi === 'ubah' ? ': '.collect($kolom)->take(6)->join(', ') : '';
        $kata = ['buat' => 'Membuat', 'ubah' => 'Mengubah', 'hapus' => 'Menghapus'][$aksi];

        if ($aksi === 'buat' && $this instanceof Berkas) {
            [$aksi, $kata] = ['unggah', 'Mengunggah'];
        }

        LogSistem::catat($this->modulLog ?? 'akun', $aksi, "$kata $nama ($label)$ringkas", $this, $sebelum, $sesudah);
    }

    /** @return array<string, mixed> */
    protected function nilaiLog(array $nilai): array
    {
        $abaikan = array_merge(['created_at', 'updated_at', 'remember_token', 'token'], $this->abaikanLog ?? []);
        $hasil = [];
        foreach ($nilai as $k => $v) {
            if (in_array($k, $abaikan, true)) {
                continue;
            }
            if ($v instanceof \DateTimeInterface) {
                $v = $v->format('Y-m-d H:i:s');
            } elseif ($v instanceof \BackedEnum) {
                $v = $v->value;
            } elseif (is_object($v)) {
                $v = method_exists($v, '__toString') ? (string) $v : json_encode($v);
            }
            if (is_string($v) && ($j = json_decode($v, true)) !== null && is_array($j)) {
                $v = $j;
            }
            $hasil[$k] = $v;
        }

        return $hasil;
    }
}
