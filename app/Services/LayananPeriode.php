<?php

namespace App\Services;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Models\Periode;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KalenderKerja;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kalender pendaftaran (Agung 2026-12-31): admin/staf mengisi sendiri tanggal buka & tutup pendaftaran judul, Kompre,
 * dan seminar/sidang. Satu periode seminar bisa untuk beberapa jenis sekaligus; jenis yang sama tidak boleh tumpang tindih.
 * Bulan tanpa periode = pendaftaran tutup (kecuali pengaturan `periode.otomatis` dinyalakan).
 */
class LayananPeriode
{
    /** Hari sebelum jadwal habis saat staf mulai diingatkan mengisi kalender. */
    public const INGAT_HARI = 14;

    public function __construct(protected PeriodePendaftaran $hitung) {}

    /** Pola "Isi otomatis": yang terakhir dipakai admin, atau pola awal (awal bulan untuk seminar & judul, akhir bulan untuk Kompre). @return array<string, array{aktif: bool, posisi: string, hari: int}> */
    public static function polaBawaan(): array
    {
        return array_replace([
            'judul' => ['aktif' => (bool) pengaturan('periode.judul.aktif'), 'posisi' => 'awal', 'hari' => (int) pengaturan('periode.judul.hari_awal_bulan')],
            'kompre' => ['aktif' => true, 'posisi' => 'akhir', 'hari' => (int) pengaturan('periode.kompre.hari_akhir_bulan')],
            'ujian' => ['aktif' => true, 'posisi' => 'awal', 'hari' => (int) pengaturan('periode.ujian.hari_awal_bulan')],
        ], (array) pengaturan('periode.pola'));
    }

    /**
     * Buat atau ubah periode.
     *
     * @param  array{jenis: string, untuk?: ?list<string>, nama?: ?string, buka: string, tutup: string, batas_proses?: ?string, pelaksanaan_dari?: ?string, pelaksanaan_sampai?: ?string, catatan?: ?string}  $d
     */
    public function simpan(array $d, ?Periode $p = null): Periode
    {
        $jenis = $p?->jenis ?? $d['jenis'];
        $buka = CarbonImmutable::parse($d['buka'])->startOfDay();
        $tutup = CarbonImmutable::parse($d['tutup'])->startOfDay();
        $semua = array_column(JenisUjian::cases(), 'value');
        $untuk = $jenis === 'ujian' ? array_values(array_intersect($semua, $d['untuk'] ?? $semua)) : null;
        if ($untuk === []) {
            throw ValidationException::withMessages(['untuk' => 'Pilih minimal satu jenis seminar.']);
        }
        if ($tutup->lt($buka)) {
            throw ValidationException::withMessages(['tutup' => 'Tanggal tutup tidak boleh sebelum tanggal buka.']);
        }
        if ($p && $untuk !== null && ($hilang = array_diff($p->untuk ?? $semua, $untuk)) && $p->ujian()->whereIn('jenis', $hilang)->exists()) {
            throw ValidationException::withMessages(['untuk' => 'Sudah ada pendaftar pada jenis yang dihapus.']);
        }
        if ($b = $this->bentrok($jenis, $untuk, $buka, $tutup, $p)) {
            throw ValidationException::withMessages(['buka' => "Bertabrakan dengan periode {$b->label()} ({$b->rentang()})."]);
        }

        $batas = empty($d['batas_proses']) ? null : CarbonImmutable::parse($d['batas_proses'])->startOfDay();
        // Dipersingkat saat sudah ada pendaftar: mereka tetap diproses sampai tanggal semula.
        if ($p && $tutup->lt($p->tutup) && $p->jumlahPendaftar() > 0) {
            $batas = collect([$batas, $p->batasProses()])->filter()->max();
        }
        $data = [
            'jenis' => $jenis, 'tahun' => $buka->year, 'bulan' => $buka->month, 'buka' => $buka->toDateString(), 'tutup' => $tutup->toDateString(),
            'untuk' => $untuk === null || count($untuk) === count($semua) ? null : $untuk, 'sumber' => 'manual',
            'batas_proses' => $batas && $batas->gt($tutup) ? $batas->toDateString() : null,
            'pelaksanaan_dari' => $jenis === 'ujian' ? (($d['pelaksanaan_dari'] ?? null) ?: null) : null,
            'pelaksanaan_sampai' => $jenis === 'ujian' ? (($d['pelaksanaan_sampai'] ?? null) ?: null) : null,
            'catatan' => ($d['catatan'] ?? null) ?: null,
            'nama' => ($d['nama'] ?? null) ?: $this->namaKedua($jenis, $buka, $p),
        ];
        if ($p) {
            $p->update($data);

            return $p;
        }

        return Periode::query()->create($data);
    }

    /** Periode kedua dst. pada bulan yang sama diberi nomor supaya bisa dibedakan di daftar. */
    protected function namaKedua(string $jenis, CarbonImmutable $buka, ?Periode $p): ?string
    {
        $lain = Periode::query()->terjadwal()->where(['jenis' => $jenis, 'tahun' => $buka->year, 'bulan' => $buka->month])
            ->when($p, fn ($q) => $q->whereKeyNot($p->id))->get();
        if ($lain->isEmpty()) {
            return null;
        }
        $dasar = $buka->translatedFormat('F Y');
        for ($i = 2; $lain->contains(fn (Periode $x) => $x->label() === "{$dasar} ({$i})"); $i++);

        return "{$dasar} ({$i})";
    }

    /** @param ?list<string> $untuk */
    protected function bentrok(string $jenis, ?array $untuk, CarbonInterface $buka, CarbonInterface $tutup, ?Periode $kecuali): ?Periode
    {
        return Periode::query()->terjadwal()->where('jenis', $jenis)
            ->whereDate('buka', '<=', $tutup->toDateString())->whereDate('tutup', '>=', $buka->toDateString())
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->id))->get()
            ->first(fn (Periode $x) => $untuk === null || $x->untuk === null || array_intersect($x->untuk, $untuk) !== []);
    }

    /** Pindahkan periode ke tanggal buka baru dengan lama yang sama (seret di kalender). */
    public function geser(Periode $p, CarbonInterface $buka): Periode
    {
        $selisih = (int) $p->buka->diffInDays(CarbonImmutable::parse($buka)->startOfDay(), false);
        $pindah = fn (?CarbonImmutable $t) => $t?->addDays($selisih)->toDateString();

        return $this->simpan([
            'jenis' => $p->jenis, 'untuk' => $p->untuk, 'buka' => $pindah($p->buka), 'tutup' => $pindah($p->tutup), 'batas_proses' => $pindah($p->batas_proses),
            'pelaksanaan_dari' => $pindah($p->pelaksanaan_dari), 'pelaksanaan_sampai' => $pindah($p->pelaksanaan_sampai),
            'catatan' => $p->catatan, 'nama' => $p->namaBuatan() ? null : $p->nama,
        ], $p);
    }

    public function hapus(Periode $p): void
    {
        if ($p->jumlahPendaftar() > 0) {
            throw ValidationException::withMessages(['periode' => 'Periode ini sudah punya pendaftar, jadi hanya tanggalnya yang bisa diubah.']);
        }
        $p->delete();
    }

    /** Salin periode bulan sebelumnya ke bulan ini. Yang bertabrakan dilewati. @param list<string> $jenis */
    public function salinBulanLalu(CarbonInterface $bulan, array $jenis): int
    {
        $ke = CarbonImmutable::parse($bulan)->startOfMonth();
        $dari = $ke->subMonth();
        $n = 0;
        foreach (Periode::query()->terjadwal()->whereIn('jenis', $jenis)->where(['tahun' => $dari->year, 'bulan' => $dari->month])->orderBy('buka')->get() as $p) {
            $maju = fn (?CarbonImmutable $t) => $t?->addMonthNoOverflow()->toDateString();
            $n += (int) $this->coba(['jenis' => $p->jenis, 'untuk' => $p->untuk, 'nama' => $p->namaBuatan() ? null : $p->nama, 'buka' => $maju($p->buka), 'tutup' => $maju($p->tutup),
                'batas_proses' => $maju($p->batas_proses), 'pelaksanaan_dari' => $maju($p->pelaksanaan_dari), 'pelaksanaan_sampai' => $maju($p->pelaksanaan_sampai), 'catatan' => $p->catatan]);
        }

        return $n;
    }

    /**
     * Isi beberapa bulan sekaligus menurut pola hari kerja staf. Bulan yang sudah punya periode jenis itu dilewati.
     *
     * @param  array<string, array{aktif: bool, posisi: string, hari: int}>  $pola
     */
    public function isiOtomatis(CarbonInterface $mulai, int $jumlahBulan, array $pola): int
    {
        $awal = CarbonImmutable::parse($mulai)->startOfMonth();
        $n = 0;
        for ($i = 0; $i < $jumlahBulan; $i++) {
            $b = $awal->addMonths($i);
            foreach ($pola as $jenis => $a) {
                if (! $a['aktif'] || Periode::query()->terjadwal()->where(['jenis' => $jenis, 'tahun' => $b->year, 'bulan' => $b->month])->exists()) {
                    continue;
                }
                $hari = $this->hitung->pola($b->year, $b->month, $a['posisi'], (int) $a['hari']);
                if ($hari) {
                    $n += (int) $this->coba(['jenis' => $jenis, 'buka' => $hari['mulai']->toDateString(), 'tutup' => $hari['selesai']->toDateString()]);
                }
            }
        }

        return $n;
    }

    protected function coba(array $d): bool
    {
        try {
            $this->simpan($d);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    /** Jenis pendaftaran yang jadwalnya habis dalam INGAT_HARI hari dan belum ada lanjutannya. @return list<string> label */
    public function belumDiisi(): array
    {
        if (Periode::otomatis()) {
            return [];
        }
        $batas = today()->addDays(self::INGAT_HARI)->toDateString();
        $kosong = [];
        $ada = fn (string $jenis) => Periode::query()->terjadwal()->where('jenis', $jenis)->whereDate('tutup', '>=', $batas)->get();
        if ($this->hitung->judulBerperiode() && $ada('judul')->isEmpty()) {
            $kosong[] = 'Pengajuan judul';
        }
        if ($ada('kompre')->isEmpty()) {
            $kosong[] = 'Kompre';
        }
        $ujian = $ada('ujian');
        foreach (JenisUjian::cases() as $j) {
            if (! $ujian->contains(fn (Periode $p) => $p->melayani($j))) {
                $kosong[] = $j->singkat();
            }
        }

        return $kosong;
    }

    /** Scheduler harian: kabari staf bila kalender belum diisi (sekali per bulan untuk susunan yang sama). */
    public function ingatkan(): int
    {
        $kosong = $this->belumDiisi();
        if (! $kosong || ! DB::table('pengingat_tenggat')->insertOrIgnore([
            'kunci' => 'kalender:'.today()->format('Y-m').':'.substr(md5(implode(',', $kosong)), 0, 8), 'skripsi_id' => null, 'batas' => today()->toDateString(), 'hari' => 0, 'dikirim_at' => now(),
        ])) {
            return 0;
        }
        $staf = User::role(Peran::Staf->value)->where('is_active', true)->get();
        $staf->each(fn (User $u) => $u->notify(Pemberitahuan::dari('kalender_kosong', ['jenis' => implode(', ', $kosong)], route('kelola.kalender'), 'calendar')));

        return $staf->count();
    }

    /** Warna slot kalender: hari kerja staf atau bukan. */
    public static function hariKerja(CarbonInterface $t): bool
    {
        return app(KalenderKerja::class)->isHariKerja(KalenderKerja::STAF, $t);
    }
}
