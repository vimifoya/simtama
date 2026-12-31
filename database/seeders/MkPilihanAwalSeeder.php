<?php

namespace Database\Seeders;

use App\Models\LogSistem;
use App\Models\MkPilihan;
use Illuminate\Database\Seeder;

/** Data contoh MK pilihan per KBK (Agung 2026-12-17: dummy dulu, staf/Koord. Skripsi menggantinya lewat halaman MK pilihan & KBK). */
class MkPilihanAwalSeeder extends Seeder
{
    public const DATA = [
        ['TIF-3101', 'Pembelajaran Mesin', ['Komputasi Cerdas dan Data Science']],
        ['TIF-3102', 'Data Mining', ['Komputasi Cerdas dan Data Science']],
        ['TIF-3103', 'Sistem Pakar', ['Komputasi Cerdas dan Data Science']],
        ['TIF-3104', 'Pemrosesan Bahasa Alami', ['Komputasi Cerdas dan Data Science']],
        ['TIF-3105', 'Big Data', ['Komputasi Cerdas dan Data Science', 'Rekayasa Perangkat Lunak']],
        ['TIF-3201', 'Keamanan Jaringan', ['Keamanan Siber dan Jaringan']],
        ['TIF-3202', 'Kriptografi', ['Keamanan Siber dan Jaringan']],
        ['TIF-3203', 'Forensik Digital', ['Keamanan Siber dan Jaringan']],
        ['TIF-3204', 'Internet of Things', ['Keamanan Siber dan Jaringan', 'Rekayasa Perangkat Lunak']],
        ['TIF-3301', 'Pengujian Perangkat Lunak', ['Rekayasa Perangkat Lunak']],
        ['TIF-3302', 'Pemrograman Mobile', ['Rekayasa Perangkat Lunak']],
        ['TIF-3303', 'Manajemen Proyek Perangkat Lunak', ['Rekayasa Perangkat Lunak']],
        ['TIF-3401', 'Pengolahan Citra Digital', ['Pengolahan Citra Digital']],
        ['TIF-3402', 'Visi Komputer', ['Pengolahan Citra Digital', 'Komputasi Cerdas dan Data Science']],
        ['TIF-3403', 'Grafika Komputer', ['Pengolahan Citra Digital']],
        ['TIF-3404', 'Pengenalan Pola', ['Pengolahan Citra Digital']],
    ];

    public function run(): void
    {
        if (MkPilihan::query()->exists()) {
            return;
        }
        LogSistem::tanpa(function () {
            foreach (self::DATA as [$kode, $nama, $kbk]) {
                MkPilihan::query()->create(['kode' => $kode, 'nama' => $nama, 'sks' => 3, 'kbk' => $kbk]);
            }
        });
    }
}
