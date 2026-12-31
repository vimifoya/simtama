<?php

namespace App\Livewire\Admin;

use App\Enums\Peran;
use App\Models\LaporanMasalah as Laporan;
use App\Models\LogSistem;
use App\Services\LayananLaporanMasalah;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Admin: laporan masalah sistem dari pengguna + galat server yang tercatat otomatis. */
#[Title('Laporan masalah')]
class LaporanMasalah extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'masuk'; // masuk | otomatis | arsip

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $jenis = '';

    #[Url(except: '')]
    public string $peran = '';

    #[Url(except: '')]
    public string $q = '';

    #[Url]
    public ?int $buka = null;

    public string $tanggapan = '';

    public string $statusBaru = '';

    public string $prioritasBaru = '';

    public string $gabungKe = '';

    public function mount(LayananLaporanMasalah $l): void
    {
        if ($this->buka) {
            $this->bukaLaporan($this->buka, $l);
        }
    }

    public function updating(string $nama): void
    {
        if (in_array($nama, ['tab', 'status', 'jenis', 'peran', 'q'], true)) {
            $this->resetPage();
        }
    }

    public function bukaLaporan(int $id, LayananLaporanMasalah $l): void
    {
        $lap = Laporan::query()->find($id);
        if (! $lap) {
            $this->buka = null;

            return;
        }
        $l->dilihat($lap);
        $this->buka = $lap->id;
        $this->statusBaru = $lap->fresh()->status;
        $this->prioritasBaru = $lap->prioritas;
        $this->reset('tanggapan', 'gabungKe');
        $this->resetErrorBag();
    }

    public function tutup(): void
    {
        $this->reset('buka', 'tanggapan', 'gabungKe');
    }

    public function kirim(LayananLaporanMasalah $l): void
    {
        $this->validate(['tanggapan' => ['nullable', 'string', 'max:3000']]);
        $lap = Laporan::query()->findOrFail($this->buka);
        try {
            $l->tanggapi($lap, auth()->user(), $this->tanggapan, $this->statusBaru ?: null, $this->prioritasBaru ?: null);
        } catch (ValidationException $e) {
            $this->addError('tanggapan', $e->validator->errors()->first());

            return;
        }
        $this->reset('tanggapan');
        session()->flash('status', 'Tanggapan tersimpan'.($lap->pelapor ? ' dan pelapor dikabari.' : '.'));
    }

    public function gabung(LayananLaporanMasalah $l): void
    {
        $nomor = strtoupper(trim(ltrim($this->gabungKe, '#')));
        $induk = Laporan::query()->where('nomor', $nomor)->orWhere('id', ctype_digit($nomor) ? (int) $nomor : 0)->first();
        if (! $induk) {
            $this->addError('gabung', 'Nomor laporan tidak ditemukan.');

            return;
        }
        try {
            $l->gabung(Laporan::query()->findOrFail($this->buka), $induk, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('gabung', $e->validator->errors()->first());

            return;
        }
        $this->reset('gabungKe');
        session()->flash('status', 'Laporan digabung ke '.$induk->label().'.');
    }

    public function render()
    {
        $q = Laporan::query()->with(['pelapor', 'induk'])->withCount('anak');
        match ($this->tab) {
            'otomatis' => $q->where('otomatis', true)->whereNotIn('status', ['ditutup', 'tidak_bisa_diulang']),
            'arsip' => $q->where(fn ($w) => $w->whereIn('status', ['ditutup', 'tidak_bisa_diulang'])->orWhereNotNull('induk_id')),
            default => $q->where('otomatis', false)->whereNull('induk_id')->whereNotIn('status', ['ditutup', 'tidak_bisa_diulang']),
        };
        $this->status !== '' && $q->where('status', $this->status);
        $this->jenis !== '' && $q->where('jenis', $this->jenis);
        $this->peran !== '' && $q->where('peran', $this->peran);
        if (($t = trim($this->q)) !== '') {
            $q->where(fn ($w) => $w->where('isi', 'like', "%$t%")->orWhere('nomor', 'like', '%'.ltrim($t, '#').'%')
                ->orWhereHas('pelapor', fn ($p) => $p->where('name', 'like', "%$t%")->orWhere('username', 'like', "%$t%")));
        }
        $q->orderByRaw("case status when 'baru' then 0 when 'diproses' then 1 when 'dilihat' then 2 when 'menunggu_info' then 3 else 4 end")
            ->orderByRaw("case prioritas when 'darurat' then 0 when 'tinggi' then 1 when 'sedang' then 2 else 3 end")->latest('terakhir_at');

        $d = $this->buka ? Laporan::query()->with(['pelapor', 'tanggapan.pengirim', 'induk', 'anak.pelapor'])->find($this->buka) : null;
        $sekitar = $d ? ($d->otomatis ? $d->terakhir_at : $d->created_at) : null;

        return view('livewire.admin.laporan-masalah', [
            'daftar' => $q->paginate(20),
            'd' => $d,
            'logSekitar' => $d && $d->user_id ? LogSistem::query()->where('user_id', $d->user_id)->whereBetween('created_at', [$sekitar->copy()->subMinutes(10), $sekitar->copy()->addMinutes(10)])->latest('id')->limit(30)->get() : collect(),
            'galatSekitar' => $d ? LayananLaporanMasalah::galatSekitar($sekitar) : [],
            'jumlah' => [
                'masuk' => Laporan::query()->where('otomatis', false)->whereNull('induk_id')->whereNotIn('status', ['ditutup', 'tidak_bisa_diulang'])->count(),
                'otomatis' => Laporan::query()->where('otomatis', true)->whereNotIn('status', ['ditutup', 'tidak_bisa_diulang'])->count(),
            ],
            'daftarJenis' => LayananLaporanMasalah::jenis(),
            'daftarPeran' => collect(Peran::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])->all(),
        ]);
    }
}
