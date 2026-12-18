<?php

namespace Database\Seeders;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Models\ArsipJudul;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\JadwalBimbingan;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Models\TawaranJudul;
use App\Models\Ujian;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\ImporMigrasi;
use App\Services\LayananAkademik;
use App\Services\LayananArtikel;
use App\Services\LayananBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananPerubahan;
use App\Services\LayananUjian;
use App\Services\PenyimpananBerkas;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Data contoh untuk pengembangan lokal. Semua kata sandi: "password". */
class DemoSeeder extends Seeder
{
    /** Nama contoh (fiktif). */
    protected const NAMA_DOSEN = [
        ['Rina Kurniawati', 'M.Kom.'], ['Ahmad Fauzi', 'M.T.'], ['Dewi Anggraini', 'M.Cs.'], ['Bambang Prasetyo', 'M.Kom.'],
        ['Siti Rahmawati', 'Ph.D.'], ['Hendra Gunawan', 'M.T.'], ['Yulia Safitri', 'M.Kom.'], ['Arief Hidayat', 'M.Eng.'],
        ['Nurul Hasanah', 'M.Kom.'], ['Joko Santoso', 'M.T.'], ['Maya Lestari', 'M.Sc.'], ['Rudi Hartono', 'M.Kom.'],
    ];

    protected const NAMA_MAHASISWA = [
        'Andi Saputra', 'Bunga Permatasari', 'Cahya Ramadhan', 'Dinda Ayu Lestari', 'Eko Prasetyo', 'Fitri Handayani', 'Gilang Pratama',
        'Hana Nabila', 'Ilham Maulana', 'Jihan Aulia', 'Kevin Aditya', 'Laras Wulandari', 'Muhammad Rizki', 'Nadia Putri', 'Oki Firmansyah',
        'Putri Amelia', 'Qori Azizah', 'Raka Wijaya', 'Salsabila Zahra', 'Taufik Hidayatullah',
    ];

    protected const NAMA_DEPAN = ['Adit', 'Bella', 'Citra', 'Dimas', 'Elsa', 'Fajar', 'Gita', 'Hafiz', 'Indah', 'Johan', 'Karin', 'Lukman', 'Melati',
        'Nanda', 'Okta', 'Prima', 'Rahmat', 'Sinta', 'Tegar', 'Umi', 'Vina', 'Wahyu', 'Yoga', 'Zaki', 'Anisa', 'Bagas', 'Dafa', 'Erlina', 'Farhan', 'Gina'];

    protected const NAMA_BELAKANG = ['Saputra', 'Lestari', 'Pratama', 'Wulandari', 'Hidayat', 'Ramadhani', 'Kurniawan', 'Anggraini', 'Setiawan', 'Maharani',
        'Nugroho', 'Permata', 'Firmansyah', 'Oktaviani', 'Siregar', 'Harahap', 'Putra', 'Sari'];

    protected const JUDUL_TAMBAHAN = [
        'Sistem Pakar Diagnosa Hama Tanaman Kopi Berbasis Forward Chaining', 'Klasifikasi Kematangan Buah Sawit dengan YOLOv8',
        'Aplikasi Pemesanan Tiket Wisata Pantai Panjang Berbasis Mobile', 'Deteksi Berita Hoaks Berbahasa Indonesia dengan IndoBERT',
        'Optimasi Rute Pengangkutan Sampah Kota Bengkulu dengan Algoritma Genetika', 'Sistem Absensi Wajah Mahasiswa dengan FaceNet',
        'Analisis Keamanan Website Pemerintah Daerah Menggunakan OWASP ZAP', 'Prediksi Harga Cabai di Pasar Bengkulu dengan Prophet',
        'Chatbot Layanan Akademik Prodi dengan Retrieval Augmented Generation', 'Monitoring Kelembapan Lahan Pertanian Berbasis LoRa',
        'Pengenalan Aksara Kaganga dengan Convolutional Neural Network', 'Sistem Informasi Geografis Sebaran Sekolah di Kabupaten Seluma',
        'Kompresi Citra Medis dengan Autoencoder', 'Rekomendasi Menu Gizi Balita dengan Content-Based Filtering',
        'Deteksi Intrusi Jaringan IoT dengan XGBoost', 'Gamifikasi Pembelajaran Bahasa Rejang untuk Anak SD',
        'Analisis Sentimen Kebijakan Kampus pada Media Sosial X', 'Aplikasi Kasir UMKM Offline-First dengan Flutter',
        'Segmentasi Pelanggan Toko Daring dengan K-Means dan RFM', 'Penjadwalan Kuliah Otomatis dengan Algoritma Tabu Search',
        'Deteksi Kantuk Pengemudi Berbasis Citra Mata Real-Time', 'Sistem Antrean Puskesmas Berbasis WhatsApp Gateway',
        'Identifikasi Jenis Ikan Laut Bengkulu dari Citra Ponsel', 'Pengujian Performa Microservices dengan Kubernetes',
    ];

    public function run(): void
    {
        $awal = (int) DB::table('jobs')->max('id');
        // Data contoh dibentuk langsung; pengesahan data akademik oleh PA dibuat di akhir.
        $wajibSah = config('simtama.akademik_wajib_sah');
        config(['simtama.akademik_wajib_sah' => false]);
        $this->isi();
        config(['simtama.akademik_wajib_sah' => $wajibSah]);
        $this->sahkanDataAkademik();

        // Notifikasi email ke alamat contoh (@simtama.test) tidak usah dikirim; notifikasi di aplikasi tetap ada.
        DB::table('jobs')->where('id', '>', $awal)->delete();
    }

    /** Data akademik sah (disahkan Dosen PA) untuk mahasiswa reguler contoh. */
    protected function sahkanDataAkademik(): void
    {
        $layanan = app(LayananAkademik::class);
        foreach (Mahasiswa::query()->whereDoesntHave('dataAkademik')->get() as $m) {
            if (! $layanan->berlaku($m) || $m->sks_lulus < 1) {
                continue;
            }
            $m->dataAkademik()->create([
                'sks_lulus' => $m->sks_lulus, 'ipk' => $m->ipk ?? 3.25, 'ada_de' => false, 'status' => 'sah',
                'peran_pengesah' => 'pa', 'diputuskan_oleh' => $m->dosenPa?->user_id, 'diputuskan_at' => now(),
            ]);
            $m->update(['ada_de' => false]);
        }
    }

    protected function isi(): void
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

        foreach (self::NAMA_DOSEN as $n => [$nama, $gelar]) {
            $i = $n + 1;
            $nip = '19900'.str_pad((string) $i, 13, '0', STR_PAD_LEFT);
            $u = $akun($nip, $nama, [Peran::Dosen]);
            $dosen->push(Dosen::query()->firstOrCreate(['nip' => $nip], [
                'user_id' => $u->id, 'nama' => $nama, 'gelar_belakang' => $gelar,
                'kbk' => pengaturan('kbk.daftar')[$i % 4],
                'jabatan' => ['aa', 'lektor', 'lektor', 'lk', 'aa', 'gb', 'lektor', 'lk', 'aa', 'lektor', 'lk', 'aa'][$n], 'pendidikan' => $i === 5 ? 's3' : ($i % 2 ? 's2' : 's3'),
                'homebase' => true, 'email' => $u->email,
            ]));
        }

        Dosen::query()->firstOrCreate(['nidn' => '0011223344'], [
            'nama' => 'Dosen Luar Contoh', 'gelar_belakang' => 'Ph.D.', 'homebase' => false, 'instansi' => 'Prodi Sistem Informasi',
            'jabatan' => 'lektor', 'pendidikan' => 's3', 'kbk' => 'Rekayasa Perangkat Lunak',
        ]);

        for ($i = 1; $i <= 20; $i++) {
            $nim = 'G1A0'.str_pad((string) (21000 + $i), 5, '0', STR_PAD_LEFT);
            $nama = self::NAMA_MAHASISWA[$i - 1];
            $u = $akun($nim, $nama, [Peran::Mahasiswa]);
            Mahasiswa::query()->firstOrCreate(['nim' => $nim], [
                'user_id' => $u->id, 'nama' => $nama, 'angkatan' => 2021 + ($i % 3),
                'dosen_pa_id' => $dosen[$i % $dosen->count()]->id, 'sks_lulus' => 110 + $i, 'ipk' => 3.0 + ($i % 10) / 10,
                'email' => $u->email,
            ]);
        }

        $this->contohTugasAkhir($dosen, $koord);
        $this->contohBimbingan($koord);
        $this->contohSempro();
        $this->contohReguler($koord, $kaprodi);
        $this->contohPerubahan();
        $this->contohTransisi();
        $this->contohTambahan($akun, $dosen, $koord);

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
        $kbk = pengaturan('kbk.daftar');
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

    /**
     * Jalur reguler (fase 4), dijalankan dengan waktu mundur:
     * mahasiswa ke-5 sampai administrasi akhir (siap diperiksa staf),
     * mahasiswa ke-6 sudah Semhas dan rekomendasi sidangnya menunggu Koordinator Prodi.
     */
    protected function contohReguler(User $koord, User $kaprodi): void
    {
        $skripsi = Skripsi::query()->with(['mahasiswa', 'pembimbingAktif.dosen.user'])->where('jalur', 'reguler')->orderBy('id')->get()->slice(2, 2)->values();
        if ($skripsi->count() < 2 || Ujian::query()->where('jenis', '!=', 'sempro')->exists()) {
            return;
        }
        $ujian = app(LayananUjian::class);
        $bimbingan = app(LayananBimbingan::class);
        $staf = User::role(Peran::Staf->value)->first();
        $mulai = today()->startOfMonth();

        $waktu = fn (\DateTimeInterface $t) => Carbon::setTestNow($t);
        $rekomendasi = function (Skripsi $s, string $fase, int $jarak) use ($bimbingan) {
            for ($k = 0; $k < 10; $k++) {
                $s->log()->create(['fase' => $fase, 'dosen_id' => $s->pembimbingAktif[$k % 2]->dosen_id, 'tanggal' => today()->subDays((10 - $k) * $jarak),
                    'topik' => 'Bimbingan '.($k + 1), 'status' => 'disetujui', 'diputuskan_at' => now()]);
            }
            $p = $bimbingan->ajukanAcc($s->fresh(), null, null);
            foreach ($p->persetujuan()->whereIn('peran', ['pu', 'pp'])->with('dosen.user')->get() as $ps) {
                $bimbingan->putuskanAcc($ps, $ps->dosen->user, true, null);
            }

            return $p->fresh();
        };
        $jalani = function (Skripsi $s, JenisUjian $j, \DateTimeInterface $bulan, int $skor, array $data = []) use ($ujian, $staf, $koord, $waktu) {
            $waktu(Carbon::parse($bulan)->addDay());
            $p = Periode::untuk('ujian', $bulan->format('Y'), (int) $bulan->format('n'));
            $waktu($p->buka->setTime(9, 0));
            $berkas = $ujian->syarat($j, $s->jalur, $s->fresh())
                ->mapWithKeys(fn ($syarat) => [$syarat->id => UploadedFile::fake()->create(Str::slug($syarat->nama).'.'.$syarat->ekstensi()[0], 40)])->all();
            $u = $ujian->daftar($s->fresh(), $j, $p, $berkas, $data);
            foreach ($u->berkas as $b) {
                $ujian->periksaBerkas($b, 'valid', null, $staf);
            }
            $ujian->selesaiVerifikasi($u->fresh(), $staf);
            $pembimbing = $s->pembimbingAktif->pluck('dosen_id');
            $calon = Dosen::query()->where('homebase', true)->whereNotIn('id', $pembimbing)->orderBy('id')->get();
            $ketua = $calon->first(fn ($d) => ! $d->alasanTidakMemenuhi('pu'));
            $anggota = $calon->first(fn ($d) => $d->id !== $ketua->id && ! $d->alasanTidakMemenuhi('pp'));
            $ujian->tetapkanPenguji($u->fresh(), $ketua, $anggota, $koord);
            $waktu($p->tutup->addDays(3)->setTime(8, 0));
            $hari = now()->addDays(5)->next('Wednesday')->setTime(9, 0);
            $ujian->jadwalkan($u->fresh(), $hari, pengaturan('ujian.ruang')[0], null, true);
            $waktu($hari->copy()->setTime(9, 30));
            $u = $u->fresh('dosen');
            $ujian->catatKehadiran($u, $u->dosen->mapWithKeys(fn ($d) => [$d->id => 'luring'])->all());
            $kode = array_column($ujian->rubrik($j), 'kode');
            foreach ($u->fresh()->dosen as $i => $d) {
                $ujian->nilai($d, array_fill_keys($kode, $skor - $i), null);
            }
            $ujian->kunci($u->fresh(), HasilUjian::Minor, 'Perbaiki sesuai catatan penguji.');
            $waktu(now()->addDays(14));
            $ujian->unggahRevisi($u->fresh(), UploadedFile::fake()->create('revisi.pdf', 60, 'application/pdf'), null);
            foreach ($u->fresh()->dosen->filter->periksaRevisi() as $d) {
                $ujian->putuskanRevisi($d, true, null);
            }
        };

        try {
            foreach ($skripsi as $n => $s) {
                $s->mahasiswa->update(['sks_lulus' => 144]);
                $waktu($mulai->copy()->subMonths(9));
                if (! $ujian->accProposal($s)) {
                    $s->log()->where('fase', 'proposal')->delete();
                    $p = $rekomendasi($s, 'proposal', 6);
                    $bimbingan->putuskanAcc($p->persetujuan()->where('peran', 'koord')->first(), $koord, true, null);
                }
                $jalani($s, JenisUjian::Sempro, $mulai->copy()->subMonths(8), 82);
                $waktu($mulai->copy()->subMonths(3)->addDays(2));
                $rekomendasi($s->fresh(), 'hasil', 6);
                $jalani($s, JenisUjian::Semhas, $mulai->copy()->subMonths(2), 84);
                $waktu($mulai->copy()->subMonth()->addDays(2));
                $p = $rekomendasi($s->fresh(), 'pra_sidang', 1);
                if ($n === 1) {
                    continue; // menunggu Koordinator Prodi
                }
                $bimbingan->putuskanAcc($p->persetujuan()->where('peran', 'kaprodi')->first(), $kaprodi, true, null);
                $jalani($s, JenisUjian::Sidang, $mulai->copy()->subMonth(), 88, ['skor_toefl' => 467, 'persen_turnitin' => 14]);
            }

            // Jalur publikasi: mahasiswa ke-4 sudah LoA (siap daftar sidang), mahasiswa ke-7 artikelnya dalam review.
            $artikel = app(LayananArtikel::class);
            $pub = Skripsi::query()->with(['mahasiswa', 'pembimbingAktif.dosen.user'])->where('jalur', 'publikasi')->orderBy('id')->get()->slice(1, 2)->values();
            foreach ($pub as $n => $s) {
                $s->mahasiswa->update(['sks_lulus' => 140]);
                $waktu($mulai->copy()->subMonths(7));
                $s->log()->where('fase', 'proposal')->delete();
                $p = $rekomendasi($s, 'proposal', 6);
                $bimbingan->putuskanAcc($p->persetujuan()->where('peran', 'koord')->first(), $koord, true, null);
                $jalani($s, JenisUjian::Sempro, $mulai->copy()->subMonths($n ? 3 : 5), 84);
                $waktu(now()->addDays(25));
                $rekomendasi($s->fresh(), 'artikel', 2);
                $a = $artikel->submit($s->fresh(), [
                    'judul' => $s->judul, 'venue' => $n ? 'Jurnal Teknologi Informasi dan Ilmu Komputer' : 'Jurnal Rekursif', 'jenis' => 'jurnal',
                    'peringkat' => $n ? 'sinta3' : 'sinta2', 'url' => null, 'tgl_submit' => today()->toDateString(),
                ], UploadedFile::fake()->create('artikel.pdf', 80, 'application/pdf'));
                $waktu(now()->addDays(20));
                $artikel->perbarui($a, 'review', today()->toDateString(), 'Artikel masuk tahap review.', null);
                if ($n) {
                    continue;
                }
                $waktu(now()->addDays(25));
                $artikel->perbarui($a->fresh(), 'revisi', today()->toDateString(), 'Reviewer meminta perbaikan metodologi dan abstrak.', null);
                $waktu(now()->addDays(20));
                $artikel->perbarui($a->fresh(), 'diterima', today()->toDateString(), null, UploadedFile::fake()->create('loa.pdf', 30, 'application/pdf'));
                $waktu(now()->addDays(3));
                $p = $rekomendasi($s->fresh(), 'artikel', 1);
                $bimbingan->putuskanAcc($p->persetujuan()->where('peran', 'kaprodi')->first(), $kaprodi, true, null);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Perubahan judul menunggu Koordinator Skripsi, dan pindah jalur menunggu PU/PP. */
    protected function contohPerubahan(): void
    {
        if (PermohonanAcc::query()->whereIn('jenis', PermohonanAcc::PERUBAHAN)->exists()) {
            return;
        }
        $layanan = app(LayananPerubahan::class);
        $bimbingan = app(LayananBimbingan::class);
        $calon = Skripsi::query()->aktif()->where('jalur', 'reguler')->where('tahap', 'proposal')->with('mahasiswa')->orderByDesc('id')->get()
            ->filter(fn (Skripsi $s) => ! $layanan->hambatan($s, 'ganti_judul'))->values();

        if ($s = $calon->get(0)) {
            $p = $layanan->ajukanJudul($s, [
                'judul' => 'Deteksi Dini Penyakit Daun Kopi Robusta Bengkulu Menggunakan Citra Ponsel dan CNN Ringan',
                'ringkasan' => 'Penelitian beralih ke data citra daun kopi dari kebun mitra di Kepahiang karena data rekam medis pada judul lama tidak bisa diakses.',
                'alasan' => 'Izin akses data rekam medis pada judul lama ditolak instansi.',
            ]);
            foreach ($p->persetujuan()->whereIn('peran', ['pu', 'pp'])->with('dosen.user')->get() as $ps) {
                $bimbingan->putuskanAcc($ps, $ps->dosen->user, true, null);
            }
        }
        $pindah = Skripsi::query()->aktif()->with('mahasiswa')->orderByDesc('id')->get()->first(fn (Skripsi $s) => ! $layanan->hambatan($s, 'pindah_jalur'));
        if ($pindah) {
            $tujuan = $pindah->jalur === Jalur::Reguler ? Jalur::Publikasi : Jalur::Reguler;
            $b = $tujuan === Jalur::Publikasi
                ? app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create('pernyataan-komitmen-publikasi.pdf', 25, 'application/pdf'), 'perubahan/'.$pindah->mahasiswa->nim, $pindah)->id
                : null;
            $layanan->ajukanJalur($pindah, $tujuan, $tujuan === Jalur::Reguler
                ? 'Jurnal tujuan meminta revisi besar; publikasi diperkirakan melewati batas 6 bulan setelah Sempro.'
                : 'Topik cocok untuk jurnal Sinta 2 dan PU sedang menyiapkan riset bersama.', $b);
        }
    }

    /** Data migrasi: dua skripsi yang sudah berjalan sebelum SIMTAMA (mahasiswa transisi, belum lulus Kompre). */
    protected function contohTransisi(): void
    {
        if (Skripsi::query()->where('data_migrasi', true)->exists()) {
            return;
        }
        $nip = Dosen::query()->where('homebase', true)->whereNotNull('nip')->orderBy('id')->get()
            ->filter(fn (Dosen $d) => ! $d->alasanTidakMemenuhi('pu'))->pluck('nip')->values();
        $kbk = pengaturan('kbk.daftar');
        foreach (['G1A021018', 'G1A021019'] as $nim) {
            Mahasiswa::query()->where('nim', $nim)->update(['sks_lulus' => 142]);
            KomprePendaftaran::query()->whereHas('mahasiswa', fn ($q) => $q->where('nim', $nim))->delete();
            PengajuanJudul::query()->whereHas('mahasiswa', fn ($q) => $q->where('nim', $nim))->delete();
        }
        $hasil = app(ImporMigrasi::class)->impor([
            ['nim' => 'G1A021018', 'judul' => 'Sistem Informasi Monitoring Kualitas Air Danau Dendam Tak Sudah Berbasis IoT', 'kbk' => $kbk[0], 'jalur' => 'reguler',
                'nip_pu' => $nip[0], 'nip_pp' => $nip[1], 'tahap' => 'sidang', 'tgl_mulai' => today()->subMonths(16)->toDateString(),
                'tgl_sempro' => today()->subMonths(12)->toDateString(), 'nilai_sempro' => '80', 'tgl_semhas' => today()->subMonths(2)->toDateString(), 'nilai_semhas' => '83', 'log_disetujui' => '10'],
            ['nim' => 'G1A021019', 'judul' => 'Analisis Sentimen Ulasan Wisata Bengkulu Menggunakan IndoBERT', 'kbk' => $kbk[1], 'jalur' => 'reguler',
                'nip_pu' => $nip[1], 'nip_pp' => $nip[2], 'tahap' => 'penelitian', 'tgl_mulai' => today()->subMonths(9)->toDateString(),
                'tgl_sempro' => today()->subMonths(5)->toDateString(), 'nilai_sempro' => '78', 'log_disetujui' => '4'],
        ], User::role(Peran::Staf->value)->first());
        foreach ($hasil['galat'] as $g) {
            $this->command?->warn('Contoh transisi: '.$g);
        }
    }

    /**
     * Data tambahan supaya tampilan terasa ramai: 60 mahasiswa angkatan 2022–2024 dengan tahap beragam
     * (belum apa-apa, daftar Kompre, judul menunggu, bimbingan proposal), tawaran judul dosen, jadwal bimbingan,
     * arsip judul lama, dan pengumuman.
     */
    protected function contohTambahan(\Closure $akun, $dosen, User $koord): void
    {
        if (Mahasiswa::query()->where('nim', 'like', 'G1A022%')->exists()) {
            return;
        }
        $kbk = pengaturan('kbk.daftar');
        $homebase = Dosen::query()->where('homebase', true)->orderBy('id')->get();
        $beban = app(BebanBimbingan::class);

        // Mahasiswa: 25 angkatan 2022, 20 angkatan 2023, 15 angkatan 2024.
        $baru = collect();
        $n = 0;
        foreach ([2022 => 25, 2023 => 20, 2024 => 15] as $angkatan => $jumlah) {
            for ($k = 1; $k <= $jumlah; $k++, $n++) {
                $nim = sprintf('G1A0%02d%03d', $angkatan % 100, $k);
                $nama = self::NAMA_DEPAN[$n % count(self::NAMA_DEPAN)].' '.self::NAMA_BELAKANG[($n * 7) % count(self::NAMA_BELAKANG)];
                $u = $akun($nim, $nama, [Peran::Mahasiswa]);
                $sks = ['2022' => 118, '2023' => 96, '2024' => 60][(string) $angkatan] + ($n * 3) % 20;
                $baru->push(Mahasiswa::query()->create([
                    'user_id' => $u->id, 'nim' => $nim, 'nama' => $nama, 'angkatan' => $angkatan,
                    'dosen_pa_id' => $homebase[$n % $homebase->count()]->id, 'sks_lulus' => $sks, 'ipk' => round(2.85 + (($n * 13) % 115) / 100, 2),
                    'email' => $u->email,
                ]));
            }
        }

        // Angkatan 2022: 1–15 lulus Kompre bulan lalu, 16–21 mendaftar Kompre periode ini.
        $lalu = today()->subMonthNoOverflow();
        $periodeLalu = Periode::untuk('kompre', $lalu->year, $lalu->month);
        $periodeKini = Periode::kompreBerikutnya();
        $a22 = $baru->where('angkatan', 2022)->values();
        foreach ($a22->take(21) as $i => $m) {
            $lulus = $i < 15;
            $m->update(['sks_lulus' => max($m->sks_lulus, $lulus ? 128 : 122)]);
            $nilai = [68 + ($i * 3) % 25, 70 + ($i * 5) % 22];
            KomprePendaftaran::query()->create([
                'mahasiswa_id' => $m->id, 'periode_id' => ($lulus ? $periodeLalu : $periodeKini)->id, 'kbk' => $kbk[$i % 4], 'tema' => 'Rencana penelitian '.($i + 1),
                'pernyataan_tanpa_de' => true, 'sks_saat_daftar' => $m->sks_lulus, 'ipk_saat_daftar' => $m->ipk, 'pa_id' => $m->dosen_pa_id,
                'pa_at' => $lulus || $i % 3 ? now()->subDays($lulus ? 30 : 1) : null,
                'status' => $lulus ? StatusKompre::Lulus : [StatusKompre::Diajukan, StatusKompre::DisetujuiPa, StatusKompre::Peserta][$i % 3],
                'penguji_id' => $lulus ? $homebase[$i % $homebase->count()]->id : null,
                'jadwal' => $lulus ? now()->subDays(12)->setTime(9 + $i % 4, 0) : null,
                'nilai_klaster1' => $lulus ? $nilai[0] : null, 'nilai_klaster2' => $lulus ? $nilai[1] : null,
                'nilai_akhir' => $lulus ? KomprePendaftaran::hitungAkhir($nilai[0], $nilai[1]) : null,
            ]);
        }
        // Angkatan 2023: 5 pendaftar Kompre awal (menunggu Dosen PA).
        foreach ($baru->where('angkatan', 2023)->take(5)->values() as $i => $m) {
            $m->update(['sks_lulus' => max($m->sks_lulus, 120)]);
            KomprePendaftaran::query()->create([
                'mahasiswa_id' => $m->id, 'periode_id' => $periodeKini->id, 'kbk' => $kbk[($i + 1) % 4], 'tema' => 'Gagasan awal penelitian',
                'pernyataan_tanpa_de' => true, 'sks_saat_daftar' => $m->sks_lulus, 'ipk_saat_daftar' => $m->ipk, 'pa_id' => $m->dosen_pa_id,
                'status' => StatusKompre::Diajukan,
            ]);
        }

        // Judul: 1–11 disetujui + bimbingan proposal beragam, 12–15 menunggu Koordinator Skripsi.
        $layanan = app(LayananJudul::class);
        $topik = ['Diskusi topik', 'Rumusan masalah', 'Bab 1', 'Tinjauan pustaka', 'Penelitian terkait', 'Metodologi', 'Dataset', 'Rancangan sistem', 'Revisi Bab 3'];
        foreach ($a22->take(15) as $i => $m) {
            $p = PengajuanJudul::query()->create([
                'mahasiswa_id' => $m->id, 'judul' => self::JUDUL_TAMBAHAN[$i],
                'ringkasan' => 'Latar belakang, tujuan, dan metode penelitian (data contoh).',
                'kbk' => $kbk[$i % 4], 'jalur' => $i % 4 === 0 ? 'publikasi' : 'reguler', 'status' => StatusJudul::Diajukan,
                'usul_pu_id' => $homebase[($i + 2) % $homebase->count()]->id,
            ]);
            if ($i >= 11) {
                continue;
            }
            $bisaPu = $homebase->filter(fn ($d) => ! $beban->alasanTidakBisa($d->fresh(), 'pu'))->values();
            $pu = $bisaPu[($i * 5) % $bisaPu->count()];
            $bisaPp = $homebase->filter(fn ($d) => $d->id !== $pu->id && ! $beban->alasanTidakBisa($d->fresh(), 'pp'))->values();
            $pp = $bisaPp[($i * 3 + 1) % $bisaPp->count()];
            $s = $layanan->setujui($p, $pu, $pp, $koord);
            $s->update(['tgl_mulai' => today()->subWeeks(10 - $i % 6)]);
            $jumlah = [9, 7, 6, 5, 4, 4, 3, 2, 2, 1, 0][$i];
            for ($k = 0; $k < $jumlah; $k++) {
                $s->log()->create([
                    'fase' => 'proposal', 'dosen_id' => $k % 2 ? $pp->id : $pu->id, 'tanggal' => today()->subDays(($jumlah - $k) * 5 + 1),
                    'topik' => $topik[$k], 'uraian' => 'Catatan bimbingan contoh.',
                    'status' => $k === $jumlah - 1 && $i % 2 ? 'menunggu' : 'disetujui',
                    'tanggapan' => $k % 3 === 1 ? 'Perjelas batasan masalah.' : null, 'diputuskan_at' => now(),
                ]);
            }
        }

        // Judul tawaran dosen (tayang dan satu menunggu ACC).
        $tawaran = [
            ['Deteksi Penyakit Tanaman Padi dengan Vision Transformer', 'Penelitian memakai dataset citra lapangan dari Balai Pertanian Bengkulu.', 'Lulus MK Pengolahan Citra'],
            ['Dasbor Mutu Pembelajaran Prodi Berbasis Data EDOM', 'Membangun dasbor analitik dari data evaluasi dosen oleh mahasiswa.', null],
            ['Keamanan Aplikasi Android Layanan Publik', 'Uji penetrasi statis dan dinamis aplikasi layanan publik daerah.', 'Paham dasar jaringan'],
            ['Peringkas Otomatis Dokumen Peraturan Kampus', 'Peringkasan ekstraktif dan abstraktif dokumen berbahasa Indonesia.', null],
            ['Simulasi Evakuasi Tsunami Kota Bengkulu Berbasis Agen', 'Model berbasis agen untuk rute evakuasi di kawasan pesisir.', null],
            ['Platform Magang Mahasiswa Terintegrasi Mitra Industri', 'Sistem informasi pencocokan mahasiswa dengan mitra magang.', null],
        ];
        foreach ($tawaran as $i => [$judul, $deskripsi, $syarat]) {
            TawaranJudul::query()->create([
                'dosen_id' => $homebase[($i * 2 + 1) % $homebase->count()]->id, 'judul' => $judul, 'deskripsi' => $deskripsi, 'syarat' => $syarat,
                'kbk' => $kbk[$i % 4], 'jalur' => $i === 2 ? 'publikasi' : 'reguler', 'kuota' => 1 + $i % 2, 'terbuka' => true,
                'status' => $i === 5 ? 'menunggu' : 'tayang', 'diajukan_at' => now()->subDays(10 - $i), 'diacc_at' => $i === 5 ? null : now()->subDays(8 - $i),
            ]);
        }

        // Jadwal bimbingan rutin tiap dosen homebase.
        foreach ($homebase as $i => $d) {
            foreach ([[1 + $i % 5, '09:00', '11:00'], [1 + ($i + 2) % 5, '13:30', '15:00']] as [$hari, $dari, $sampai]) {
                JadwalBimbingan::query()->create(['dosen_id' => $d->id, 'hari' => $hari, 'mulai' => $dari, 'selesai' => $sampai, 'tempat' => 'Ruang Dosen Informatika Gedung V']);
            }
        }

        // Arsip judul skripsi lama (untuk cek kemiripan & ide judul).
        $arsip = ['Sistem Informasi Perpustakaan Berbasis Web', 'Aplikasi Pengenalan Rambu Lalu Lintas Berbasis Android', 'Klasifikasi Tingkat Kemiskinan dengan Naive Bayes',
            'Sistem Pendukung Keputusan Penerima Beasiswa Metode SAW', 'Deteksi Plagiarisme Dokumen dengan Algoritma Winnowing', 'Aplikasi Monitoring Suhu Ruang Server Berbasis Arduino',
            'Pengenalan Wajah Menggunakan Eigenface', 'Sistem Informasi Akademik SMA Negeri Berbasis Web', 'Prediksi Kelulusan Mahasiswa dengan C4.5',
            'Kriptografi Pesan Singkat dengan Algoritma RSA', 'Game Edukasi Pengenalan Budaya Bengkulu', 'Analisis Sentimen Ulasan Hotel dengan SVM',
            'Sistem Pakar Diagnosa Penyakit Sapi Metode Certainty Factor', 'Peramalan Penjualan dengan Metode Single Exponential Smoothing', 'Aplikasi E-Voting Pemilihan Ketua BEM',
            'Steganografi Citra Digital dengan Metode LSB', 'Sistem Informasi Geografis Lokasi Wisata Bengkulu', 'Klasterisasi Data Gempa Sumatera dengan DBSCAN'];
        foreach ($arsip as $i => $judul) {
            ArsipJudul::query()->create(['judul' => $judul, 'nama' => self::NAMA_DEPAN[($i + 5) % 30].' '.self::NAMA_BELAKANG[$i % 18], 'tahun' => 2014 + $i % 10]);
        }

        // Pengumuman tambahan.
        foreach ([
            ['Jadwal Seminar Proposal bulan ini telah terbit', 'Silakan cek menu Jadwal untuk melihat ruang dan waktu seminar. Mahasiswa wajib hadir 15 menit sebelum mulai.', 'jadwal', 2],
            ['Templat naskah skripsi terbaru', 'Templat naskah skripsi versi terbaru dapat diunduh di bagian Unduhan. Templat lama tidak berlaku lagi.', 'umum', 5],
            ['Libur akhir tahun', 'Layanan administrasi prodi libur pada tanggal merah akhir tahun. Pengajuan yang masuk akan diproses pada hari kerja berikutnya.', 'umum', 7],
            ['Workshop penulisan artikel ilmiah', 'Prodi mengadakan workshop penulisan artikel untuk mahasiswa jalur publikasi. Pendaftaran lewat Koordinator Skripsi.', 'umum', 9],
        ] as [$judul, $isi, $kategori, $hari]) {
            Pengumuman::query()->firstOrCreate(['slug' => Str::slug($judul)], [
                'judul' => $judul, 'isi' => $isi, 'kategori' => $kategori, 'status' => 'terbit', 'terbit_pada' => now()->subDays($hari),
            ]);
        }
    }
}
