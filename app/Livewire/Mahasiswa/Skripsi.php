<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\Jalur;
use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PermohonanAcc;
use App\Models\ReviewJudul;
use App\Models\TawaranJudul;
use App\Services\BebanBimbingan;
use App\Services\KemiripanJudul;
use App\Services\LayananBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananPerubahan;
use App\Services\LayananTawaran;
use App\Services\PenyimpananBerkas;
use App\Services\RekomendasiDosen;
use App\Services\SyaratKbk;
use App\Support\BatasUnggah;
use App\Support\RantaiPersetujuan;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Pengajuan judul & pembimbing')]
class Skripsi extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public string $judul = '';

    public string $ringkasan = '';

    public string $kbk = '';

    public string $jalur = 'reguler';

    public ?int $usul_pu_id = null;

    public ?int $usul_pp_id = null;

    public string $alasan_usulan = '';

    public $proposal;

    /** Pengajuan dari judul tawaran dosen tempat mahasiswa terpilih. */
    #[Url]
    public ?int $dariTawaran = null;

    /** Form perubahan yang terbuka: ganti_judul | pindah_jalur | null. */
    public ?string $ubah = null;

    public string $judulBaru = '';

    public string $ringkasanBaru = '';

    public string $jalurBaru = '';

    public string $alasanUbah = '';

    public string $logUbah = 'baru';

    public $berkasUbah;

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(LayananTawaran $tawaran): void
    {
        $m = $this->mahasiswa();
        $t = $this->dariTawaran ? $tawaran->terpilihBelumDiajukan($m) : null;
        if ($t && $t->id === $this->dariTawaran) {
            $this->judul = $t->judul;
            $this->ringkasan = $t->deskripsi;
            $this->kbk = $t->kbk;
            $this->jalur = $t->jalur->value;
            $this->usul_pu_id = $t->dosen_id;
            $this->alasan_usulan = 'Judul tawaran dosen; saya terpilih sebagai peminat.';
            $this->form = true;
        } else {
            $this->dariTawaran = null;
        }
    }

    public function buka(LayananJudul $layanan): void
    {
        $m = $this->mahasiswa();
        $revisi = $m->pengajuanJudul()->where('status', StatusJudul::Revisi)->latest()->first();
        abort_if(! $revisi && $layanan->hambatan($m), 422);

        $sumber = $revisi ?? $m->pengajuanJudul()->latest()->first();
        $this->judul = $sumber->judul ?? '';
        $this->ringkasan = $sumber->ringkasan ?? '';
        $this->kbk = $sumber->kbk ?? ($m->kompre()->where('status', 'lulus')->latest()->value('kbk') ?? '');
        $this->jalur = $sumber?->jalur?->value ?? 'reguler';
        $this->usul_pu_id = $sumber?->usul_pu_id;
        $this->usul_pp_id = $sumber?->usul_pp_id;
        $this->alasan_usulan = (string) ($sumber->alasan_usulan ?? '');
        $this->form = true;
    }

    public function kirim(LayananJudul $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $m = $this->mahasiswa();
        $revisi = $m->pengajuanJudul()->where('status', StatusJudul::Revisi)->latest()->first();
        if (! $revisi && ($h = $layanan->hambatan($m))) {
            $this->addError('form', implode(' ', $h));

            return;
        }

        $maks = BatasUnggah::kb('proposal_judul');
        $d = $this->validate([
            'judul' => ['required', 'string', 'min:10', 'max:500'],
            'ringkasan' => ['required', 'string', 'min:30', 'max:3000'],
            'kbk' => ['required', Rule::in(pengaturan('kbk.daftar'))],
            'jalur' => ['required', Rule::enum(Jalur::class)],
            'usul_pu_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'usul_pp_id' => ['nullable', 'integer', 'exists:dosen,id', 'different:usul_pu_id'],
            'alasan_usulan' => ['nullable', 'string', 'max:500'],
            'proposal' => [$this->drafWajib($revisi) ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:'.$maks],
        ], ['usul_pp_id.different' => 'PU dan PP harus dosen yang berbeda.'], [
            'kbk' => 'KBK', 'usul_pu_id' => 'usulan PU', 'usul_pp_id' => 'usulan PP', 'alasan_usulan' => 'alasan usulan', 'proposal' => 'draf proposal',
        ]);

        $data = collect($d)->except('proposal')->map(fn ($v) => $v === '' ? null : $v)->all();
        $t = $this->dariTawaran ? app(LayananTawaran::class)->terpilihBelumDiajukan($m) : null;
        if ($t && $t->id === $this->dariTawaran) {
            $data['tawaran_judul_id'] = $t->id;
        }
        if ($this->proposal) {
            $data['proposal_id'] = $penyimpanan->simpan($this->proposal, 'judul/'.$m->nim, $m)->id;
        }
        $layanan->ajukan($m, $data, $revisi);

        $this->form = false;
        $this->reset('proposal', 'dariTawaran');
        session()->flash('status', 'Pengajuan judul terkirim ke Koordinator Skripsi.');
    }

    /** Draf proposal wajib (pengaturan) kecuali kiriman ulang yang sudah punya draf. */
    protected function drafWajib($revisi = null): bool
    {
        return config('simtama.draf_proposal_wajib', true) && pengaturan('judul.wajib_draf_proposal') && ! $revisi?->proposal_id;
    }

    public function bukaUbah(string $jenis): void
    {
        abort_unless(in_array($jenis, PermohonanAcc::PERUBAHAN, true), 404);
        $s = $this->mahasiswa()->skripsiAktif()->firstOrFail();
        $this->resetErrorBag();
        $this->reset('judulBaru', 'alasanUbah', 'berkasUbah', 'logUbah');
        $this->ringkasanBaru = (string) $s->ringkasan;
        $this->jalurBaru = $s->jalur === Jalur::Reguler ? Jalur::Publikasi->value : Jalur::Reguler->value;
        $this->ubah = $jenis;
    }

    public function kirimUbah(LayananPerubahan $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $s = $this->mahasiswa()->skripsiAktif()->firstOrFail();
        $maks = BatasUnggah::kb('perubahan');
        $judul = $this->ubah === 'ganti_judul';
        $this->validate($judul ? [
            'judulBaru' => ['required', 'string', 'min:10', 'max:500'],
            'ringkasanBaru' => ['required', 'string', 'min:30', 'max:3000'],
            'alasanUbah' => ['required', 'string', 'min:10', 'max:500'],
            'logUbah' => ['required', Rule::in(array_keys(LayananPerubahan::LOG))],
            'berkasUbah' => ['nullable', 'file', 'mimes:pdf', 'max:'.$maks],
        ] : [
            'jalurBaru' => ['required', Rule::enum(Jalur::class)],
            'alasanUbah' => ['required', 'string', 'min:10', 'max:500'],
            'berkasUbah' => [$this->jalurBaru === Jalur::Publikasi->value ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:'.$maks],
        ], [], ['judulBaru' => 'judul baru', 'ringkasanBaru' => 'ringkasan', 'alasanUbah' => 'alasan', 'jalurBaru' => 'jalur tujuan',
            'berkasUbah' => $judul ? 'draf proposal' : 'pernyataan komitmen (Lamp. 20)']);

        if ($h = $layanan->hambatan($s, $this->ubah)) {
            $this->addError('perubahan', implode(' ', $h));

            return;
        }
        $berkasId = $this->berkasUbah ? $penyimpanan->simpan($this->berkasUbah, 'perubahan/'.$s->mahasiswa->nim, $s)->id : null;
        $judul
            ? $layanan->ajukanJudul($s, ['judul' => $this->judulBaru, 'ringkasan' => $this->ringkasanBaru, 'alasan' => $this->alasanUbah, 'log' => $this->logUbah], $berkasId)
            : $layanan->ajukanJalur($s, Jalur::from($this->jalurBaru), $this->alasanUbah, $berkasId);

        $this->reset('ubah', 'judulBaru', 'alasanUbah', 'berkasUbah');
        session()->flash('status', 'Permohonan '.($judul ? 'perubahan judul' : 'pindah jalur').' terkirim. Disetujui '.RantaiPersetujuan::teks($judul ? 'ganti_judul' : 'pindah_jalur').'.');
    }

    /** Pakai dosen yang disarankan sebagai usulan PU/PP. */
    public function pakaiSaran(string $prop, int $id): void
    {
        abort_unless(in_array($prop, ['usul_pu_id', 'usul_pp_id'], true), 422);
        $this->{$prop} = $id;
        $lain = $prop === 'usul_pu_id' ? 'usul_pp_id' : 'usul_pu_id';
        if ($this->{$lain} === $id) {
            $this->{$lain} = null;
        }
    }

    /** Judul lain yang mirip dengan judul yang sedang diketik (pengajuan baru atau ganti judul). */
    protected function mirip(Mahasiswa $m): Collection
    {
        $teks = $this->form ? $this->judul : ($this->ubah === 'ganti_judul' ? $this->judulBaru : '');

        return mb_strlen(trim($teks)) >= 15 ? app(KemiripanJudul::class)->cari($teks, ['mahasiswa_id' => $m->id]) : collect();
    }

    public function render(LayananJudul $layanan, BebanBimbingan $beban)
    {
        $m = $this->mahasiswa();
        $skripsi = $m->skripsiAktif()->with('pembimbingAktif.dosen')->first();
        $perubahan = PermohonanAcc::query()->whereIn('jenis', PermohonanAcc::PERUBAHAN)->whereIn('skripsi_id', $m->skripsi()->select('id'))
            ->with(['persetujuan.dosen', 'persetujuan.pemutus', 'berkas'])->latest('id')->get();
        $pengajuan = $m->pengajuanJudul()->with(['usulPu', 'usulPp', 'proposal', 'pemutus'])->latest()->get();
        $terakhir = $pengajuan->first();

        $pilihanDosen = $this->form
            ? Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => [
                'id' => $d->id, 'nama' => $d->nama_lengkap, 'kbk' => $d->kbk, 'homebase' => $d->homebase,
                'pu' => $beban->alasanTidakBisa($d, 'pu'), 'pp' => $beban->alasanTidakBisa($d, 'pp'),
                'beban' => $beban->jumlah($d),
                'teks_pu' => $beban->teks($d, 'pu'), 'teks_pp' => $beban->teks($d, 'pp'),
            ])
            : collect();

        return view('livewire.mahasiswa.skripsi', [
            'm' => $m,
            'skripsi' => $skripsi,
            'pengajuan' => $pengajuan,
            'terakhir' => $terakhir,
            'hambatan' => $layanan->hambatan($m),
            'statusKbk' => app(SyaratKbk::class)->status($m),
            'periodeJudul' => $skripsi ? null : $layanan->periode(),
            'terpilih' => $skripsi ? null : app(LayananTawaran::class)->terpilihBelumDiajukan($m),
            'jumlahTawaran' => $skripsi ? 0 : TawaranJudul::query()->tampil()->count(),
            'bolehRevisi' => $terakhir?->status === StatusJudul::Revisi,
            'pilihanDosen' => $pilihanDosen,
            'logDisetujui' => $skripsi ? app(LayananBimbingan::class)->jumlahDisetujui($skripsi) : 0,
            'minLog' => $skripsi ? app(LayananBimbingan::class)->minLog($skripsi) : 0,
            'accStatus' => $skripsi ? (PermohonanAcc::STATUS[$skripsi->permohonanAcc()->whereNotIn('jenis', PermohonanAcc::PERUBAHAN)->latest()->value('status')][0] ?? null) : null,
            'maksMb' => BatasUnggah::mb('proposal_judul'),
            'drafWajib' => $this->drafWajib($terakhir?->status === StatusJudul::Revisi ? $terakhir : null),
            'berkasReview' => $terakhir?->status === StatusJudul::Revisi
                ? ReviewJudul::query()->where('pengajuan_judul_id', $terakhir->id)->where('putaran', ReviewJudul::query()->where('pengajuan_judul_id', $terakhir->id)->max('putaran'))
                    ->whereNotNull('berkas_id')->with('berkas')->get()->pluck('berkas')->filter()
                : collect(),
            'maksUbah' => BatasUnggah::mb('perubahan'),
            'perubahan' => $perubahan,
            'mirip' => $this->mirip($m),
            'saran' => $this->form && mb_strlen(trim($this->judul)) >= 15 ? [
                'pu' => app(RekomendasiDosen::class)->pembimbing($this->judul, $this->kbk ?: null, 'pu'),
                'pp' => app(RekomendasiDosen::class)->pembimbing($this->judul, $this->kbk ?: null, 'pp'),
            ] : ['pu' => collect(), 'pp' => collect()],
            'hambatanUbah' => $skripsi ? collect(PermohonanAcc::PERUBAHAN)->mapWithKeys(fn ($j) => [$j => app(LayananPerubahan::class)->hambatan($skripsi, $j)])->all() : [],
        ]);
    }
}
