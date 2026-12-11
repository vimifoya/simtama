<?php

namespace App\Support;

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

        // Periode pendaftaran, dihitung dalam hari kerja staf.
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
        'judul.wajib_lulus_kompre' => true,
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

        // Bimbingan: jumlah log disetujui minimal per fase (pengganti 10 ttd kartu bimbingan).
        'bimbingan.min_log' => 10,

        // Seminar/sidang.
        'sempro.sks_min' => 132,
        'ujian.min_audiens' => 15,
        'ujian.qr_audiens' => false, // izinkan absen audiens lewat QR (tetap diaktifkan staf per seminar)
        'ujian.qr_detik' => 30, // kode QR berganti tiap n detik
        'ujian.durasi_menit' => 120,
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

        // Penyimpanan berkas.
        'penyimpanan.disk_aktif' => null, // null = pakai env BERKAS_DISK
        'penyimpanan.maks_mb' => 20,
        'penyimpanan.maks_per_jenis' => [], // jenis unggahan => MB, lihat App\Support\BatasUnggah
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
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }
}
