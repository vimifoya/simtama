<?php

namespace App\Support;

use App\Models\LogSistem;
use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan aplikasi yang bisa diubah admin, disimpan di tabel `settings`.
 * Nilai default di DEFAULTS dipakai bila belum pernah disimpan.
 */
class Pengaturan
{
    public const CACHE_KEY = 'simtama.settings';

    public const DEFAULTS = [
        'prodi.nama' => 'Informatika',
        'prodi.fakultas' => 'Fakultas Teknik',
        'prodi.universitas' => 'Universitas Bengkulu',
        'prodi.email' => null,
        'prodi.telepon' => '(0736) 123456',
        'prodi.logo_kop' => null, // ekstensi logo kop unggahan admin (storage/app/kop/logo.*); kosong = public/img/logo-unib-hd.png
        'prodi.instagram' => 'informatikaunib_official',
        'prodi.website' => null,
        'prodi.kementerian' => 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi',
        'aplikasi.kredit' => null, // jawaban asisten "siapa pembuat SIMTAMA"; kosong = kalimat bawaan
        'prodi.alamat' => 'Dekanat Teknik Lantai 1 Jl WR Supratman Kandang Limun Bengkulu',

        // Kalender kerja (ISO: 1 = Senin ... 7 = Minggu).
        'kalender.staf.hari_kerja' => [1, 2, 3, 4],
        'kalender.dosen.hari_kerja' => [1, 2, 3, 4, 5],

        // Alur skripsi (Pengaturan → Alur skripsi): hanya yang berbeda dari bawaan. Lihat App\Support\SyaratAlur & RantaiPersetujuan.
        'alur.syarat' => [], // [umum|publikasi|transisi][tahap][syarat] => nilai
        'alur.persetujuan' => [], // [jenis permohonan] => [pu, pp, koord, kaprodi]

        // Jadwal pendaftaran diisi admin/staf di kalender pendaftaran (tabel periode). Angka di bawah = pola "Isi otomatis"
        // (hari kerja staf). `periode.otomatis` menyala = bulan yang kosong dibentuk sendiri dari pola itu.
        'periode.otomatis' => false,
        'periode.pola' => null,
        'periode.ujian.hari_awal_bulan' => 5,
        'periode.kompre.hari_akhir_bulan' => 5,

        // Batas revisi hasil seminar/sidang (Panduan 2026, Lamp. 25–27: Minor ≤ 1 bulan, Major ≤ 2 bulan).
        'revisi.satuan' => 'kalender', // kalender | kerja_dosen
        'revisi.minor_hari' => 30,
        'revisi.major_hari' => 60,

        // Syarat Kompre & pengajuan judul (Panduan Skripsi 2026).
        'kompre.sks_min' => 120,
        'kompre.ipk_min' => 2.75,
        'kompre.nilai_lulus' => 70,
        // Data akademik: PA diberi n hari kerja dosen sebelum Koord. Skripsi/Koord. Prodi/staf/admin boleh mengesahkan.
        'akademik.batas_pa_hari' => 3,
        // Pengingat tenggat (batas revisi, batas Semhas/Sidang): hari sebelum batas. Kosong = mati.
        'pengingat.hari' => [14, 3],
        // Cek kemiripan judul (persen): tampil mulai `ambang`, ditandai merah mulai `merah`.
        'kemiripan.ambang' => 40,
        'kemiripan.merah' => 70,
        // Mahasiswa transisi: skripsi yang dimulai sebelum tanggal ini (Y-m-d) cukup lulus Kompre sebelum daftar Sidang.
        'kompre.transisi_sebelum' => null,

        // Pesan pembuka WA & subjek email ke dosen. Isian: {dosen} {nama} {npm} {judul} {peran}; bagian [ ] hilang bila isiannya kosong.
        'kontak.templat_wa' => "Assalamu'alaikum / Selamat pagi, {dosen}. Saya {nama} (NPM {npm})[, mahasiswa bimbingan dengan judul \"{judul}\"]. ",
        'kontak.templat_email' => '[Bimbingan] {npm} - {nama}',

        // Kuota bimbingan per dosen: mode jumlah (angka) | persen (dari mahasiswa aktif, dibulatkan ke bawah).
        'kuota.mode' => 'jumlah',
        'kuota.pu' => 30,
        'kuota.pp' => 30,
        'kuota.berlaku' => 'homebase', // homebase | semua
        'kuota.pengecualian' => [], // dosen_id => ['pu' => n|null, 'pp' => n|null]

        // Bimbingan: jumlah log disetujui minimal per fase (pengganti 10 ttd kartu bimbingan).
        'bimbingan.min_log' => 10,

        // Seminar/sidang.
        'sempro.sks_min' => 132,
        'ujian.min_audiens' => 15,
        'ujian.qr_audiens' => false, // izinkan absen audiens lewat QR (tetap diaktifkan staf per seminar)
        'ujian.qr_detik' => 30, // kode QR berganti tiap n detik
        'ujian.durasi_menit' => 120,
        'jadwal.slot' => ['08:00', '10:00', '13:00', '15:00'], // jam mulai slot seminar tiap hari kerja dosen
        'jadwal.jeda_hari' => 5, // pelaksanaan dimulai n hari kerja dosen setelah pendaftaran ditutup
        'jadwal.lama_hari' => 10, // lama masa pelaksanaan (hari kerja dosen)
        'jadwal.ingat_hari' => 1, // pengingat kesediaan n hari kerja staf sebelum penjadwalan
        'ujian.naskah_hari' => 3, // naskah fisik paling lambat H-n (hari kerja dosen)
        // Hosting murah biasanya membatasi email per jam; undangan akun dikirim bertahap.
        'email.undangan_per_jam' => 40,
        'akun.sandi_sementara_hari' => 3,
        // Aktivasi akun mahasiswa lewat QR di layar prodi: data verifikasi tgl_lahir | nik4.
        'aktivasi.verifikasi' => 'tgl_lahir',
        'aktivasi.qr_detik' => 60,
        'aktivasi.rahasia' => null,
        'aktivasi.sampai' => null,
        'transisi.rahasia' => null,
        'transisi.sampai' => null,
        'ujian.ruang' => ['Ruang Seminar Informatika', 'Ruang Sidang Fakultas Teknik'],
        'semhas.sks_min' => 138,
        'semhas.maks_bulan' => 12, // Semhas ≤ n bulan setelah Sempro, lewat → surat keterangan PU & PP
        'sidang.sks_min' => 138,
        'sidang.maks_bulan' => 3, // Sidang reguler ≤ n bulan setelah Semhas
        'sidang.publikasi_min_bulan' => 3, // sidang publikasi paling cepat n bulan setelah Sempro
        'sidang.publikasi_maks_bulan' => 6, // lewat → surat keterangan PU & PP
        'sidang.toefl_min' => 430,
        'sidang.turnitin_maks' => 20,

        // Kelompok Bidang Keahlian (Panduan Skripsi 2026, Bab 2).
        'kbk.daftar' => [
            'Komputasi Cerdas dan Data Science',
            'Keamanan Siber dan Jaringan',
            'Rekayasa Perangkat Lunak',
            'Pengolahan Citra Digital',
        ],

        // Syarat memilih KBK: lulus minimal n MK pilihan ber-KBK itu dengan nilai minimal huruf ini (0 = tanpa syarat).
        'kbk.min_mk' => 3,
        'kbk.nilai_min' => 'C',
        // Syarat tombol "Ajukan judul": data akademik sah, SKS minimal (0 = tanpa syarat).
        'judul.wajib_akademik_sah' => true,
        'judul.sks_min' => 0,
        'judul.wajib_draf_proposal' => true,
        'judul.reviewer.aktif' => true,
        'judul.reviewer.acc_otomatis' => false,
        'judul.reviewer.jumlah' => 2,
        'judul.reviewer.tenggat_hari' => 3,
        'judul.reviewer.maks_revisi' => 0,
        // Pengajuan judul memakai kalender pendaftaran (mati = selalu dibuka).
        'periode.judul.aktif' => true,
        'periode.judul.hari_awal_bulan' => 5,

        // Syarat pembimbing (Panduan 2026): PU homebase & min. Lektor (atau AA bergelar S3), PP min. AA. Kosong = tanpa syarat jabatan.
        'pembimbing.pu_homebase' => true,
        'pembimbing.pu_jabatan_min' => 'lektor',
        'pembimbing.pu_aa_s3' => true,
        'pembimbing.pp_jabatan_min' => 'aa',
        // Mahasiswa boleh menyatakan minat ke n tawaran judul sekaligus.
        'tawaran.maks_minat' => 3,
        // Kompre: bobot Klaster 1 (persen), Klaster 2 = sisanya.
        'kompre.bobot_klaster1' => 50,
        // Seminar sah bila minimal n dari 4 dosen hadir luring.
        'ujian.kuorum_luring' => 3,

        // Rubrik penilaian (Panduan 2026, Lamp. 25–27 & 30). Bobot dinormalisasi terhadap jumlahnya. Ujian yang sudah dimulai memakai salinan rubrik saat itu.
        'rubrik' => [
            'sempro' => [
                ['kode' => 'sistematika', 'nama' => 'Kualitas dan sistematika proposal', 'bobot' => 15],
                ['kode' => 'materi', 'nama' => 'Penguasaan materi dan landasan teori', 'bobot' => 20],
                ['kode' => 'metodologi', 'nama' => 'Ketepatan metodologi penelitian', 'bobot' => 25],
                ['kode' => 'penyampaian', 'nama' => 'Kejelasan penyampaian proposal', 'bobot' => 15],
                ['kode' => 'menjawab', 'nama' => 'Kemampuan menjawab pertanyaan', 'bobot' => 15],
                ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
            ],
            'semhas' => [
                ['kode' => 'sistematika', 'nama' => 'Kualitas dan sistematika laporan hasil', 'bobot' => 10],
                ['kode' => 'metodologi', 'nama' => 'Penguasaan materi dan metodologi', 'bobot' => 20],
                ['kode' => 'hasil', 'nama' => 'Hasil penelitian dan pembahasan', 'bobot' => 25],
                ['kode' => 'penyampaian', 'nama' => 'Kejelasan penyampaian hasil', 'bobot' => 15],
                ['kode' => 'menjawab', 'nama' => 'Kemampuan menjawab dan mempertahankan hasil', 'bobot' => 15],
                ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
            ],
            'sidang' => [
                ['kode' => 'naskah', 'nama' => 'Kualitas naskah skripsi', 'bobot' => 10],
                ['kode' => 'metodologi', 'nama' => 'Penguasaan materi dan metodologi', 'bobot' => 20],
                ['kode' => 'implementasi', 'nama' => 'Kualitas coding / implementasi sistem', 'bobot' => 25],
                ['kode' => 'tanggung_jawab', 'nama' => 'Kemampuan mempertanggungjawabkan hasil', 'bobot' => 15],
                ['kode' => 'presentasi', 'nama' => 'Presentasi dan kemampuan menjawab', 'bobot' => 15],
                ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
            ],
            // Lamp. 30 (sidang jalur publikasi). Kode berawalan "a_" agar tidak bentrok dengan rubrik sidang.
            'artikel' => [
                ['kode' => 'a_kualitas', 'nama' => 'Kualitas dan kesesuaian artikel ilmiah', 'bobot' => 15],
                ['kode' => 'a_hasil', 'nama' => 'Kesesuaian artikel dengan hasil penelitian', 'bobot' => 20],
                ['kode' => 'a_metodologi', 'nama' => 'Kualitas metodologi dan pembahasan dalam artikel', 'bobot' => 15],
                ['kode' => 'a_template', 'nama' => 'Kesesuaian dengan templat & ketentuan jurnal/prosiding', 'bobot' => 10],
                ['kode' => 'a_korespondensi', 'nama' => 'Kelengkapan proses dan korespondensi publikasi', 'bobot' => 15],
                ['kode' => 'a_status', 'nama' => 'Status publikasi/LoA atau bukti penerbitan', 'bobot' => 10],
                ['kode' => 'a_peringkat', 'nama' => 'Peringkat jurnal / prosiding internasional', 'bobot' => 15],
            ],
        ],

        // Peringkat venue publikasi: [label, skor awal indikator peringkat Lamp. 30 (null = dosen menilai sendiri)].
        'publikasi.peringkat' => [
            'sinta1' => ['Sinta 1', 100], 'sinta2' => ['Sinta 2', 100], 'sinta3' => ['Sinta 3', 74],
            'sinta4' => ['Sinta 4', null],
            'scopus' => ['Prosiding internasional terindeks Scopus', 100], 'non_scopus' => ['Prosiding internasional non-Scopus', 74],
        ],

        // Nilai akhir skripsi (Panduan 2026 §2.7): bobot per jalur + skor durasi Sempro → Sidang ([batas bulan, skor], null = selebihnya).
        'nilai_akhir.bobot' => [
            'reguler' => ['sempro' => 20, 'semhas' => 20, 'sidang' => 30, 'durasi' => 30],
            'publikasi' => ['sempro' => 20, 'artikel' => 25, 'sidang' => 25, 'durasi' => 30],
        ],
        'nilai_akhir.durasi' => [[6, 100], [12, 74], [18, 59], [null, 40]],

        // Laporan masalah sistem (pengguna → admin).
        'masalah.aktif' => true,
        'masalah.per_hari' => 5, // batas laporan per akun per hari
        'masalah.tutup_hari' => 7, // selesai / menunggu info tanpa jawaban pelapor → ditutup otomatis
        'masalah.jenis' => ['Tidak bisa dipakai', 'Tampilan berantakan', 'Lambat', 'Lainnya'],

        // Berita acara: dicetak dari TASTED (sistem kampus, kebijakan kampus) atau dari SIMTAMA.
        'ba.sumber' => 'tasted',
        'tasted.catat_nilai' => false, // langkah kedua: nilai juga dicatat staf di TASTED

        // Rekap: tanda "perlu perhatian" & "macet".
        'laporan.hari_tanpa_bimbingan' => 60,
        'laporan.bulan_macet' => 6,

        // Login: salah sandi n kali per akun → dikunci m menit.
        'login.google' => false, // tombol "Masuk dengan Google" (perlu client OAuth Google)
        'privasi.wajib' => true, // persetujuan pengolahan data pribadi (UU PDP) saat daftar & login pertama
        'privasi.versi' => '1',
        'privasi.judul' => 'Kebijakan Privasi SIMTAMA',
        'privasi.isi' => "SIMTAMA dikelola Program Studi Informatika Universitas Bengkulu untuk administrasi tugas akhir mahasiswa.\n\n**Data yang dikumpulkan**\n- Identitas: nama, NPM/NIP, tanggal lahir, foto profil.\n- Kontak: email dan nomor HP/WhatsApp.\n- Akademik: SKS, IPK, transkrip, nilai, judul, berkas skripsi, dan riwayat bimbingan.\n\n**Tujuan pengolahan**\n- Proses pendaftaran Kompre, judul, bimbingan, seminar, sidang, dan kelulusan.\n- Pemberitahuan lewat email, aplikasi, dan notifikasi perangkat.\n- Rekap dan pelaporan prodi (akreditasi) tanpa membuka data pribadi ke publik.\n\n**Yang dapat melihat data**\n- Staf Prodi, Koordinator Skripsi, Koordinator Prodi, dosen pembimbing, penguji, dan Dosen PA sesuai tugasnya.\n- Judul dan abstrak skripsi yang sudah lulus dapat tampil di arsip publik tanpa NPM.\n\n**Penyimpanan dan keamanan**\n- Berkas disimpan di penyimpanan prodi dengan akses terbatas; sandi disimpan terenkripsi.\n- Data disimpan selama diperlukan untuk administrasi akademik dan arsip prodi.\n\n**Hak Anda**\n- Melihat dan memperbarui data diri di halaman profil.\n- Meminta koreksi atau penghapusan data yang tidak lagi diperlukan melalui Staf Prodi.\n\nPertanyaan tentang data pribadi dapat disampaikan ke Staf Prodi.",
        'akun.login_maks_salah' => 5,
        'akun.login_kunci_menit' => 15,

        // Mode pemeliharaan: hanya admin yang bisa masuk; pengunjung melihat pesan + perkiraan selesai.
        'pemeliharaan.aktif' => false,
        'pemeliharaan.pesan' => 'SIMTAMA sedang dalam pemeliharaan. Silakan coba lagi beberapa saat lagi.',
        'pemeliharaan.sampai' => null,

        // Penyimpanan berkas.
        'penyimpanan.disk_aktif' => null, // null = pakai env BERKAS_DISK
        'penyimpanan.maks_mb' => 20,
        'penyimpanan.maks_per_jenis' => [], // jenis unggahan => MB, lihat App\Support\BatasUnggah
        // Google Drive bergiliran: pindah ke akun berikutnya saat terisi >= ambang (%).
        'drive.ambang' => 90,
        // Cadangan database harian (zip bersandi, salinan ke Google Drive bila ada akun).
        'cadangan.aktif' => true,
        'cadangan.jam' => '01:00',
        'cadangan.simpan' => 14,
        'cadangan.ke_drive' => true,
    ];

    /** @var array<string, mixed>|null */
    protected ?array $loaded = null;

    public function all(): array
    {
        if ($this->loaded === null) {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
            $this->loaded = array_merge(self::DEFAULTS, $stored);
        }

        return $this->loaded;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default) ?? $default;
    }

    /** @param array<string, mixed> $values */
    public function set(array $values): void
    {
        $lama = $this->all();
        $sebelum = $sesudah = [];
        foreach ($values as $key => $value) {
            if (($lama[$key] ?? null) != $value) {
                $sebelum[$key] = $lama[$key] ?? null;
                $sesudah[$key] = $value;
            }
        }
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
        if ($sesudah !== []) {
            LogSistem::catat('pengaturan', 'ubah', 'Mengubah pengaturan: '.implode(', ', array_keys($sesudah)), null, $sebelum, $sesudah);
        }
    }

    /** Kembalikan kunci ke nilai bawaan (baris settings dihapus). @param list<string> $kunci */
    public function kembalikan(array $kunci): void
    {
        $lama = $this->all();
        $sebelum = $sesudah = [];
        foreach ($kunci as $k) {
            if (Setting::query()->where('key', $k)->exists()) {
                $sebelum[$k] = $lama[$k] ?? null;
                $sesudah[$k] = self::DEFAULTS[$k] ?? null;
                Setting::query()->where('key', $k)->delete();
            }
        }
        $this->flush();
        if ($sesudah !== []) {
            LogSistem::catat('pengaturan', 'ubah', 'Mengembalikan pengaturan ke bawaan: '.implode(', ', array_keys($sesudah)), null, $sebelum, $sesudah);
        }
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}
