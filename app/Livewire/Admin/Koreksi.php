<?php

namespace App\Livewire\Admin;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\StatusKompre;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\KomprePendaftaran;
use App\Models\LogAdmin;
use App\Models\LogSistem;
use App\Models\Mahasiswa;
use App\Models\Skripsi;
use App\Models\Ujian;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Koreksi data oleh admin: tahap/judul/jalur skripsi, status & hasil ujian, status & nilai Kompre.
 * Mengabaikan alur normal, jadi wajib alasan dan setiap perubahan dicatat (sebelum → sesudah) di log admin.
 */
#[Title('Koreksi data')]
class Koreksi extends Component
{
    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'm')]
    public ?int $mahasiswaId = null;

    /** Formulir yang terbuka: skripsi:{id} | ujian:{id} | kompre:{id} */
    public ?string $buka = null;

    public array $isian = [];

    public string $alasan = '';

    public function pilih(int $id): void
    {
        $this->mahasiswaId = $id;
        $this->tutup();
    }

    public function tutup(): void
    {
        $this->reset('buka', 'isian', 'alasan');
        $this->resetValidation();
    }

    public function ubah(string $jenis, int $id): void
    {
        $this->tutup();
        $this->buka = "{$jenis}:{$id}";
        $this->isian = match ($jenis) {
            'skripsi' => ($s = Skripsi::query()->findOrFail($id)) ? ['judul' => $s->judul, 'jalur' => $s->jalur->value, 'tahap' => $s->tahap->value, 'aktif' => (bool) $s->aktif] : [],
            'ujian' => ($u = Ujian::query()->findOrFail($id)) ? ['status' => $u->status->value, 'hasil' => $u->hasil?->value ?? '', 'jadwal' => $u->jadwal_mulai?->format('Y-m-d\TH:i') ?? '', 'ruang' => (string) $u->ruang] : [],
            'kompre' => ($k = KomprePendaftaran::query()->findOrFail($id)) ? ['status' => $k->status->value, 'nilai_klaster1' => (string) $k->nilai_klaster1, 'nilai_klaster2' => (string) $k->nilai_klaster2, 'nilai_akhir' => (string) $k->nilai_akhir] : [],
            default => abort(404),
        };
    }

    public function simpan(): void
    {
        [$jenis, $id] = explode(':', (string) $this->buka) + [null, null];
        $alasan = ['alasan' => ['required', 'string', 'min:10', 'max:255']];
        $nilai = ['nullable', 'numeric', 'between:0,100'];

        [$model, $aturan] = match ($jenis) {
            'skripsi' => [Skripsi::query()->findOrFail($id), [
                'isian.judul' => ['required', 'string', 'max:500'],
                'isian.jalur' => ['required', Rule::enum(Jalur::class)],
                'isian.tahap' => ['required', Rule::enum(TahapSkripsi::class)],
                'isian.aktif' => ['boolean'],
            ]],
            'ujian' => [Ujian::query()->findOrFail($id), [
                'isian.status' => ['required', Rule::enum(StatusUjian::class)],
                'isian.hasil' => ['nullable', Rule::enum(HasilUjian::class)],
                'isian.jadwal' => ['nullable', 'date'],
                'isian.ruang' => ['nullable', 'string', 'max:100'],
            ]],
            'kompre' => [KomprePendaftaran::query()->findOrFail($id), [
                'isian.status' => ['required', Rule::enum(StatusKompre::class)],
                'isian.nilai_klaster1' => $nilai, 'isian.nilai_klaster2' => $nilai, 'isian.nilai_akhir' => $nilai,
            ]],
            default => abort(404),
        };
        $this->validate($aturan + $alasan, [], ['alasan' => 'alasan koreksi']);

        $baru = match ($jenis) {
            'skripsi' => ['judul' => $this->isian['judul'], 'jalur' => $this->isian['jalur'], 'tahap' => $this->isian['tahap'], 'aktif' => (bool) ($this->isian['aktif'] ?? false)],
            'ujian' => ['status' => $this->isian['status'], 'hasil' => $this->isian['hasil'] ?: null, 'jadwal_mulai' => $this->isian['jadwal'] ?: null, 'ruang' => $this->isian['ruang'] ?: null],
            'kompre' => ['status' => $this->isian['status']] + collect(['nilai_klaster1', 'nilai_klaster2', 'nilai_akhir'])
                ->mapWithKeys(fn ($k) => [$k => ($this->isian[$k] ?? '') === '' ? null : $this->isian[$k]])->all(),
        };

        $sebelum = collect($baru)->mapWithKeys(fn ($v, $k) => [$k => $this->nilaiMentah($model->{$k})])->all();
        $model->fill($baru);
        $sesudah = collect($baru)->mapWithKeys(fn ($v, $k) => [$k => $this->nilaiMentah($model->{$k})])->all();
        $beda = array_keys(array_diff_assoc(array_map('strval', $sesudah), array_map('strval', $sebelum)));
        if ($beda === []) {
            $this->addError('alasan', 'Tidak ada data yang berubah.');

            return;
        }
        LogSistem::tanpa(fn () => $model->save()); // dicatat sekali sebagai koreksi admin

        LogAdmin::catat("koreksi_{$jenis}", $this->alasan, $model, [
            'sebelum' => array_intersect_key($sebelum, array_flip($beda)),
            'sesudah' => array_intersect_key($sesudah, array_flip($beda)),
        ]);
        $this->tutup();
        session()->flash('status', 'Koreksi disimpan dan dicatat di log sistem.');
    }

    private function nilaiMentah(mixed $v): mixed
    {
        return match (true) {
            $v instanceof \BackedEnum => $v->value,
            $v instanceof \DateTimeInterface => $v->format('Y-m-d H:i'),
            is_bool($v) => (int) $v,
            default => $v,
        };
    }

    public function render()
    {
        $hasil = $this->cari !== '' && ! $this->mahasiswaId
            ? Mahasiswa::query()->where(fn ($q) => $q->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%"))->orderBy('nim')->limit(12)->get()
            : collect();

        $m = $this->mahasiswaId ? Mahasiswa::query()->with([
            'skripsi' => fn ($q) => $q->with(['ujian.periode', 'pembimbingAktif.dosen'])->orderByDesc('id'),
            'kompre.periode',
        ])->find($this->mahasiswaId) : null;

        return view('livewire.admin.koreksi', [
            'hasil' => $hasil,
            'm' => $m,
            'log' => $m ? LogSistem::query()->where('modul', 'admin')->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('subjek_type', (new Skripsi)->getMorphClass())->whereIn('subjek_id', $m->skripsi->pluck('id')))
                ->orWhere(fn ($w) => $w->where('subjek_type', (new Ujian)->getMorphClass())->whereIn('subjek_id', $m->skripsi->flatMap->ujian->pluck('id')))
                ->orWhere(fn ($w) => $w->where('subjek_type', (new KomprePendaftaran)->getMorphClass())->whereIn('subjek_id', $m->kompre->pluck('id'))))
                ->latest('id')->limit(20)->get() : collect(),
        ]);
    }
}
