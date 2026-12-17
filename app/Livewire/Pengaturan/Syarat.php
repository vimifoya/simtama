<?php

namespace App\Livewire\Pengaturan;

use App\Enums\JenisUjian;
use App\Models\Persyaratan;
use App\Models\UjianBerkas;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use App\Support\Pengaturan;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Prodi mengatur syarat berkas per jenis ujian & jalur, plus aturan seminar (ruang, durasi, audiens). */
#[Title('Syarat & aturan seminar')]
class Syarat extends Component
{
    use WithFileUploads;

    #[Url]
    public string $jenis = 'sempro';

    public bool $form = false;

    public ?int $editId = null;

    public string $nama = '';

    public string $keterangan = '';

    public string $jalur = '';

    public bool $wajib = true;

    public bool $ttdBasah = false;

    /** Hanya wajib bila lewat batas waktu antar-tahap. */
    public bool $lewatBatas = false;

    /** Berkas sama di Sempro/Semhas/Sidang: cukup diunggah sekali (persyaratan.kunci). */
    public bool $sekali = false;

    public string $tipe = 'pdf';

    public $maksMb = '';

    public $template;

    // Aturan seminar
    public string $ruang = '';

    public int $durasi = 120;

    public int $minAudiens = 15;

    public int $sksSempro = 132;

    public int $naskahHari = 3;

    public int $sksSemhas = 138;

    public int $sksSidang = 138;

    public int $maksSemhas = 12;

    public int $maksSidang = 3;

    public int $toefl = 430;

    public $turnitin = 20;

    public bool $qrAudiens = false;

    public int $pubMin = 3;

    public int $pubMaks = 6;

    public int $kuorum = 3;

    public const KUNCI_ATURAN = ['ujian.ruang', 'ujian.durasi_menit', 'ujian.min_audiens', 'sempro.sks_min', 'ujian.naskah_hari', 'semhas.sks_min', 'sidang.sks_min',
        'semhas.maks_bulan', 'sidang.maks_bulan', 'sidang.publikasi_min_bulan', 'sidang.publikasi_maks_bulan', 'ujian.kuorum_luring',
        'sidang.toefl_min', 'sidang.turnitin_maks', 'ujian.qr_audiens', 'ujian.qr_detik'];

    public int $qrDetik = 30;

    public function mount(Pengaturan $p): void
    {
        $this->ruang = implode("\n", (array) $p->get('ujian.ruang'));
        $this->durasi = (int) $p->get('ujian.durasi_menit');
        $this->minAudiens = (int) $p->get('ujian.min_audiens');
        $this->sksSempro = (int) $p->get('sempro.sks_min');
        $this->naskahHari = (int) $p->get('ujian.naskah_hari');
        $this->sksSemhas = (int) $p->get('semhas.sks_min');
        $this->sksSidang = (int) $p->get('sidang.sks_min');
        $this->maksSemhas = (int) $p->get('semhas.maks_bulan');
        $this->maksSidang = (int) $p->get('sidang.maks_bulan');
        $this->toefl = (int) $p->get('sidang.toefl_min');
        $this->turnitin = (float) $p->get('sidang.turnitin_maks');
        $this->qrAudiens = (bool) $p->get('ujian.qr_audiens');
        $this->qrDetik = (int) $p->get('ujian.qr_detik');
        $this->pubMin = (int) $p->get('sidang.publikasi_min_bulan');
        $this->pubMaks = (int) $p->get('sidang.publikasi_maks_bulan');
        $this->kuorum = (int) $p->get('ujian.kuorum_luring');
    }

    public function kembalikanAturan(Pengaturan $p): void
    {
        $p->kembalikan(self::KUNCI_ATURAN);
        $this->resetValidation();
        $this->mount($p);
        session()->flash('status', 'Aturan seminar dikembalikan ke bawaan.');
    }

    /** Tab: jenis ujian + administrasi akhir. @return array<string, string> */
    public static function jenisList(): array
    {
        return collect(JenisUjian::cases())->mapWithKeys(fn ($j) => [$j->value => $j->label()])->all() + ['akhir' => 'Administrasi akhir'];
    }

    public function baru(): void
    {
        $this->reset('editId', 'nama', 'keterangan', 'jalur', 'ttdBasah', 'lewatBatas', 'sekali', 'maksMb', 'template');
        $this->wajib = true;
        $this->tipe = 'pdf';
        $this->resetValidation();
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        $p = Persyaratan::query()->findOrFail($id);
        $this->resetValidation();
        $this->editId = $p->id;
        $this->nama = $p->nama;
        $this->keterangan = (string) $p->keterangan;
        $this->jalur = (string) $p->jalur;
        $this->wajib = $p->wajib;
        $this->ttdBasah = $p->ttd_basah;
        $this->lewatBatas = $p->kondisi === 'lewat_batas';
        $this->sekali = filled($p->kunci);
        $this->tipe = $p->tipe;
        $this->maksMb = $p->maks_mb ?? '';
        $this->template = null;
        $this->form = true;
    }

    public function simpan(PenyimpananBerkas $penyimpanan): void
    {
        abort_unless(array_key_exists($this->jenis, self::jenisList()), 422);
        $d = $this->validate([
            'nama' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'jalur' => ['nullable', Rule::in(['', 'reguler', 'publikasi'])],
            'tipe' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(\s*,\s*[a-z0-9]+)*$/i'],
            'maksMb' => ['nullable', 'integer', 'between:1,2000'],
            'template' => ['nullable', 'file', 'max:'.BatasUnggah::kb('template_syarat')],
        ], ['tipe.regex' => 'Tulis ekstensi dipisah koma, mis. pdf, docx.'], ['tipe' => 'jenis berkas', 'maksMb' => 'ukuran maksimum']);

        $data = [
            'untuk' => $this->jenis, 'nama' => $d['nama'], 'keterangan' => $d['keterangan'] ?: null, 'jalur' => $d['jalur'] ?: null,
            'wajib' => $this->wajib, 'ttd_basah' => $this->ttdBasah,
            'kondisi' => $this->lewatBatas && in_array($this->jenis, ['semhas', 'sidang'], true) ? 'lewat_batas' : null, 'tipe' => strtolower(preg_replace('/\s+/', '', $d['tipe'])),
            'maks_mb' => $this->maksMb === '' ? null : (int) $this->maksMb,
        ];
        $p = $this->editId ? Persyaratan::query()->findOrFail($this->editId) : new Persyaratan(['urutan' => (int) Persyaratan::query()->where('untuk', $this->jenis)->max('urutan') + 10]);
        $data['kunci'] = $this->sekali && $this->jenis !== 'akhir'
            ? ($p->kunci ?: Persyaratan::query()->where('nama', $d['nama'])->whereNotNull('kunci')->value('kunci') ?: Str::slug($d['nama']))
            : null;
        $p->forceFill($data)->save(); // forceFill: daftar kolom guarded bisa ter-cache sebelum kolom kunci ada (migrasi + seeder satu proses)
        if ($this->template) {
            $lama = $p->template;
            $p->update(['template_id' => $penyimpanan->simpan($this->template, 'templat', $p)->id]);
            if ($lama) {
                $penyimpanan->hapus($lama);
            }
        }

        $this->form = false;
        session()->flash('status', 'Syarat disimpan.');
    }

    public function geser(int $id, int $arah): void
    {
        $semua = Persyaratan::query()->where('untuk', $this->jenis)->orderBy('urutan')->orderBy('id')->get()->values();
        $i = $semua->search(fn ($p) => $p->id === $id);
        $j = $i + $arah;
        if ($i === false || $j < 0 || $j >= $semua->count()) {
            return;
        }
        $urut = $semua->pluck('id')->all();
        [$urut[$i], $urut[$j]] = [$urut[$j], $urut[$i]];
        foreach ($urut as $n => $pid) {
            Persyaratan::query()->whereKey($pid)->update(['urutan' => ($n + 1) * 10]);
        }
    }

    public function alihAktif(int $id): void
    {
        $p = Persyaratan::query()->findOrFail($id);
        $p->update(['aktif' => ! $p->aktif]);
    }

    public function hapus(int $id, PenyimpananBerkas $penyimpanan): void
    {
        $p = Persyaratan::query()->findOrFail($id);
        if (UjianBerkas::query()->where('persyaratan_id', $id)->exists()) {
            $p->update(['aktif' => false]);
            session()->flash('status', 'Syarat sudah dipakai pendaftar, jadi dinonaktifkan (riwayat tetap utuh).');

            return;
        }
        if ($p->template) {
            $penyimpanan->hapus($p->template);
        }
        $p->delete();
    }

    public function simpanAturan(Pengaturan $p): void
    {
        $this->validate([
            'ruang' => ['required', 'string', 'max:2000'],
            'durasi' => ['required', 'integer', 'between:30,480'],
            'minAudiens' => ['required', 'integer', 'between:0,100'],
            'sksSempro' => ['required', 'integer', 'between:0,200'],
            'naskahHari' => ['required', 'integer', 'between:0,14'],
            'sksSemhas' => ['required', 'integer', 'between:0,200'],
            'sksSidang' => ['required', 'integer', 'between:0,200'],
            'maksSemhas' => ['required', 'integer', 'between:1,60'],
            'maksSidang' => ['required', 'integer', 'between:1,60'],
            'toefl' => ['required', 'integer', 'between:0,700'],
            'turnitin' => ['required', 'numeric', 'between:0,100'],
            'qrDetik' => ['required', 'integer', 'between:10,300'],
            'pubMin' => ['required', 'integer', 'between:0,60'],
            'pubMaks' => ['required', 'integer', 'between:1,60', 'gte:pubMin'],
            'kuorum' => ['required', 'integer', 'between:1,4'],
        ], [], ['minAudiens' => 'minimal audiens', 'sksSempro' => 'SKS minimal', 'sksSemhas' => 'SKS minimal', 'sksSidang' => 'SKS minimal', 'naskahHari' => 'batas naskah', 'maksSemhas' => 'batas bulan', 'maksSidang' => 'batas bulan', 'pubMin' => 'batas minimal', 'pubMaks' => 'batas maksimal', 'kuorum' => 'kuorum']);
        $p->set([
            'ujian.ruang' => collect(preg_split('/\R/', $this->ruang))->map(fn ($r) => trim($r))->filter()->unique()->values()->all(),
            'ujian.durasi_menit' => $this->durasi,
            'ujian.min_audiens' => $this->minAudiens,
            'sempro.sks_min' => $this->sksSempro,
            'ujian.naskah_hari' => $this->naskahHari,
            'semhas.sks_min' => $this->sksSemhas,
            'sidang.sks_min' => $this->sksSidang,
            'semhas.maks_bulan' => $this->maksSemhas,
            'sidang.maks_bulan' => $this->maksSidang,
            'sidang.toefl_min' => $this->toefl,
            'sidang.turnitin_maks' => (float) $this->turnitin,
            'ujian.qr_audiens' => $this->qrAudiens,
            'ujian.qr_detik' => $this->qrDetik,
            'sidang.publikasi_min_bulan' => $this->pubMin,
            'sidang.publikasi_maks_bulan' => $this->pubMaks,
            'ujian.kuorum_luring' => $this->kuorum,
        ]);
        session()->flash('status', 'Aturan seminar disimpan.');
    }

    public function render()
    {
        return view('livewire.pengaturan.syarat', [
            'daftar' => Persyaratan::query()->where('untuk', $this->jenis)->with('template')->orderBy('urutan')->orderBy('id')->get(),
            'jenisList' => self::jenisList(),
        ]);
    }
}
