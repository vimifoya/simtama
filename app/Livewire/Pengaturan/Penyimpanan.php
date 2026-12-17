<?php

namespace App\Livewire\Pengaturan;

use App\Models\AkunDrive;
use App\Models\Berkas;
use App\Models\Cadangan;
use App\Models\LogSistem;
use App\Services\CadanganDatabase;
use App\Services\LayananDrive;
use App\Services\PenyimpananBerkas;
use App\Support\KlienGoogle;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Penyimpanan berkas')]
class Penyimpanan extends Component
{
    public string $diskAktif = '';

    public int $maksMb = 20;

    /** @var array<string, array{ok: bool, pesan: string}> */
    public array $hasilUji = [];

    /** Disk yang sedang diubah kredensialnya. */
    public ?string $ubah = null;

    /** Isian kredensial; kolom rahasia selalu mulai kosong (tidak pernah dikirim ke browser). */
    public array $isian = [];

    public function mount(PenyimpananBerkas $s, Pengaturan $p): void
    {
        $this->diskAktif = $s->diskAktif();
        $this->maksMb = (int) $p->get('penyimpanan.maks_mb');
    }

    public function simpan(PenyimpananBerkas $s, Pengaturan $p): void
    {
        $this->validate([
            'diskAktif' => ['required', Rule::in(array_keys(config('simtama.disk_berkas')))],
            'maksMb' => ['required', 'integer', 'between:1,500'],
        ]);

        if (! $s->diskSiap($this->diskAktif)) {
            $this->addError('diskAktif', 'Kredensial disk ini belum diisi.');

            return;
        }
        if ($this->diskAktif !== $s->diskAktif() && ! $s->sudahDiuji($this->diskAktif)) {
            $this->addError('diskAktif', 'Jalankan "Uji koneksi" sampai berhasil sebelum memakai disk ini.');

            return;
        }

        $p->set(['penyimpanan.disk_aktif' => $this->diskAktif, 'penyimpanan.maks_mb' => $this->maksMb]);
        session()->flash('status', 'Disimpan. Unggahan baru masuk ke penyimpanan yang dipilih; berkas lama tetap di tempat asalnya.');
    }

    public function uji(string $disk, PenyimpananBerkas $s): void
    {
        abort_unless(array_key_exists($disk, config('simtama.disk_berkas')), 404);
        $this->hasilUji[$disk] = $s->diskSiap($disk)
            ? $s->uji($disk)
            : ['ok' => false, 'pesan' => 'Kredensial belum diisi.'];
    }

    public function bukaKredensial(string $disk, KredensialPenyimpanan $k): void
    {
        abort_unless(array_key_exists($disk, KredensialPenyimpanan::KOLOM), 404);
        $this->resetErrorBag();
        $this->ubah = $disk;
        $this->isian = $k->ringkasan($disk)['nilai'];
        if ($disk === 's3') {
            $this->isian['use_path_style_endpoint'] = (bool) ($this->isian['use_path_style_endpoint'] ?? false);
        }
    }

    public function simpanKredensial(KredensialPenyimpanan $k): void
    {
        $disk = $this->ubah;
        abort_unless($disk && array_key_exists($disk, KredensialPenyimpanan::KOLOM), 404);
        $tersimpan = $k->ringkasan($disk)['tersimpan'];
        $isian = $this->isian;

        $this->validate([
            'isian.endpoint' => ['nullable', 'url', 'max:255'],
            'isian.region' => ['required', 'string', 'max:50'],
            'isian.bucket' => ['required', 'string', 'max:100'],
            'isian.key' => ['required', 'string', 'max:200'],
            'isian.secret' => [$tersimpan['secret'] ? 'nullable' : 'required', 'string', 'max:200'],
            'isian.use_path_style_endpoint' => ['boolean'],
        ], [], ['isian.secret' => 'secret access key', 'isian.key' => 'access key ID']);

        $k->simpan($disk, $isian);
        unset($this->hasilUji[$disk]);
        $this->reset('ubah', 'isian');
        session()->flash('status', 'Kredensial disimpan terenkripsi. Jalankan "Uji koneksi" untuk memastikan.');
    }

    public function hapusKredensial(string $disk, KredensialPenyimpanan $k, PenyimpananBerkas $s): void
    {
        abort_unless(array_key_exists($disk, KredensialPenyimpanan::KOLOM), 404);
        if ($s->diskAktif() === $disk) {
            $this->addError('diskAktif', 'Pindahkan disk aktif ke disk lain sebelum menghapus kredensial ini.');

            return;
        }
        $k->hapus($disk);
        unset($this->hasilUji[$disk]);
        $this->reset('ubah', 'isian');
        session()->flash('status', 'Kredensial dari pengaturan dihapus. Disk ini kembali memakai isian .env (bila ada).');
    }

    // ---- Google Drive (banyak akun bergiliran) ----

    protected function akun(int $id): AkunDrive
    {
        return AkunDrive::findOrFail($id);
    }

    public function ujiAkun(int $id, LayananDrive $d): void
    {
        $this->hasilUji['akun'.$id] = $d->uji($this->akun($id));
    }

    public function cekKuota(int $id, LayananDrive $d): void
    {
        try {
            $d->cekKuota($this->akun($id));
            $this->hasilUji['akun'.$id] = ['ok' => true, 'pesan' => 'Kuota diperbarui.'];
        } catch (\Throwable $e) {
            $this->hasilUji['akun'.$id] = ['ok' => false, 'pesan' => Str::limit($e->getMessage(), 200)];
        }
    }

    public function giliran(int $id): void
    {
        $a = $this->akun($id);
        $a->update(['giliran' => ! $a->giliran]);
        LogSistem::catat('penyimpanan', 'drive_giliran', ($a->giliran ? 'Memasukkan ' : 'Mengeluarkan ').$a->email.($a->giliran ? ' ke' : ' dari').' giliran unggahan');
    }

    public function geser(int $id, int $arah): void
    {
        $daftar = AkunDrive::query()->orderBy('urutan')->orderBy('id')->get()->values();
        $i = $daftar->search(fn ($a) => $a->id === $id);
        $j = $i + ($arah < 0 ? -1 : 1);
        if ($i === false || ! isset($daftar[$j])) {
            return;
        }
        [$daftar[$i], $daftar[$j]] = [$daftar[$j], $daftar[$i]];
        foreach ($daftar as $n => $a) {
            $a->updateQuietly(['urutan' => $n + 1]);
        }
    }

    public function putuskan(int $id, LayananDrive $d): void
    {
        $a = $this->akun($id);
        if (! $d->bisaDiputus($a)) {
            $this->hasilUji['akun'.$id] = ['ok' => false, 'pesan' => 'Akun ini masih menyimpan berkas. Keluarkan dari giliran saja agar berkas lama tetap bisa dibuka.'];

            return;
        }
        $d->putuskan($a);
        session()->flash('status', 'Akun '.$a->email.' diputus.');
    }

    // ---- Cadangan database ----

    public string $sandiCadangan = '';

    public function simpanSandi(): void
    {
        $this->validate(['sandiCadangan' => ['required', 'string', 'min:8', 'max:100']], [], ['sandiCadangan' => 'sandi cadangan']);
        CadanganDatabase::aturSandi($this->sandiCadangan);
        $this->reset('sandiCadangan');
        session()->flash('status', 'Sandi cadangan disimpan. Simpan sandi ini di tempat aman: tanpa sandi, cadangan tidak bisa dibuka.');
    }

    public function hapusSandi(): void
    {
        CadanganDatabase::aturSandi(null);
        session()->flash('status', 'Sandi cadangan dihapus. Cadangan berikutnya tidak bersandi.');
    }

    public function cadangkan(CadanganDatabase $c): void
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);
        $hasil = $c->buat(false, auth()->user());
        session()->flash('status', $hasil->status === 'ok' ? 'Cadangan '.$hasil->nama.' dibuat.' : 'Cadangan gagal: '.$hasil->pesan);
    }

    public function render(PenyimpananBerkas $s, KredensialPenyimpanan $k, LayananDrive $drive)
    {
        $statistik = Berkas::query()->selectRaw('disk, count(*) as jumlah, coalesce(sum(ukuran),0) as total')->groupBy('disk')->get()->keyBy('disk');
        $kredensial = collect(KredensialPenyimpanan::KOLOM)->keys()
            ->mapWithKeys(fn ($d) => [$d => $k->ringkasan($d) + ['galat' => $k->galat($d), 'diuji' => $s->sudahDiuji($d)]])->all();

        return view('livewire.pengaturan.penyimpanan', [
            'disks' => $s->daftarDisk(),
            'statistik' => $statistik,
            'kredensial' => $kredensial,
            'kolom' => KredensialPenyimpanan::KOLOM,
            's3Terpasang' => class_exists(AwsS3V3Adapter::class),
            'drive' => $drive->ringkasan(),
            'klienAda' => KlienGoogle::ada(),
            'bisaPutus' => AkunDrive::all()->mapWithKeys(fn ($a) => [$a->id => $drive->bisaDiputus($a)])->all(),
            'cadangan' => Cadangan::query()->with('pembuat:id,name')->latest('id')->take(15)->get(),
            'adaSandi' => filled(CadanganDatabase::sandi()),
            'admin' => auth()->user()->hasRole('admin'),
        ]);
    }
}
