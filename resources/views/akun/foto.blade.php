<x-app-layout>
    <x-slot name="title">Foto akun · {{ $target->name }}</x-slot>
    <div class="max-w-xl flex flex-col gap-3">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('akun.index') }}" class="text-[13px] text-slate-500 hover:text-navy inline-flex items-center gap-1"><x-ikon n="arrow-left" size="14" />Kembali</a>
        <section class="card">
            <div class="flex items-center gap-3 pb-3 mb-3 border-b border-slate-100">
                <x-avatar :user="$target" :size="12" />
                <div class="min-w-0">
                    <div class="font-bold text-slate-800 truncate">{{ $target->name }}</div>
                    <div class="text-[12.5px] text-slate-500 font-mono">{{ $target->username }}</div>
                    <div class="flex flex-wrap gap-1 mt-1">@foreach ($target->getRoleNames() as $r)<span class="chip chip-info">{{ \App\Enums\Peran::from($r)->label() }}</span>@endforeach</div>
                </div>
            </div>
            <form method="post" action="{{ route('akun.foto.simpan', $target) }}" class="space-y-3">
                @csrf
                <x-unggah-foto wajib :url="$target->fotoUrl()" :label="$wajib ? 'Foto profil (wajib untuk mahasiswa)' : 'Foto profil'" />
                <div class="flex items-center justify-end gap-2 pt-1">
                    @if ($target->foto_id)
                        <button type="submit" form="hapus-foto" class="btn btn-ghost text-rose-600">Hapus foto</button>
                    @endif
                    <button class="btn">Simpan foto</button>
                </div>
            </form>
            <form id="hapus-foto" method="post" action="{{ route('akun.foto.hapus', $target) }}" onsubmit="return confirm('Hapus foto {{ $target->name }}?')">@csrf @method('delete')</form>
            <p class="muted text-[12px] mt-3">Foto dikompres otomatis. Perubahan tercatat di log admin.@if ($wajib) Bila dihapus, mahasiswa diminta mengunggah ulang saat masuk.@endif</p>
        </section>
    </div>
</x-app-layout>
