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
 * Persetujuan yang menunggu Koordinator Skripsi (jenisnya mengikuti RantaiPersetujuan saat permohonan dibuat).
 * Subkelas KoordinatorProdi\RekomendasiSidang: halaman yang sama untuk Koordinator Prodi.
 */
#[Title('ACC & perubahan')]
class Acc extends Component
{
    /** Peran pemutus yang dilayani halaman ini. */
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
            $p->status !== 'disetujui' => 'Disetujui. Diteruskan ke '.Persetujuan::PERAN[$p->persetujuan()->where('status', 'menunggu')->first()->peran].'.',
            $p->jenis === 'ganti_judul' => 'Disetujui. Judul baru berlaku; mahasiswa mulai lagi dari bimbingan proposal.',
            $p->jenis === 'pindah_jalur' => 'Disetujui. Jalur skripsi sudah dipindah.',
            $p->aturan()['ujian'] === null => 'Disetujui.',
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
        $dasar = PermohonanAcc::query()->with(['skripsi.mahasiswa', 'skripsi.pembimbingAktif.dosen', 'persetujuan.dosen', 'persetujuan.pemutus', 'berkas']);

        $rows = match ($this->tab) {
            'proses' => $dasar->belumGiliran($this->peranAkhir)->oldest()->get(),
            'selesai' => $dasar->whereHas('persetujuan', fn ($q) => $q->where('peran', $this->peranAkhir))
                ->where(fn ($q) => $q->where('status', '!=', 'menunggu')->orWhereHas('persetujuan', fn ($x) => $x->where('peran', $this->peranAkhir)->where('status', '!=', 'menunggu')))
                ->latest('selesai_at')->latest('id')->limit(100)->get(),
            default => $dasar->giliran($this->peranAkhir)->oldest()->get(),
        };

        return view('livewire.koordinator.acc', [
            'rows' => $rows,
            'peranAkhir' => $this->peranAkhir,
            'jumlahSiap' => PermohonanAcc::query()->giliran($this->peranAkhir)->count(),
        ]);
    }
}
