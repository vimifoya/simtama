<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Data contoh untuk pengembangan lokal. Semua kata sandi: "password". */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $akun = function (string $username, string $nama, array $peran) {
            $u = User::query()->firstOrCreate(['username' => $username], [
                'name' => $nama,
                'email' => $username.'@simtama.test',
                'password' => 'password',
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]);
            $u->syncRoles(array_map(fn (Peran $p) => $p->value, $peran));

            return $u;
        };

        $akun('staf', 'Staf Prodi Informatika', [Peran::Staf]);
        $kaprodi = $akun('198001012005011001', 'Dr. Kaprodi', [Peran::Dosen, Peran::KoordinatorProdi]);
        $koord = $akun('198502022010012002', 'Koordinator Skripsi', [Peran::Dosen, Peran::KoordinatorSkripsi]);

        $dosen = collect([
            [$kaprodi, 'Kaprodi Informatika', 'Rekayasa Perangkat Lunak'],
            [$koord, 'Koordinator Skripsi', 'Sistem Cerdas'],
        ])->map(fn ($d) => Dosen::query()->firstOrCreate(['nip' => $d[0]->username], [
            'user_id' => $d[0]->id, 'nama' => $d[1], 'gelar_belakang' => 'M.Kom.', 'kbk' => $d[2], 'homebase' => true, 'email' => $d[0]->email,
        ]));

        for ($i = 1; $i <= 6; $i++) {
            $nip = '19900'.str_pad((string) $i, 13, '0', STR_PAD_LEFT);
            $u = $akun($nip, "Dosen Contoh $i", [Peran::Dosen]);
            $dosen->push(Dosen::query()->firstOrCreate(['nip' => $nip], [
                'user_id' => $u->id, 'nama' => "Dosen Contoh $i", 'gelar_belakang' => 'M.T.',
                'kbk' => ['Jaringan & Keamanan', 'Sistem Cerdas', 'Rekayasa Perangkat Lunak'][$i % 3],
                'homebase' => true, 'email' => $u->email,
            ]));
        }

        Dosen::query()->firstOrCreate(['nidn' => '0011223344'], [
            'nama' => 'Dosen Luar Contoh', 'gelar_belakang' => 'Ph.D.', 'homebase' => false, 'instansi' => 'Prodi Sistem Informasi',
        ]);

        for ($i = 1; $i <= 20; $i++) {
            $nim = 'G1A0'.str_pad((string) (21000 + $i), 5, '0', STR_PAD_LEFT);
            $u = $akun($nim, "Mahasiswa Contoh $i", [Peran::Mahasiswa]);
            Mahasiswa::query()->firstOrCreate(['nim' => $nim], [
                'user_id' => $u->id, 'nama' => "Mahasiswa Contoh $i", 'angkatan' => 2021 + ($i % 3),
                'dosen_pa_id' => $dosen[$i % $dosen->count()]->id, 'sks_lulus' => 110 + $i, 'ipk' => 3.0 + ($i % 10) / 10,
                'email' => $u->email,
            ]);
        }

        Pengumuman::query()->firstOrCreate(['slug' => 'selamat-datang-di-simtama'], [
            'judul' => 'Selamat datang di SIMTAMA',
            'isi' => 'SIMTAMA adalah sistem informasi tugas akhir Prodi Informatika. Pendaftaran Seminar Proposal, Seminar Hasil, dan Sidang dibuka setiap awal bulan; pendaftaran Ujian Komprehensif setiap akhir bulan.',
            'kategori' => 'umum', 'status' => 'terbit', 'terbit_pada' => now(), 'disematkan' => true,
        ]);
        Pengumuman::query()->firstOrCreate(['slug' => Str::slug('Contoh pengumuman periode')], [
            'judul' => 'Contoh pengumuman periode', 'isi' => 'Ini contoh pengumuman periode pendaftaran.',
            'kategori' => 'periode', 'status' => 'terbit', 'terbit_pada' => now()->subDay(),
        ]);
    }
}
