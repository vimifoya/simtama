<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Support\SyaratAlur;
use Carbon\CarbonInterface;

/**
 * Kartu "Langkah berikutnya" & peta alur "Kamu di sini": satu langkah yang perlu dilakukan mahasiswa sekarang,
 * dihitung dari data dan pengecekan asli (LayananKompre/Judul/Bimbingan/Ujian). Juga dipakai Asisten ("kenapa terkunci?").
 */
class LangkahBerikutnya
{
    public function __construct(
        protected LayananKompre $kompre,
        protected LayananJudul $judul,
        protected LayananBimbingan $bimbingan,
        protected LayananUjian $ujian,
        protected LayananAkademik $akademik,
        protected LayananArtikel $artikel,
    ) {}

    /**
     * @return array{posisi: ?string, status: string, judul: string, teks: string, tombol: ?array{0: string, 1: string}, kendala: list<string>, panduan: ?string}
     *                                                                                                                                                            status: aksi | tunggu | terkunci | selesai
     */
    public function untuk(Mahasiswa $m): array
    {
        if ($m->menungguRiwayat()) {
            $r = $m->riwayatTransisi()->belumSah()->first();
            $dikirim = $r?->status === 'dikirim';

            return $this->hasil(null, $dikirim ? 'tunggu' : 'aksi', $dikirim ? 'Riwayat skripsi sedang diverifikasi' : 'Lengkapi riwayat skripsi (transisi)',
                $dikirim ? 'Verifikator memeriksa riwayatmu. Kamu akan diberi tahu bila perlu perbaikan.' : 'Isi riwayat akademik, skripsi, dan tahap terakhir, lalu kirim untuk diverifikasi.',
                ['Riwayat skripsi', route('mahasiswa.transisi')]);
        }

        $s = $m->skripsiAktif;
        if (! $s) {
            return $this->tahapJudul($m);
        }

        return match ($s->tahap) {
            TahapSkripsi::Lulus => $this->hasil('lulus', 'selesai', 'Selamat, kamu sudah lulus!', 'Skripsimu sudah disahkan. Lembar nilai dapat diminta ke staf prodi.', null),
            TahapSkripsi::RevisiAkhir => $s->akhir_status === 'diajukan'
                ? $this->hasil('akhir', 'tunggu', 'Berkas administrasi akhir sedang diperiksa', 'Staf prodi memeriksa berkasmu sebelum kelulusan disahkan.', ['Lihat berkas', route('mahasiswa.ujian')])
                : $this->hasil('akhir', 'aksi', $s->akhir_status === 'perbaikan' ? 'Perbaiki berkas administrasi akhir' : 'Unggah berkas administrasi akhir',
                    $s->akhir_status === 'perbaikan' ? 'Ada berkas yang ditolak staf. Unggah perbaikannya.' : 'Sidang dan revisi selesai. Unggah berkas akhir untuk pengesahan kelulusan.', ['Unggah berkas', route('mahasiswa.ujian')]),
            default => $this->tahapSkripsi($m, $s),
        };
    }

    /** Posisi peta alur. */
    public function posisi(Mahasiswa $m): ?string
    {
        return $this->untuk($m)['posisi'];
    }

    /**
     * Alasan sebuah aksi belum bisa dilakukan (kosong = bisa). Untuk Asisten "kenapa terkunci?".
     *
     * @param  string  $aksi  kompre | judul | sempro | semhas | sidang | acc | artikel | akademik
     * @return list<string>
     */
    public function kendala(Mahasiswa $m, string $aksi): array
    {
        $s = $m->skripsiAktif;

        return match ($aksi) {
            'kompre' => $this->kompre->hambatan($m, Periode::kompreDibuka()),
            'judul' => $this->judul->hambatan($m),
            'sempro', 'semhas', 'sidang' => $this->ujian->hambatan($m, JenisUjian::from($aksi), Periode::ujianDibuka(JenisUjian::from($aksi))),
            'acc' => $s ? $this->bimbingan->hambatanAcc($s) : ['Belum ada skripsi aktif (judul & pembimbing belum ditetapkan).'],
            'artikel' => $s ? $this->artikel->hambatanSubmit($s) : ['Belum ada skripsi aktif.'],
            'akademik' => $this->akademik->menunggu($m) ? ['Data akademik sedang menunggu pengesahan Dosen PA.'] : [],
            default => [],
        };
    }

    protected function tahapJudul(Mahasiswa $m): array
    {
        $p = $m->pengajuanJudul()->latest('id')->first();
        if (in_array($p?->status, [StatusJudul::Direview, StatusJudul::HasilReview], true)) {
            return $this->hasil('judul', 'tunggu', 'Judul sedang direview calon pembimbing', 'Hasilnya disampaikan Koordinator Skripsi setelah review selesai.', ['Lihat pengajuan', route('mahasiswa.skripsi')]);
        }
        if ($p?->status === StatusJudul::Diajukan) {
            return $this->hasil('judul', 'tunggu', 'Judul sedang diperiksa Koordinator Skripsi', 'Kamu akan diberi tahu saat judul disetujui dan PU/PP ditetapkan.', ['Lihat pengajuan', route('mahasiswa.skripsi')]);
        }
        if ($p?->status === StatusJudul::Revisi) {
            return $this->hasil('judul', 'aksi', 'Perbaiki pengajuan judul', 'Koordinator Skripsi meminta revisi. Baca catatannya lalu kirim ulang.', ['Perbaiki judul', route('mahasiswa.skripsi')], [], 'mengajukan-judul-dan-pembimbing');
        }
        if ($this->perluKompre($m, 'judul')) {
            return $this->tahapKompre($m);
        }
        $h = $this->judul->hambatan($m);

        return $h
            ? $this->hasil('judul', 'terkunci', 'Ajukan judul skripsi', 'Pengajuan judul belum bisa dilakukan.', ['Pengajuan judul', route('mahasiswa.skripsi')], $h, 'mengajukan-judul-dan-pembimbing')
            : $this->hasil('judul', 'aksi', 'Ajukan judul skripsi', 'Ajukan judul dan usulan PU/PP, atau pilih judul tawaran dosen. '.SyaratAlur::kalimatKompre().'.', ['Ajukan judul', route('mahasiswa.skripsi')], [], 'mengajukan-judul-dan-pembimbing');
    }

    /** Tahap ini mensyaratkan lulus Kompre (tabel syarat alur) dan mahasiswa belum lulus. */
    protected function perluKompre(Mahasiswa $m, string $tahap, ?Skripsi $s = null): bool
    {
        return SyaratAlur::nilai('kompre', $tahap, SyaratAlur::kelompok($m, $s)) && ! $m->lulusKompre();
    }

    protected function tahapKompre(Mahasiswa $m): array
    {
        $k = $m->kompre()->berjalan()->with('periode')->latest('id')->first();
        if ($k) {
            return match ($k->status) {
                StatusKompre::Diajukan => $this->hasil('kompre', 'tunggu', 'Pendaftaran Kompre menunggu Dosen PA', 'Dosen PA perlu menyetujui pendaftaranmu.', ['Lihat pendaftaran', route('mahasiswa.kompre')]),
                StatusKompre::DisetujuiPa => $this->hasil('kompre', 'tunggu', 'Berkas Kompre sedang diperiksa staf', 'Setelah valid, kamu ditetapkan sebagai peserta.', ['Lihat pendaftaran', route('mahasiswa.kompre')]),
                StatusKompre::Perbaikan => $this->hasil('kompre', 'aksi', 'Perbaiki pendaftaran Kompre', 'Pendaftaranmu dikembalikan. Baca catatannya lalu kirim ulang.', ['Perbaiki', route('mahasiswa.kompre')]),
                default => $this->hasil('kompre', 'tunggu', $k->jadwal ? 'Kompre '.$this->tanggal($k->jadwal) : 'Kamu peserta Kompre',
                    $k->jadwal ? 'Datang tepat waktu'.($k->ruang ? " di {$k->ruang}" : '').'.' : 'Jadwal dan penguji akan diumumkan.', ['Lihat jadwal', route('mahasiswa.kompre')]),
            };
        }
        if ($this->akademik->berlaku($m) && ($h = $this->akademik->hambatan($m))) {
            $menunggu = (bool) $this->akademik->menunggu($m);

            return $this->hasil('kompre', $menunggu ? 'tunggu' : 'aksi', $menunggu ? 'Data akademik menunggu pengesahan Dosen PA' : 'Isi data akademik',
                $menunggu ? 'Setelah disahkan kamu bisa mendaftar Kompre.' : 'SKS, IPK, dan transkrip yang disahkan Dosen PA dibutuhkan sebelum mendaftar Kompre.',
                ['Data akademik', route('mahasiswa.akademik')], $menunggu ? [] : $h, 'mengisi-data-akademik');
        }

        return $this->bukaAtauTunggu('kompre', 'Ujian Kompre', $this->kompre->hambatan($m, $buka = Periode::kompreDibuka()), $buka, Periode::kompreBerikutnya(),
            'Pendaftaran Kompre sedang ditutup.', ['Daftar Kompre', route('mahasiswa.kompre')], 'mendaftar-ujian-komprehensif');
    }

    protected function tahapSkripsi(Mahasiswa $m, Skripsi $s): array
    {
        $posisi = match ($s->tahap) {
            TahapSkripsi::Proposal => 'proposal',
            TahapSkripsi::Sempro => 'sempro',
            TahapSkripsi::Penelitian => 'penelitian',
            TahapSkripsi::Semhas => 'semhas',
            TahapSkripsi::Artikel => 'artikel',
            default => 'sidang',
        };
        $jenis = $this->ujian->jenisUntuk($s);
        $u = $s->ujian()->where('jenis', $jenis->value)->latest('id')->first();

        if ($u && $u->status->berjalan()) {
            $posisi = $jenis->value;

            return match ($u->status) {
                StatusUjian::Diajukan => $this->hasil($posisi, 'tunggu', "Berkas {$jenis->label()} sedang diperiksa staf", 'Pastikan memantau notifikasi bila ada berkas yang ditolak.', ['Lihat pendaftaran', route('mahasiswa.ujian')]),
                StatusUjian::Perbaikan => $this->hasil($posisi, 'aksi', "Perbaiki berkas {$jenis->label()}", 'Ada berkas yang ditolak staf. Unggah perbaikan sebelum periode tutup.', ['Perbaiki berkas', route('mahasiswa.ujian')]),
                StatusUjian::Terverifikasi => $this->hasil($posisi, 'tunggu', 'Menunggu penetapan penguji', "Berkas {$jenis->label()} sudah valid. Koordinator Skripsi menetapkan penguji.", ['Lihat pendaftaran', route('mahasiswa.ujian')]),
                StatusUjian::PengujiDitetapkan => $this->hasil($posisi, 'tunggu', "Menunggu jadwal {$jenis->label()}", 'Penguji sudah ditetapkan. Staf prodi sedang menjadwalkan.', ['Lihat pendaftaran', route('mahasiswa.ujian')]),
                StatusUjian::Dijadwalkan => $u->naskah_diserahkan_at
                    ? $this->hasil($posisi, 'tunggu', "{$jenis->label()} ".$this->tanggal($u->jadwal_mulai), ($u->ruang ? "Ruang {$u->ruang}. " : '').'Siapkan presentasimu.', ['Lihat jadwal', route('mahasiswa.ujian')])
                    : $this->hasil($posisi, 'aksi', 'Serahkan naskah fisik', "{$jenis->label()} ".$this->tanggal($u->jadwal_mulai).'. Serahkan naskah ke dosen paling lambat '.$this->ujian->batasNaskah($u)->translatedFormat('l, j F Y').', lalu tandai di halaman seminar.', ['Tandai naskah', route('mahasiswa.ujian')]),
                default => $this->hasil($posisi, 'tunggu', "{$jenis->label()} sedang dinilai", 'Hasil diumumkan setelah staf mengunci berita acara.', ['Lihat', route('mahasiswa.ujian')]),
            };
        }

        if ($u && $u->status === StatusUjian::Selesai && in_array($u->hasil, [HasilUjian::Minor, HasilUjian::Major], true)) {
            $batas = $u->batas_revisi ? ' paling lambat '.$u->batas_revisi->translatedFormat('j F Y') : '';

            return $this->hasil($jenis->value, 'aksi', "Selesaikan revisi {$jenis->label()}", "Hasil {$u->hasil->label()}. Unggah revisi{$batas}; PU dan PP yang memeriksa.", ['Unggah revisi', route('mahasiswa.ujian')], [], 'mengunggah-revisi-setelah-seminar');
        }

        // Persetujuan pembimbing yang dibutuhkan sebelum mendaftar.
        $acc = $this->bimbingan->jenisAcc($s);
        // Tahap yang tidak mensyaratkan persetujuan (tabel syarat alur) dilewati, kecuali persetujuan artikel yang selalu perlu.
        if ($acc && $acc !== 'acc_artikel' && ! SyaratAlur::nilai('acc', PermohonanAcc::ATURAN[$acc]['ujian'], SyaratAlur::kelompok($m, $s))) {
            $acc = null;
        }
        if ($acc && ! $this->bimbingan->disetujui($s, $acc)) {
            $nama = PermohonanAcc::ATURAN[$acc]['judul'] ?? 'Persetujuan pembimbing';
            $h = $this->bimbingan->hambatanAcc($s, $acc);
            $proses = collect($h)->contains(fn ($x) => str_contains($x, 'sedang diproses'));
            if ($proses) {
                return $this->hasil($posisi, 'tunggu', "{$nama} sedang diproses", 'Pembimbing dan koordinator sedang memeriksa permohonanmu.', ['Lihat bimbingan', route('mahasiswa.bimbingan')]);
            }
            if (! $h) {
                return $this->hasil($posisi, 'aksi', "Minta {$nama}", 'Log bimbinganmu sudah cukup. Kirim permohonan ke pembimbing.', ['Kirim permohonan', route('mahasiswa.bimbingan')], [], 'mencatat-bimbingan-dan-meminta-acc');
            }

            return $this->hasil($posisi, 'aksi', 'Lanjutkan bimbingan', 'Catat setiap bimbingan agar disetujui pembimbing. Setelah cukup, minta '.lcfirst($nama).'.', ['Catat bimbingan', route('mahasiswa.bimbingan')], $h, 'mencatat-bimbingan-dan-meminta-acc');
        }

        if ($s->tahap === TahapSkripsi::Artikel) {
            if ($a = $this->artikel->berjalan($s)) {
                return $this->hasil('artikel', 'tunggu', 'Artikel sedang diproses jurnal', "Perbarui statusnya setiap ada kabar dari {$a->venue}. Unggah LoA saat diterima.", ['Perbarui status', route('mahasiswa.artikel')], [], 'mencatat-artikel-dan-loa-jalur-publikasi');
            }

            return $this->hasil('artikel', 'aksi', 'Catat pengiriman artikel', 'Artikel sudah disetujui pembimbing. Catat jurnal tujuan dan naskah yang dikirim.', ['Catat pengiriman', route('mahasiswa.artikel')], [], 'mencatat-artikel-dan-loa-jalur-publikasi');
        }

        if ($this->perluKompre($m, $jenis->value, $s)) {
            return $this->tahapKompre($m);
        }

        return $this->bukaAtauTunggu($jenis->value, $jenis->label(), $this->ujian->hambatan($m, $jenis, $buka = Periode::ujianDibuka($jenis)), $buka, Periode::ujianBerikutnya($jenis),
            'Pendaftaran seminar & sidang sedang ditutup.', ["Daftar {$jenis->singkat()}", route('mahasiswa.ujian')], 'mendaftar-sempro-semhas-atau-sidang');
    }

    /** Daftar sekarang / tunggu periode / terkunci. */
    protected function bukaAtauTunggu(string $posisi, string $nama, array $h, ?Periode $buka, ?Periode $next, string $tutup, array $tombol, string $panduan): array
    {
        if (! $h) {
            return $this->hasil($posisi, 'aksi', "Daftar {$nama} sekarang", 'Periode dibuka sampai '.$this->tanggal($buka?->tutup).'.', $tombol, [], $panduan);
        }
        if ($h === [$tutup]) {
            return $this->hasil($posisi, 'tunggu', "Siap mendaftar {$nama}", $next ? 'Syarat sudah terpenuhi. Pendaftaran berikutnya '.$next->buka->translatedFormat('j').'–'.$this->tanggal($next->tutup).'.' : 'Syarat sudah terpenuhi. Tunggu periode pendaftaran dibuka.', $tombol, [], $panduan);
        }

        return $this->hasil($posisi, 'terkunci', "Daftar {$nama}", 'Penuhi dulu syarat di bawah.', $tombol, array_values(array_diff($h, [$tutup])), $panduan);
    }

    protected function tanggal(?CarbonInterface $t): string
    {
        return $t ? $t->translatedFormat('l, j F Y') : '-';
    }

    /** @param list<string> $kendala */
    protected function hasil(?string $posisi, string $status, string $judul, string $teks, ?array $tombol, array $kendala = [], ?string $panduan = null): array
    {
        return compact('posisi', 'status', 'judul', 'teks', 'tombol', 'kendala', 'panduan');
    }
}
