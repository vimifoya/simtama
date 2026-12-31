<?php

namespace App\Livewire\Pengaturan;

use App\Models\HariLibur;
use App\Support\KontakProdi;
use App\Support\KopSurat;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Pengaturan umum & kalender')]
class Umum extends Component
{
    use WithFileUploads;

    /** Logo kop surat baru (PNG/JPG). */
    public $logoKop = null;

    public string $prodiNama = '';

    public string $prodiFakultas = '';

    public string $prodiUniversitas = '';

    public string $prodiEmail = '';

    public string $prodiTelepon = '';

    public string $prodiInstagram = '';

    public string $prodiWebsite = '';

    public string $prodiKementerian = '';

    public string $prodiAlamat = '';

    public string $aplikasiKredit = '';

    public int $undanganPerJam = 40;

    public int $sandiHari = 3;

    public string $templatWa = '';

    public string $templatEmail = '';

    /** @var list<int> */
    public array $hariStaf = [];

    /** @var list<int> */
    public array $hariDosen = [];

    public int $hariAwalBulan = 5;

    public int $hariAkhirBulan = 5;

    public string $liburTanggal = '';

    public string $liburSampai = '';

    public string $liburKet = '';

    public function mount(Pengaturan $p): void
    {
        $this->prodiNama = (string) $p->get('prodi.nama');
        $this->prodiFakultas = (string) $p->get('prodi.fakultas');
        $this->prodiUniversitas = (string) $p->get('prodi.universitas');
        $this->prodiEmail = (string) $p->get('prodi.email');
        $this->prodiTelepon = (string) $p->get('prodi.telepon');
        $this->prodiInstagram = (string) $p->get('prodi.instagram');
        $this->prodiWebsite = (string) $p->get('prodi.website');
        $this->prodiKementerian = (string) $p->get('prodi.kementerian');
        $this->prodiAlamat = (string) $p->get('prodi.alamat');
        $this->aplikasiKredit = (string) $p->get('aplikasi.kredit');
        $this->undanganPerJam = (int) $p->get('email.undangan_per_jam');
        $this->sandiHari = (int) $p->get('akun.sandi_sementara_hari');
        $this->templatWa = (string) $p->get('kontak.templat_wa');
        $this->templatEmail = (string) $p->get('kontak.templat_email');
        $this->hariStaf = array_map('strval', $p->get('kalender.staf.hari_kerja'));
        $this->hariDosen = array_map('strval', $p->get('kalender.dosen.hari_kerja'));
        $this->hariAwalBulan = (int) $p->get('periode.ujian.hari_awal_bulan');
        $this->hariAkhirBulan = (int) $p->get('periode.kompre.hari_akhir_bulan');
    }

    public function simpanLogo(Pengaturan $p): void
    {
        $this->validate(['logoKop' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:3072']], [], ['logoKop' => 'logo kop']);
        $ext = strtolower($this->logoKop->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg';
        $dir = storage_path('app/kop');
        is_dir($dir) || mkdir($dir, 0775, true);
        foreach (glob($dir.'/logo.*') ?: [] as $lama) {
            @unlink($lama);
        }
        file_put_contents(storage_path('app/'.KopSurat::BERKAS_LOGO.'.'.$ext), $this->logoKop->get());
        $p->set(['prodi.logo_kop' => $ext]);
        $this->reset('logoKop');
        session()->flash('status', 'Logo kop disimpan.');
    }

    public function hapusLogo(Pengaturan $p): void
    {
        foreach (glob(storage_path('app/kop/logo.*')) ?: [] as $lama) {
            @unlink($lama);
        }
        $p->set(['prodi.logo_kop' => null]);
    }

    public function simpan(Pengaturan $p): void
    {
        $this->validate([
            'prodiNama' => ['required', 'string', 'max:100'],
            'prodiFakultas' => ['required', 'string', 'max:100'],
            'prodiUniversitas' => ['required', 'string', 'max:100'],
            'prodiEmail' => ['nullable', 'email'],
            'prodiTelepon' => ['nullable', 'string', 'max:30'],
            'prodiInstagram' => ['nullable', 'string', 'max:60'],
            'prodiWebsite' => ['nullable', 'string', 'max:150'],
            'prodiKementerian' => ['nullable', 'string', 'max:150'],
            'prodiAlamat' => ['nullable', 'string', 'max:200'],
            'aplikasiKredit' => ['nullable', 'string', 'max:500'],
            'undanganPerJam' => ['required', 'integer', 'between:1,1000'],
            'sandiHari' => ['required', 'integer', 'between:1,30'],
            'templatWa' => ['required', 'string', 'max:500'],
            'templatEmail' => ['required', 'string', 'max:200'],
            'hariStaf' => ['required', 'array', 'min:1'],
            'hariStaf.*' => ['integer', 'between:1,7'],
            'hariDosen' => ['required', 'array', 'min:1'],
            'hariDosen.*' => ['integer', 'between:1,7'],
            'hariAwalBulan' => ['required', 'integer', 'between:1,15'],
            'hariAkhirBulan' => ['required', 'integer', 'between:1,15'],
        ], [], ['sandiHari' => 'masa berlaku sandi reset', 'templatWa' => 'pesan WhatsApp', 'templatEmail' => 'subjek email', 'hariStaf' => 'hari kerja staf', 'hariDosen' => 'hari kerja dosen']);

        $urut = fn (array $h) => collect($h)->map(fn ($x) => (int) $x)->unique()->sort()->values()->all();

        $p->set([
            'prodi.nama' => $this->prodiNama,
            'prodi.fakultas' => $this->prodiFakultas,
            'prodi.universitas' => $this->prodiUniversitas,
            'prodi.email' => $this->prodiEmail ?: null,
            'prodi.telepon' => $this->prodiTelepon ?: null,
            'prodi.instagram' => KontakProdi::rapikanInstagram($this->prodiInstagram),
            'prodi.website' => KontakProdi::rapikanWebsite($this->prodiWebsite),
            'prodi.kementerian' => $this->prodiKementerian ?: null,
            'prodi.alamat' => $this->prodiAlamat ?: null,
            'aplikasi.kredit' => trim($this->aplikasiKredit) ?: null,
            'email.undangan_per_jam' => $this->undanganPerJam,
            'akun.sandi_sementara_hari' => $this->sandiHari,
            'kontak.templat_wa' => $this->templatWa,
            'kontak.templat_email' => $this->templatEmail,
            'kalender.staf.hari_kerja' => $urut($this->hariStaf),
            'kalender.dosen.hari_kerja' => $urut($this->hariDosen),
            'periode.ujian.hari_awal_bulan' => $this->hariAwalBulan,
            'periode.kompre.hari_akhir_bulan' => $this->hariAkhirBulan,
        ]);

        session()->flash('status', 'Pengaturan disimpan.');
    }

    public function tambahLibur(): void
    {
        $this->validate([
            'liburTanggal' => ['required', 'date'],
            'liburSampai' => ['nullable', 'date', 'after_or_equal:liburTanggal'],
            'liburKet' => ['required', 'string', 'max:150'],
        ], [], ['liburTanggal' => 'tanggal', 'liburSampai' => 'sampai tanggal', 'liburKet' => 'keterangan']);

        $mulai = CarbonImmutable::parse($this->liburTanggal);
        $akhir = $this->liburSampai ? CarbonImmutable::parse($this->liburSampai) : $mulai;
        abort_if($mulai->diffInDays($akhir) > 60, 422);
        for ($t = $mulai; $t->lte($akhir); $t = $t->addDay()) {
            HariLibur::query()->updateOrCreate(['tanggal' => $t->toDateString()], ['keterangan' => $this->liburKet]);
        }
        $this->reset(['liburTanggal', 'liburSampai', 'liburKet']);
    }

    public function hapusLibur(int $id): void
    {
        HariLibur::query()->whereKey($id)->delete();
    }

    public function render(PeriodePendaftaran $periode)
    {
        $bulan = collect(range(0, 2))->map(function ($i) use ($periode) {
            $t = today()->startOfMonth()->addMonths($i);

            return ['bulan' => $t, 'ujian' => $periode->ujian($t->year, $t->month), 'kompre' => $periode->kompre($t->year, $t->month)];
        });

        return view('livewire.pengaturan.umum', [
            'namaHari' => [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'],
            'libur' => HariLibur::query()->whereDate('tanggal', '>=', today()->subMonths(1))->orderBy('tanggal')->get(),
            'pratinjau' => $bulan,
        ]);
    }
}
