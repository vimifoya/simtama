<?php

use App\Models\Setting;
use App\Support\Pengaturan;
use Illuminate\Database\Migrations\Migration;

/** Kop surat resmi: telepon & alamat mengikuti kop BA prodi bila belum diisi / masih bawaan lama. */
return new class extends Migration
{
    public function up(): void
    {
        $telp = Setting::query()->where('key', 'prodi.telepon')->first();
        if ($telp && blank($telp->value)) {
            $telp->update(['value' => '(0736) 123456']);
        }
        Setting::query()->where('key', 'prodi.alamat')->get()
            ->filter(fn ($s) => in_array($s->value, [null, '', 'Dekanat Teknik Lantai 1 Jl. WR Supratman Kandang Limun Bengkulu'], true))
            ->each(fn ($s) => $s->update(['value' => 'Dekanat Teknik Lantai 1 Jl WR Supratman Kandang Limun Bengkulu']));
        app(Pengaturan::class)->flush();
    }

    public function down(): void {}
};
