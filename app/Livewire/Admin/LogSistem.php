<?php

namespace App\Livewire\Admin;

use App\Models\LogSistem as Log;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Log sistem: semua kejadian dalam satu jendela, bisa dicari & difilter, tanpa ubah/hapus. */
#[Title('Log sistem')]
class LogSistem extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $modul = '';

    #[Url]
    public string $aksi = '';

    #[Url]
    public string $peran = '';

    #[Url]
    public string $pelaku = '';

    #[Url]
    public string $objek = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    public ?int $buka = null;

    public ?array $keutuhan = null;

    public function updating(string $nama): void
    {
        if (in_array($nama, ['q', 'modul', 'aksi', 'peran', 'pelaku', 'objek', 'dari', 'sampai'], true)) {
            $this->resetPage();
        }
    }

    public function reset_filter(): void
    {
        $this->reset('q', 'modul', 'aksi', 'peran', 'pelaku', 'objek', 'dari', 'sampai');
        $this->resetPage();
    }

    public function alih(int $id): void
    {
        $this->buka = $this->buka === $id ? null : $id;
    }

    public function cekKeutuhan(): void
    {
        $this->keutuhan = Log::cekKeutuhan();
    }

    /** Dipakai halaman & CSV. */
    public static function saring(array $f): Builder
    {
        $q = Log::query();
        if ($t = trim($f['q'] ?? '')) {
            $q->where(function ($w) use ($t) {
                $w->where('keterangan', 'like', "%$t%")->orWhere('pelaku_nama', 'like', "%$t%")->orWhere('subjek_label', 'like', "%$t%")
                    ->orWhere('ip', $t);
                if (ctype_digit($t)) {
                    $w->orWhere('subjek_id', (int) $t)->orWhere('id', (int) $t);
                }
            });
        }
        foreach (['modul', 'aksi'] as $k) {
            if (filled($f[$k] ?? '')) {
                $q->where($k, $f[$k]);
            }
        }
        if (filled($f['peran'] ?? '')) {
            $q->where('peran', 'like', '%'.$f['peran'].'%');
        }
        if (filled($f['pelaku'] ?? '')) {
            $f['pelaku'] === 'sistem' ? $q->whereNull('user_id') : $q->where('pelaku_nama', 'like', '%'.$f['pelaku'].'%');
        }
        if (filled($f['objek'] ?? '')) {
            $q->where('subjek_type', $f['objek']);
        }
        if (filled($f['dari'] ?? '')) {
            $q->where('created_at', '>=', $f['dari'].' 00:00:00');
        }
        if (filled($f['sampai'] ?? '')) {
            $q->where('created_at', '<=', $f['sampai'].' 23:59:59');
        }

        return $q->latest('id');
    }

    public function filter(): array
    {
        return array_filter(['q' => $this->q, 'modul' => $this->modul, 'aksi' => $this->aksi, 'peran' => $this->peran, 'pelaku' => $this->pelaku, 'objek' => $this->objek, 'dari' => $this->dari, 'sampai' => $this->sampai]);
    }

    public function render()
    {
        $this->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return view('livewire.admin.log-sistem', [
            'log' => self::saring($this->filter())->paginate(40),
            'objekList' => Log::query()->whereNotNull('subjek_type')->distinct()->orderBy('subjek_type')->pluck('subjek_type'),
            'arsip' => collect(Storage::disk('local')->files('arsip-log'))->sortDesc()->values(),
        ]);
    }
}
