<?php

namespace App\Livewire\Pengaturan;

use App\Models\Berkas;
use App\Services\PenyimpananBerkas;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Penyimpanan berkas')]
class Penyimpanan extends Component
{
    use WithFileUploads;

    public string $diskAktif = '';

    public int $maksMb = 20;

    /** @var array<string, array{ok: bool, pesan: string}> */
    public array $hasilUji = [];

    /** Disk yang sedang diubah kredensialnya. */
    public ?string $ubah = null;

    /** Isian kredensial; kolom rahasia selalu mulai kosong (tidak pernah dikirim ke browser). */
    public array $isian = [];

    /** Berkas JSON service account Google. */
    public $berkasSa = null;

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
        session()->flash('status', 'Pengaturan penyimpanan disimpan. Unggahan baru masuk ke disk yang dipilih; berkas lama tetap di disk asalnya.');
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
        $this->reset('berkasSa');
        $this->ubah = $disk;
        $this->isian = $k->ringkasan($disk)['nilai'];
        if ($disk === 'gdrive' && blank($this->isian['folder'] ?? null)) {
            $this->isian['folder'] = config('filesystems.disks.gdrive.folder') ?: 'SIMTAMA';
        }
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

        if ($disk === 'gdrive') {
            $this->validate([
                'berkasSa' => ['nullable', 'file', 'max:64'],
                'isian.sharedDriveId' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
                'isian.folder' => ['nullable', 'string', 'max:100'],
                'isian.clientId' => ['nullable', 'string', 'max:200'],
            ], [], ['berkasSa' => 'berkas JSON', 'isian.sharedDriveId' => 'ID Shared Drive']);

            if ($this->berkasSa) {
                $json = json_decode((string) file_get_contents($this->berkasSa->getRealPath()), true);
                if (! is_array($json) || ($json['type'] ?? null) !== 'service_account' || empty($json['client_email']) || empty($json['private_key'])) {
                    throw ValidationException::withMessages(['berkasSa' => 'Bukan berkas kunci service account Google yang valid.']);
                }
                $isian['serviceAccountJson'] = $json;
            }

            $adaSa = isset($isian['serviceAccountJson']) || $tersimpan['serviceAccountJson'];
            $adaOauth = filled($isian['refreshToken'] ?? null) || $tersimpan['refreshToken'];
            if (! $adaSa && ! $adaOauth) {
                throw ValidationException::withMessages(['berkasSa' => 'Unggah berkas JSON service account (atau isi OAuth di bagian lanjutan).']);
            }
            if ($adaSa && blank($isian['sharedDriveId'] ?? null)) {
                throw ValidationException::withMessages(['isian.sharedDriveId' => 'Service account wajib memakai Shared Drive (tidak punya kuota sendiri).']);
            }
        } else {
            $this->validate([
                'isian.endpoint' => ['nullable', 'url', 'max:255'],
                'isian.region' => ['required', 'string', 'max:50'],
                'isian.bucket' => ['required', 'string', 'max:100'],
                'isian.key' => ['required', 'string', 'max:200'],
                'isian.secret' => [$tersimpan['secret'] ? 'nullable' : 'required', 'string', 'max:200'],
                'isian.use_path_style_endpoint' => ['boolean'],
            ], [], ['isian.secret' => 'secret access key', 'isian.key' => 'access key ID']);
        }

        $k->simpan($disk, $isian);
        unset($this->hasilUji[$disk]);
        $this->reset('ubah', 'isian', 'berkasSa');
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
        $this->reset('ubah', 'isian', 'berkasSa');
        session()->flash('status', 'Kredensial dari pengaturan dihapus. Disk ini kembali memakai isian .env (bila ada).');
    }

    public function render(PenyimpananBerkas $s, KredensialPenyimpanan $k)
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
        ]);
    }
}
