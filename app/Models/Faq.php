<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/** Tanya-jawab untuk Asisten SIMTAMA, dikelola staf. */
class Faq extends Model
{
    protected $table = 'faq';

    protected $guarded = ['id'];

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
