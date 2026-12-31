<?php

namespace App\Support;

/** Isi peta alur skripsi (Panduan Skripsi Informatika), angka diambil dari pengaturan saat ini. */
class PetaAlur
{
    /**
     * @return list<array{kunci: string, judul: string, ikon: string, jalur: string, siapa: string, waktu: string, syarat: list<string>, panduan: ?string}>
     *                                                                                                                                                      jalur: semua | reguler | publikasi
     */
    public static function tahap(): array
    {
        $p = fn (string $k) => pengaturan($k);
        $bobot = pengaturan('nilai_akhir.bobot');
        $teksBobot = fn (array $b) => collect($b)->map(fn ($v, $k) => ucfirst($k).' '.$v.'%')->join(', ');

        return [
            ['kunci' => 'judul', 'judul' => 'Judul & pembimbing', 'ikon' => 'send', 'jalur' => 'semua',
                'siapa' => 'Mahasiswa mengajukan judul dan usulan PU/PP, Koordinator Skripsi memutuskan dan menetapkan pembimbing.',
                'waktu' => 'Kapan saja sesuai periode judul; tidak perlu menunggu lulus Kompre.',
                'syarat' => ['Aktif dan belum memiliki skripsi aktif', 'PU homebase minimal Lektor (atau Asisten Ahli bergelar doktor); PP minimal Asisten Ahli', 'Kuota bimbingan dosen homebase belum penuh'],
                'panduan' => 'mengajukan-judul-dan-pembimbing'],
            ['kunci' => 'proposal', 'judul' => 'Bimbingan proposal', 'ikon' => 'layers', 'jalur' => 'semua',
                'siapa' => 'Mahasiswa mencatat log, PU dan PP menyetujui, lalu ACC proposal oleh PU, PP, dan Koordinator Skripsi.',
                'waktu' => 'Sesuai kemajuan bimbingan.',
                'syarat' => ['Minimal '.$p('bimbingan.min_log').' log bimbingan disetujui (gabungan PU dan PP)', 'ACC proposal PU, PP & Koordinator Skripsi'],
                'panduan' => 'mencatat-bimbingan-dan-meminta-acc'],
            ['kunci' => 'sempro', 'judul' => 'Seminar Proposal', 'ikon' => 'award', 'jalur' => 'semua',
                'siapa' => 'Staf memeriksa berkas, Koordinator Skripsi menetapkan penguji, staf menjadwalkan; 2 pembimbing + 2 penguji.',
                'waktu' => 'Pendaftaran '.$p('periode.ujian.hari_awal_bulan').' hari kerja pertama tiap bulan. Revisi Minor '.$p('revisi.minor_hari').' hari, Major '.$p('revisi.major_hari').' hari.',
                'syarat' => ['Minimal '.$p('sempro.sks_min').' SKS lulus', 'ACC proposal lengkap', 'Minimal '.$p('ujian.min_audiens').' audiens; sah bila '.$p('ujian.kuorum_luring').' dari 4 dosen hadir', 'Jalur publikasi: komitmen publikasi (Lamp. 20)'],
                'panduan' => 'mendaftar-sempro-semhas-atau-sidang'],
            ['kunci' => 'kompre', 'judul' => 'Ujian Komprehensif (dapat diambil terpisah)', 'ikon' => 'clipboard', 'jalur' => 'semua',
                'siapa' => 'Mahasiswa dapat mengambil Kompre terpisah dari pengajuan judul dan seminar; Dosen PA menyetujui, staf memeriksa berkas, penguji menilai.',
                'waktu' => 'Pendaftaran '.$p('periode.kompre.hari_akhir_bulan').' hari kerja terakhir tiap bulan; wajib lulus sebelum mendaftar Sidang.',
                'syarat' => ['Tidak wajib sebelum mengajukan judul, Sempro, atau Semhas', 'Minimal '.$p('kompre.sks_min').' SKS lulus, tanpa nilai D/E', 'IPK minimal '.number_format((float) $p('kompre.ipk_min'), 2, ',', '.'), 'Data akademik disahkan Dosen PA', 'Lulus bila nilai minimal '.$p('kompre.nilai_lulus')],
                'panduan' => 'mendaftar-ujian-komprehensif'],
            ['kunci' => 'penelitian', 'judul' => 'Penelitian', 'ikon' => 'search', 'jalur' => 'reguler',
                'siapa' => 'Mahasiswa meneliti dan bimbingan hasil; PU dan PP memberi rekomendasi Seminar Hasil.',
                'waktu' => 'Seminar Hasil paling lambat '.$p('semhas.maks_bulan').' bulan setelah Sempro.',
                'syarat' => ['Revisi Sempro disetujui PU dan PP', 'Minimal '.$p('bimbingan.min_log').' log bimbingan hasil disetujui'],
                'panduan' => 'mencatat-bimbingan-dan-meminta-acc'],
            ['kunci' => 'semhas', 'judul' => 'Seminar Hasil', 'ikon' => 'award', 'jalur' => 'reguler',
                'siapa' => 'Seperti Sempro; penguji otomatis sama dengan penguji Sempro (bisa diganti).',
                'waktu' => 'Pendaftaran awal bulan.',
                'syarat' => ['Minimal '.$p('semhas.sks_min').' SKS lulus', 'Rekomendasi Seminar Hasil PU & PP'],
                'panduan' => 'mendaftar-sempro-semhas-atau-sidang'],
            ['kunci' => 'artikel', 'judul' => 'Artikel & LoA', 'ikon' => 'file', 'jalur' => 'publikasi',
                'siapa' => 'PU dan PP menyetujui artikel untuk disubmit, mahasiswa mencatat proses jurnal sampai LoA.',
                'waktu' => 'Sidang '.$p('sidang.publikasi_min_bulan').'–'.$p('sidang.publikasi_maks_bulan').' bulan setelah Sempro.',
                'syarat' => ['Persetujuan submit artikel PU & PP', 'Artikel diterima (LoA)'],
                'panduan' => 'mencatat-artikel-dan-loa-jalur-publikasi'],
            ['kunci' => 'sidang', 'judul' => 'Sidang', 'ikon' => 'graduation', 'jalur' => 'semua',
                'siapa' => 'Rekomendasi PU, PP, lalu Koordinator Prodi; staf menjadwalkan dan mengisi nilai.',
                'waktu' => 'Reguler: paling lambat '.$p('sidang.maks_bulan').' bulan setelah Semhas. Publikasi: '.$p('sidang.publikasi_min_bulan').'–'.$p('sidang.publikasi_maks_bulan').' bulan setelah Sempro.',
                'syarat' => ['Lulus Ujian Komprehensif', 'Minimal '.$p('sidang.sks_min').' SKS lulus', 'TOEFL minimal '.$p('sidang.toefl_min').', Turnitin maksimal '.$p('sidang.turnitin_maks').'%', 'Pernyataan penggunaan AI (Lamp. 21)'],
                'panduan' => 'mendaftar-sempro-semhas-atau-sidang'],
            ['kunci' => 'akhir', 'judul' => 'Revisi & administrasi akhir', 'ikon' => 'check-circle', 'jalur' => 'semua',
                'siapa' => 'PU dan PP menyetujui revisi Sidang, mahasiswa mengunggah berkas akhir, staf memeriksa.',
                'waktu' => 'Setelah Sidang.',
                'syarat' => ['Revisi Sidang disetujui PU & PP', 'Berkas administrasi akhir valid'],
                'panduan' => null],
            ['kunci' => 'lulus', 'judul' => 'Lulus', 'ikon' => 'sparkles', 'jalur' => 'semua',
                'siapa' => 'Staf mengesahkan kelulusan; nilai akhir dan lembar nilai ber-QR dibuat sistem.',
                'waktu' => 'Nilai durasi: ≤ 6 bulan 100, 6–12 bulan 74, 12–18 bulan 59, > 18 bulan 40.',
                'syarat' => ['Bobot reguler: '.$teksBobot($bobot['reguler']), 'Bobot publikasi: '.$teksBobot($bobot['publikasi'])],
                'panduan' => null],
        ];
    }
}
