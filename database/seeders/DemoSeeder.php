<?php

namespace Database\Seeders;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\LayananBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananUjian;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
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
            [$koord, 'Koordinator Skripsi', 'Komputasi Cerdas dan Data Science'],
        ])->map(fn ($d) => Dosen::query()->firstOrCreate(['nip' => $d[0]->username], [
            'user_id' => $d[0]->id, 'nama' => $d[1], 'gelar_depan' => 'Dr.', 'gelar_belakang' => 'M.Kom.', 'kbk' => $d[2], 'homebase' => true, 'email' => $d[0]->email,
            'jabatan' => 'lk', 'pendidikan' => 's3',
        ]));

        for ($i = 1; $i <= 6; $i++) {
            $nip = '19900'.str_pad((string) $i, 13, '0', STR_PAD_LEFT);
            $u = $akun($nip, "Dosen Contoh $i", [Peran::Dosen]);
            $dosen->push(Dosen::query()->firstOrCreate(['nip' => $nip], [
                'user_id' => $u->id, 'nama' => "Dosen Contoh $i", 'gelar_belakang' => 'M.T.',
                'kbk' => config('simtama.kbk')[$i % 4],
                'jabatan' => ['aa', 'lektor', 'lektor', 'lk', 'aa', 'gb'][$i - 1], 'pendidikan' => $i === 5 ? 's3' : ($i % 2 ? 's2' : 's3'),
                'homebase' => true, 'email' => $u->email,
            ]));
        }

        Dosen::query()->firstOrCreate(['nidn' => '0011223344'], [
            'nama' => 'Dosen Luar Contoh', 'gelar_belakang' => 'Ph.D.', 'homebase' => false, 'instansi' => 'Prodi Sistem Informasi',
            'jabatan' => 'lektor', 'pendidikan' => 's3', 'kbk' => 'Rekayasa Perangkat Lunak',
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

        $this->contohTugasAkhir($dosen, $koord);
        $this->contohBimbingan($koord);
        $this->contohSempro();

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

    /** Kompre, pengajuan judul, dan skripsi contoh (fase 2). */
    protected function contohTugasAkhir($dosen, User $koord): void
    {
        if (KomprePendaftaran::query()->exists()) {
            return;
        }
        $mhs = Mahasiswa::query()->orderBy('nim')->get();
        $kbk = config('simtama.kbk');
        $lalu = today()->subMonthNoOverflow();
        $periodeLalu = Periode::untuk('kompre', $lalu->year, $lalu->month);
        $periodeKini = Periode::kompreBerikutnya();

        // 1-12: sudah lulus Kompre (bulan lalu)
        foreach ($mhs->take(12) as $i => $m) {
            $m->update(['sks_lulus' => max($m->sks_lulus, 126)]);
            KomprePendaftaran::query()->create([
                'mahasiswa_id' => $m->id, 'periode_id' => $periodeLalu->id, 'kbk' => $kbk[$i % 4], 'tema' => 'Tema contoh '.($i + 1),
                'pernyataan_tanpa_de' => true, 'sks_saat_daftar' => $m->sks_lulus, 'ipk_saat_daftar' => $m->ipk, 'pa_id' => $m->dosen_pa_id, 'pa_at' => now()->subMonth(),
                'status' => StatusKompre::Lulus, 'penguji_id' => $dosen[$i % $dosen->count()]->id, 'jadwal' => now()->subDays(10)->setTime(9, 0),
                'nilai_klaster1' => 70 + $i, 'nilai_klaster2' => 75 + ($i % 5), 'nilai_akhir' => KomprePendaftaran::hitungAkhir(70 + $i, 75 + ($i % 5)),
            ]);
        }
        // 13-16: pendaftar periode berjalan dengan status beragam
        foreach ($mhs->slice(12, 4)->values() as $i => $m) {
            $m->update(['sks_lulus' => max($m->sks_lulus, 122)]);
            KomprePendaftaran::query()->create([
                'mahasiswa_id' => $m->id, 'periode_id' => $periodeKini->id, 'kbk' => $kbk[$i], 'tema' => 'Rencana penelitian '.$m->nama,
                'pernyataan_tanpa_de' => true, 'sks_saat_daftar' => $m->sks_lulus, 'ipk_saat_daftar' => $m->ipk, 'pa_id' => $m->dosen_pa_id,
                'status' => [StatusKompre::Diajukan, StatusKompre::DisetujuiPa, StatusKompre::Peserta, StatusKompre::Perbaikan][$i],
                'pa_at' => $i ? now() : null, 'catatan' => $i === 3 ? 'Transkrip belum memuat nilai semester terakhir.' : null,
            ]);
        }

        // Judul: 1-8 disetujui (dengan PU/PP), 9-10 menunggu keputusan
        $layanan = app(LayananJudul::class);
        $homebase = $dosen->map->fresh()->values();
        foreach ($mhs->take(10) as $i => $m) {
            $p = PengajuanJudul::query()->create([
                'mahasiswa_id' => $m->id, 'judul' => ['Klasifikasi citra daun padi dengan CNN ringan', 'Deteksi serangan DDoS memakai random forest', 'Sistem informasi tugas akhir berbasis Laravel',
                    'Analisis sentimen ulasan aplikasi pemerintah', 'Steganografi audio dengan LSB adaptif', 'Prediksi curah hujan Bengkulu dengan LSTM', 'Segmentasi citra medis U-Net',
                    'Blockchain untuk verifikasi ijazah', 'Rekomendasi topik skripsi berbasis NLP', 'Pengujian usabilitas aplikasi akademik'][$i],
                'ringkasan' => 'Ringkasan contoh: latar belakang, tujuan, dan metode penelitian untuk data demo SIMTAMA.',
                'kbk' => $kbk[$i % 4], 'jalur' => $i % 3 === 0 ? 'publikasi' : 'reguler', 'status' => StatusJudul::Diajukan,
                'usul_pu_id' => $i >= 8 ? $homebase[($i + 1) % $homebase->count()]->id : null,
            ]);
            if ($i < 8) {
                $bisaPu = $homebase->filter(fn ($d) => ! $d->alasanTidakMemenuhi('pu'))->values();
                $pu = $bisaPu[$i % $bisaPu->count()];
                $pp = $homebase->reject(fn ($d) => $d->id === $pu->id)->values()[($i + 3) % ($homebase->count() - 1)];
                $layanan->setujui($p, $pu, $pp, $koord);
            }
        }
    }

    /** Log bimbingan & ACC proposal contoh. */
    protected function contohBimbingan(User $koord): void
    {
        if (BimbinganLog::query()->exists()) {
            return;
        }
        $layanan = app(LayananBimbingan::class);
        $topik = ['Diskusi topik & rumusan masalah', 'Bab 1 latar belakang', 'Revisi rumusan masalah', 'Bab 2 tinjauan pustaka', 'Penelitian terkait',
            'Bab 3 metodologi', 'Rancangan eksperimen', 'Dataset & praproses', 'Revisi Bab 3', 'Finalisasi proposal', 'Persiapan slide Sempro'];

        foreach (Skripsi::query()->with(['pembimbingAktif.dosen.user', 'mahasiswa'])->orderBy('id')->get() as $i => $s) {
            $jumlah = [11, 10, 10, 8, 5, 3, 1, 0][$i] ?? 0;
            for ($k = 0; $k < $jumlah; $k++) {
                $pb = $s->pembimbingAktif[$k % 2];
                $s->log()->create([
                    'fase' => 'proposal', 'dosen_id' => $pb->dosen_id, 'tanggal' => today()->subDays(($jumlah - $k) * 6),
                    'topik' => $topik[$k], 'uraian' => 'Catatan bimbingan contoh.',
                    'status' => $k >= $jumlah - ($i === 3 ? 2 : 0) ? 'menunggu' : 'disetujui',
                    'tanggapan' => $k % 3 === 0 ? 'Lanjutkan, perbaiki sitasi.' : null, 'diputuskan_at' => now(),
                ]);
            }
            if ($i < 3) {
                $p = $layanan->ajukanAcc($s, null, null);
                foreach ($p->persetujuan()->where('peran', '!=', 'koord')->get() as $k => $ps) {
                    if ($i < 2 || $k === 0) {
                        $layanan->putuskanAcc($ps, $ps->dosen->user, true, null);
                    }
                }
                if ($i === 0) {
                    $layanan->putuskanAcc($p->persetujuan()->where('peran', 'koord')->first(), $koord, true, null);
                }
            }
        }
    }

    /** Mahasiswa yang ACC-nya lengkap mendaftar Sempro periode bulan ini, menunggu verifikasi staf. */
    protected function contohSempro(): void
    {
        if (Ujian::query()->exists()) {
            return;
        }
        $layanan = app(LayananUjian::class);
        $periode = Periode::untuk('ujian', today()->year, today()->month) ?? Periode::ujianBerikutnya();
        foreach (Skripsi::query()->with('mahasiswa')->orderBy('id')->get() as $s) {
            if (! $layanan->accProposal($s) || ! $s->mahasiswa->lulusKompre()) {
                continue;
            }
            $s->mahasiswa->update(['sks_lulus' => max(136, (int) $s->mahasiswa->sks_lulus)]);
            $berkas = $layanan->syarat(JenisUjian::Sempro, $s->jalur)
                ->mapWithKeys(fn ($p) => [$p->id => UploadedFile::fake()->create(Str::slug($p->nama).'.'.$p->ekstensi()[0], 40)])->all();
            $layanan->daftar($s->fresh(), JenisUjian::Sempro, $periode, $berkas);
        }
    }
}
