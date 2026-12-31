<?php

namespace App\Livewire\Koordinator;

use App\Enums\JenisUjian;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Services\LayananBimbingan;
use App\Services\LayananPerubahan;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pemutus akhir persetujuan berjenjang setelah PU dan PP menyetujui.
 * Koordinator Skripsi: ACC proposal, perubahan judul (Lamp. 24), pindah jalur. Subkelas KoordinatorProdi\RekomendasiSidang: rekomendasi sidang.
 */
#[Title('ACC & perubahan')]
class Acc extends Component
{
    /** Peran pemutus akhir yang dilayani halaman ini. */
    protected string $peranAkhir = 'koord';

    #[Url]
    public string $tab = 'menunggu';

    public ?int $tolakId = null;

    public string $catatan = '';

    public function putuskan(int $id, bool $setuju, LayananBimbingan $layanan): void
    {
        $this->resetErrorBag();
        $ps = Persetujuan::query()->where('peran', $this->peranAkhir)->findOrFail($id);
        $layanan->putuskanAcc($ps, auth()->user(), $setuju, $setuju ? null : $this->catatan);
        $this->reset('tolakId', 'catatan');
        $p = $ps->permohonan->refresh();
        $pesan = match (true) {
            ! $setuju => 'Permohonan dikembalikan.',
            $p->jenis === 'ganti_judul' => 'Disetujui. Judul baru berlaku; mahasiswa mulai lagi dari bimbingan proposal.',
            $p->jenis === 'pindah_jalur' => 'Disetujui. Jalur skripsi sudah dipindah.',
            default => 'Disetujui. Mahasiswa bisa mendaftar '.JenisUjian::from($p->aturan()['ujian'])->label().'.',
        };
        session()->flash('status', $pesan);
    }

    /** Ganti judul: Koordinator Skripsi menentukan log baru dari nol atau mengikuti log lama. */
    public function aturLog(int $id, string $log, LayananPerubahan $perubahan): void
    {
        $perubahan->aturLog(PermohonanAcc::query()->findOrFail($id), $log, auth()->user());
    }

    public function render()
    {
        $jenis = PermohonanAcc::jenisUntukAkhir($this->peranAkhir);
        $dasar = PermohonanAcc::query()->with(['skripsi.mahasiswa', 'skripsi.pembimbingAktif.dosen', 'persetujuan.dosen', 'persetujuan.pemutus', 'berkas'])->whereIn('jenis', $jenis);
        $siap = fn ($q) => $q->where('status', 'menunggu')->whereDoesntHave('persetujuan', fn ($p) => $p->whereIn('peran', ['pu', 'pp'])->where('status', '!=', 'setuju'));

        $rows = match ($this->tab) {
            'proses' => (clone $dasar)->where('status', 'menunggu')->whereHas('persetujuan', fn ($p) => $p->whereIn('peran', ['pu', 'pp'])->where('status', 'menunggu'))->oldest()->get(),
            'selesai' => (clone $dasar)->where('status', '!=', 'menunggu')->latest('selesai_at')->limit(100)->get(),
            default => $siap(clone $dasar)->oldest()->get(),
        };

        return view('livewire.koordinator.acc', [
            'rows' => $rows,
            'peranAkhir' => $this->peranAkhir,
            'jumlahSiap' => $siap(PermohonanAcc::query()->whereIn('jenis', $jenis))->count(),
        ]);
    }
}
