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
        $u = fn (string $tahap, array|string $kelompok = 'umum') => array_map(fn ($t) => ucfirst($t), SyaratAlur::daftarTeks($tahap, $kelompok));
        $log = fn (string $tahap) => ($n = SyaratAlur::nilai('log', $tahap)) && SyaratAlur::nilai('acc', $tahap) ? ["Minimal {$n} log bimbingan disetujui (gabungan PU dan PP)"] : [];
        $publikasi = ['publikasi', 'umum'];
        $bobot = pengaturan('nilai_akhir.bobot');
        $teksBobot = fn (array $b) => collect($b)->map(fn ($v, $k) => ucfirst($k).' '.$v.'%')->join(', ');

        $tahap = [
            ['kunci' => 'judul', 'judul' => 'Judul & pembimbing', 'ikon' => 'send', 'jalur' => 'semua',
                'siapa' => 'Mahasiswa mengajukan judul dan usulan PU/PP, Koordinator Skripsi memutuskan dan menetapkan pembimbing.',
                'waktu' => 'Pengajuan judul '.TeksAlur::jadwal('judul').'.',
                'syarat' => ['Aktif dan belum memiliki skripsi aktif', ...$u('judul'), 'PU homebase minimal Lektor (atau Asisten Ahli bergelar doktor); PP minimal Asisten Ahli', 'Kuota bimbingan dosen homebase belum penuh'],
                'panduan' => 'mengajukan-judul-dan-pembimbing'],
            ['kunci' => 'proposal', 'judul' => 'Bimbingan proposal', 'ikon' => 'layers', 'jalur' => 'semua',
                'siapa' => 'Mahasiswa mencatat log, PU dan PP menyetujui, lalu ACC proposal oleh '.RantaiPersetujuan::teks('acc_proposal').'.',
                'waktu' => 'Sesuai kemajuan bimbingan.',
                'syarat' => SyaratAlur::nilai('acc', 'sempro') ? [...$log('sempro'), 'ACC proposal '.RantaiPersetujuan::teks('acc_proposal')] : ['Disetujui pembimbing untuk diseminarkan'],
                'panduan' => 'mencatat-bimbingan-dan-meminta-acc'],
            ['kunci' => 'sempro', 'judul' => 'Seminar Proposal', 'ikon' => 'award', 'jalur' => 'semua',
                'siapa' => 'Staf memeriksa berkas, Koordinator Skripsi menetapkan penguji, staf menjadwalkan; 2 pembimbing + 2 penguji.',
                'waktu' => 'Pendaftaran '.TeksAlur::jadwal('sempro').'. Revisi Minor '.$p('revisi.minor_hari').' hari, Major '.$p('revisi.major_hari').' hari.',
                'syarat' => [...$u('sempro'), 'Minimal '.$p('ujian.min_audiens').' audiens; sah bila '.$p('ujian.kuorum_luring').' dari 4 dosen hadir', 'Jalur publikasi: komitmen publikasi (Lamp. 20)'],
                'panduan' => 'mendaftar-sempro-semhas-atau-sidang'],
            ['kunci' => 'kompre', 'judul' => 'Ujian Komprehensif', 'ikon' => 'clipboard', 'jalur' => 'semua',
                'siapa' => 'Dosen PA menyetujui, staf memeriksa berkas, penguji menilai.',
                'waktu' => 'Pendaftaran '.TeksAlur::jadwal('kompre').'. '.SyaratAlur::kalimatKompre().'.',
                'syarat' => ['Tidak wajib sebelum mengajukan judul, Sempro, atau Semhas', 'Minimal '.$p('kompre.sks_min').' SKS lulus, tanpa nilai D/E', 'IPK minimal '.number_format((float) $p('kompre.ipk_min'), 2, ',', '.'), 'Data akademik disahkan Dosen PA', 'Lulus bila nilai minimal '.$p('kompre.nilai_lulus')],
                'panduan' => 'mendaftar-ujian-komprehensif'],
            ['kunci' => 'penelitian', 'judul' => 'Penelitian', 'ikon' => 'search', 'jalur' => 'reguler',
                'siapa' => 'Mahasiswa meneliti dan bimbingan hasil; rekomendasi Seminar Hasil diberikan '.RantaiPersetujuan::teks('rekomendasi_semhas').'.',
                'waktu' => 'Seminar Hasil '.TeksAlur::batas('semhas').'.',
                'syarat' => ['Revisi Sempro disetujui PU dan PP', ...$log('semhas')],
                'panduan' => 'mencatat-bimbingan-dan-meminta-acc'],
            ['kunci' => 'semhas', 'judul' => 'Seminar Hasil', 'ikon' => 'award', 'jalur' => 'reguler',
                'siapa' => 'Seperti Sempro; penguji otomatis sama dengan penguji Sempro (bisa diganti).',
                'waktu' => 'Pendaftaran '.TeksAlur::jadwal('semhas').'.',
                'syarat' => $u('semhas'),
                'panduan' => 'mendaftar-sempro-semhas-atau-sidang'],
            ['kunci' => 'artikel', 'judul' => 'Artikel & LoA', 'ikon' => 'file', 'jalur' => 'publikasi',
                'siapa' => RantaiPersetujuan::teks('acc_artikel').' menyetujui artikel untuk disubmit, mahasiswa mencatat proses jurnal sampai LoA.',
                'waktu' => 'Sidang '.TeksAlur::batas('sidang', $publikasi).'.',
                'syarat' => ['Persetujuan submit artikel '.RantaiPersetujuan::teks('acc_artikel'), SyaratAlur::nilai('loa', 'sidang', $publikasi) ? 'Artikel diterima (LoA)' : 'Artikel dikirim ke jurnal/prosiding'],
                'panduan' => 'mencatat-artikel-dan-loa-jalur-publikasi'],
            ['kunci' => 'sidang', 'judul' => 'Sidang', 'ikon' => 'graduation', 'jalur' => 'semua',
                'siapa' => 'Rekomendasi '.RantaiPersetujuan::teks('rekomendasi_sidang').'; staf menjadwalkan dan mengisi nilai.',
                'waktu' => 'Pendaftaran '.TeksAlur::jadwal('sidang').'. Reguler: '.TeksAlur::batas('sidang').'. Publikasi: '.TeksAlur::batas('sidang', $publikasi).'.',
                'syarat' => [...$u('sidang'), 'Pernyataan penggunaan AI (Lamp. 21)'],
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

        // Kompre ditaruh tepat sebelum tahap pertama yang mensyaratkannya.
        if ($awal = SyaratAlur::tahapKompre()[0] ?? null) {
            $kunci = array_column($tahap, 'kunci');
            [$kompre] = array_splice($tahap, array_search('kompre', $kunci, true), 1);
            array_splice($tahap, array_search($awal, array_column($tahap, 'kunci'), true), 0, [$kompre]);
        }

        return $tahap;
    }
}
