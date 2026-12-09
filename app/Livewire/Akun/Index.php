<?php

namespace App\Livewire\Akun;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Akun pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public string $peran = '';

    public ?int $editId = null;

    public bool $form = false;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public bool $is_active = true;

    /** @var list<string> */
    public array $roles = [];

    /** Sandi sementara yang baru dibuat; tampil sekali. */
    public ?string $sandiBaru = null;

    public ?string $sandiUntuk = null;

    public function updating($field): void
    {
        if (in_array($field, ['cari', 'peran'], true)) {
            $this->resetPage();
        }
    }

    protected function bolehKelolaAdmin(): bool
    {
        return auth()->user()->can(Izin::KelolaAkunAdmin->value);
    }

    /** Peran yang boleh diberikan oleh pengguna saat ini. */
    public function peranTersedia(): array
    {
        $opsi = Peran::options();
        if (! $this->bolehKelolaAdmin()) {
            unset($opsi[Peran::Admin->value]);
        }

        return $opsi;
    }

    public function baru(): void
    {
        $this->reset(['editId', 'name', 'username', 'email', 'phone', 'roles', 'sandiBaru']);
        $this->is_active = true;
        $this->form = true;
    }

    public function edit(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        $this->editId = $u->id;
        $this->name = $u->name;
        $this->username = $u->username;
        $this->email = $u->email;
        $this->phone = (string) $u->phone;
        $this->is_active = $u->is_active;
        $this->roles = $u->getRoleNames()->all();
        $this->sandiBaru = null;
        $this->form = true;
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($this->editId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($this->editId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys($this->peranTersedia()))],
        ], [], ['username' => 'NIM/NIP', 'roles' => 'peran']);

        if ($this->editId) {
            $u = User::query()->findOrFail($this->editId);
            $this->pastikanBolehUbah($u);
            if ($u->id === auth()->id() && ! $data['is_active']) {
                $this->addError('is_active', 'Anda tidak bisa menonaktifkan akun sendiri.');

                return;
            }
            $u->update(collect($data)->except('roles')->all() + ['email' => $data['email'] ?: null]);
            // Pertahankan peran admin bila pengubah bukan admin.
            $roles = $data['roles'];
            if (! $this->bolehKelolaAdmin() && $u->hasRole(Peran::Admin->value)) {
                $roles[] = Peran::Admin->value;
            }
            $u->syncRoles($roles);
            session()->flash('status', "Akun {$u->name} diperbarui.");
        } else {
            $sandi = $this->sandiAcak();
            $data['email'] = $data['email'] ?: null;
            $u = User::query()->create(collect($data)->except('roles')->all() + [
                'password' => $sandi,
                'must_change_password' => true,
            ]);
            $u->syncRoles($data['roles']);
            $this->sandiBaru = $sandi;
            $this->sandiUntuk = $u->username;
            session()->flash('status', "Akun {$u->name} dibuat.");
        }

        $this->form = false;
    }

    public function resetSandi(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        $sandi = $this->sandiAcak();
        $u->update(['password' => $sandi, 'must_change_password' => true]);
        $this->sandiBaru = $sandi;
        $this->sandiUntuk = $u->username;
    }

    public function toggleAktif(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        abort_if($u->id === auth()->id(), 422, 'Tidak bisa menonaktifkan akun sendiri.');
        $u->update(['is_active' => ! $u->is_active]);
    }

    protected function pastikanBolehUbah(User $u): void
    {
        abort_if($u->hasRole(Peran::Admin->value) && ! $this->bolehKelolaAdmin(), 403, 'Hanya admin yang dapat mengubah akun admin.');
    }

    protected function sandiAcak(): string
    {
        // Mudah dibacakan: tanpa karakter mirip (0/O, 1/l).
        return collect(str_split('abcdefghjkmnpqrstuvwxyz23456789'))->random(10)->join('');
    }

    public function render()
    {
        $users = User::query()->with('roles')
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$this->cari}%")
                ->orWhere('username', 'like', "%{$this->cari}%")
                ->orWhere('email', 'like', "%{$this->cari}%")))
            ->when($this->peran, fn ($q) => $q->role($this->peran))
            ->orderBy('name')->paginate(25);

        return view('livewire.akun.index', ['users' => $users]);
    }
}
