<?php

namespace App\Livewire\Koordinator;

use App\Enums\StatusUjian;
use App\Models\Dosen;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Services\LayananUjian;
use App\Services\RekomendasiDosen;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator Skripsi: menetapkan Ketua & Anggota Penguji untuk pendaftar yang lolos verifikasi. */
#[Title('Penetapan penguji')]
class Penguji extends Component
{
    #[Url]
    public string $tab = 'perlu';

    public ?int $pilihId = null;

    public ?int $ketuaId = null;

    public ?int $anggotaId = null;

    public function pilih(int $id): void
    {
        $u = Ujian::query()->with('dosen')->findOrFail($id);
        $this->resetValidation();
        $this->pilihId = $id;
        $this->ketuaId = $u->penguji('ketua')?->dosen_id;
        $this->anggotaId = $u->penguji('anggota')?->dosen_id;
    }

    /** Pakai dosen yang disarankan. */
    public function pakaiSaran(string $prop, int $id): void
    {
        abort_unless(in_array($prop, ['ketuaId', 'anggotaId'], true), 422);
        $this->{$prop} = $id;
        $lain = $prop === 'ketuaId' ? 'anggotaId' : 'ketuaId';
        if ($this->{$lain} === $id) {
            $this->{$lain} = null;
        }
    }

    public function simpan(LayananUjian $layanan): void
    {
        $this->validate(['ketuaId' => ['required', 'exists:dosen,id'], 'anggotaId' => ['required', 'exists:dosen,id']], [], ['ketuaId' => 'ketua penguji', 'anggotaId' => 'anggota penguji']);
        $u = Ujian::query()->with(['dosen', 'skripsi.mahasiswa'])->findOrFail($this->pilihId);
        $layanan->tetapkanPenguji($u, Dosen::findOrFail($this->ketuaId), Dosen::findOrFail($this->anggotaId), auth()->user());
        $this->reset('pilihId', 'ketuaId', 'anggotaId');
        session()->flash('status', 'Penguji ditetapkan untuk '.$u->skripsi->mahasiswa->nama.'.');
    }

    public function render(LayananUjian $layanan)
    {
        $status = $this->tab === 'perlu' ? [StatusUjian::Terverifikasi] : [StatusUjian::PengujiDitetapkan, StatusUjian::Dijadwalkan];
        $rows = Ujian::query()->whereIn('status', $status)->with(['skripsi.mahasiswa', 'dosen.dosen', 'periode'])->oldest('diverifikasi_at')->get();
        $terpilih = $this->pilihId ? Ujian::query()->with(['skripsi.mahasiswa', 'dosen.dosen'])->find($this->pilihId) : null;

        // Beban menguji: jumlah ujian berjalan sebagai ketua/anggota.
        $beban = UjianDosen::query()->whereIn('peran', ['ketua', 'anggota'])
            ->whereHas('ujian', fn ($q) => $q->whereIn('status', StatusUjian::berjalanSemua()))
            ->selectRaw('dosen_id, count(*) as n')->groupBy('dosen_id')->pluck('n', 'dosen_id');

        $dosen = Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get();
        $opsi = fn (string $peran) => $terpilih ? $dosen->map(fn ($d) => [
            'd' => $d, 'alasan' => $layanan->alasanPenguji($terpilih, $d, $peran), 'beban' => (int) ($beban[$d->id] ?? 0),
        ]) : collect();

        return view('livewire.koordinator.penguji', [
            'rows' => $rows,
            'terpilih' => $terpilih,
            'saran' => $terpilih ? [
                'ketua' => app(RekomendasiDosen::class)->penguji($terpilih, 'ketua'),
                'anggota' => app(RekomendasiDosen::class)->penguji($terpilih, 'anggota'),
            ] : null,
            'opsiKetua' => $opsi('ketua'),
            'opsiAnggota' => $opsi('anggota'),
            'jumlahPerlu' => Ujian::query()->where('status', StatusUjian::Terverifikasi)->count(),
        ]);
    }
}
