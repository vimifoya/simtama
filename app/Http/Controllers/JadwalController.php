<?php

namespace App\Http\Controllers;

use App\Enums\StatusUjian;
use App\Models\Dosen;
use App\Models\Periode;
use App\Models\Ujian;
use App\Services\LayananTasted;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Cetak (PDF berkop: per periode, per hari, per dosen) & ekspor CSV jadwal seminar yang sudah terbit. */
class JadwalController extends Controller
{
    protected function data(Request $r): Collection
    {
        $q = Ujian::query()->whereNotNull('jadwal_mulai')
            ->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung, StatusUjian::Selesai, StatusUjian::RevisiDisetujui, StatusUjian::BatalKuorum])
            ->with(['skripsi.mahasiswa', 'dosen.dosen'])->orderBy('jadwal_mulai')->orderBy('ruang');
        if ($r->filled('periode')) {
            $q->where('periode_id', $r->integer('periode'));
        }
        if ($r->filled('jenis')) {
            $q->where('jenis', $r->string('jenis'));
        }
        if ($r->filled('dari')) {
            $q->whereDate('jadwal_mulai', '>=', $r->date('dari'));
        }
        if ($r->filled('sampai')) {
            $q->whereDate('jadwal_mulai', '<=', $r->date('sampai'));
        }
        if ($r->filled('dosen')) {
            $q->whereHas('dosen', fn ($w) => $w->where('dosen_id', $r->integer('dosen')));
        }

        return $q->get();
    }

    /** @return array<string, string> */
    public static function dosenPeran(Ujian $u): array
    {
        $by = $u->dosen->keyBy('peran');

        return [
            'pu' => $by['pu']?->dosen?->nama_lengkap ?? '-', 'pp' => $by['pp']?->dosen?->nama_lengkap ?? '-',
            'penguji' => collect([$by['ketua'] ?? null, $by['anggota'] ?? null])->filter()->map(fn ($d) => $d->dosen->nama_lengkap)->implode('; ') ?: '-',
        ];
    }

    public function cetak(Request $r): Response
    {
        $per = in_array($r->query('per'), ['hari', 'dosen'], true) ? $r->query('per') : 'semua';
        $p = $r->filled('periode') ? Periode::query()->find($r->integer('periode')) : null;
        $dosen = $r->filled('dosen') ? Dosen::query()->find($r->integer('dosen')) : null;
        $judul = 'Jadwal Seminar dan Sidang Skripsi'.($p ? ' Periode '.$p->label() : '').($dosen ? ' - '.$dosen->nama : '');

        return Pdf::loadView('pdf.jadwal', [
            'judul' => $judul, 'per' => $per, 'daftar' => $this->data($r),
        ])->setPaper('a4', 'landscape')->stream('jadwal-seminar'.($p ? '-'.$p->tahun.'-'.$p->bulan : '').'.pdf');
    }

    /** Rekap TASTED (CSV) per keadaan: belum | perlu | nilai | sudah, beserta data yang dicatat. */
    public function tasted(Request $r, LayananTasted $t): StreamedResponse
    {
        abort_unless(LayananTasted::aktif(), 404);
        $tab = in_array($r->query('tab'), ['belum', 'perlu', 'nilai', 'sudah'], true) ? $r->query('tab') : 'belum';
        $daftar = LayananTasted::query($tab)->with(['skripsi.mahasiswa', 'dosen.dosen', 'tastedOleh'])->orderBy('jadwal_mulai')->get();

        return response()->streamDownload(function () use ($daftar, $t) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $kepala = null;
            foreach ($daftar as $u) {
                $baris = $t->data($u);
                if (! $kepala) {
                    $kepala = array_merge(array_column($baris, 0), ['Keadaan', 'Dicatat oleh', 'Dicatat pada', 'Nomor BA', 'Perubahan']);
                    fputcsv($out, $kepala, ';', '"', '');
                }
                $isi = array_column($baris, 1, 0);
                fputcsv($out, array_merge(array_map(fn ($k) => $isi[$k] ?? '', array_slice($kepala, 0, -5)), [
                    LayananTasted::LABEL[$u->statusTasted() ?? 'belum'][0] ?? '', $u->tastedOleh?->name, $u->tasted_at?->format('Y-m-d H:i'), $u->tasted_nomor, $u->tasted_ubah_ket,
                ]), ';', '"', '');
            }
            fclose($out);
        }, 'tasted-'.$tab.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function ekspor(Request $r): StreamedResponse
    {
        $daftar = $this->data($r);

        return response()->streamDownload(function () use ($daftar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Hari/Tanggal', 'Jam', 'Ruang', 'Jenis', 'NPM', 'Nama', 'Judul', 'PU', 'PP', 'Penguji', 'Keterangan'], ';', '"', '');
            foreach ($daftar as $u) {
                $d = self::dosenPeran($u);
                fputcsv($out, [
                    $u->jadwal_mulai->translatedFormat('l, j F Y'), $u->jadwal_mulai->format('H:i').'-'.$u->jadwal_selesai?->format('H:i'), $u->ruang,
                    $u->jenis->label(), $u->skripsi->mahasiswa->nim, $u->skripsi->mahasiswa->nama, $u->judul ?? $u->skripsi->judul, $d['pu'], $d['pp'], $d['penguji'],
                    trim(($u->diubah_at ? 'Jadwal diubah' : '').($u->mode ? ' '.ucfirst($u->mode) : '')),
                ], ';', '"', '');
            }
            fclose($out);
        }, 'jadwal-seminar.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
