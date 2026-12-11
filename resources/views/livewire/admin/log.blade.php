<div class="flex flex-col gap-3">
    <div class="flex flex-wrap gap-2 items-center">
        <select wire:model.live="aksi" class="field !w-auto min-w-[200px]">
            <option value="">Semua tindakan</option>
            @foreach (\App\Models\LogAdmin::AKSI as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
        </select>
        <a href="{{ route('admin.koreksi') }}" wire:navigate class="btn btn-ghost sm:ml-auto"><x-ikon n="pencil" size="15" />Koreksi data</a>
    </div>
    <section class="card">
        @if ($log->isEmpty())
            <x-kosong ikon="clock" judul="Belum ada catatan" pesan="Tindakan admin (masuk sebagai pengguna, koreksi data) akan tercatat di sini." />
        @else
            @include('livewire.admin.partials.daftar-log', ['log' => $log])
            <div class="mt-3">{{ $log->links() }}</div>
        @endif
    </section>
</div>
