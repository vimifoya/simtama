@props(['daftar'])
@if ($daftar)
    <div class="card !py-3 bg-amber-50 !ring-amber-200 animate-muncul" role="alert">
        <div class="flex items-start gap-2.5">
            <x-ikon n="key" class="text-amber-600 mt-0.5" />
            <div class="flex-1 min-w-0">
                <div class="font-bold text-[13.5px] text-amber-900">{{ count($daftar) }} akun baru dibuat. Catat kata sandi sementara berikut, hanya tampil sekali.</div>
                <div class="mt-2 max-h-48 overflow-y-auto grid grid-cols-[auto_1fr] gap-x-5 gap-y-0.5 font-mono text-[13px]">
                    @foreach ($daftar as [$u, $s])<span class="text-amber-900/80">{{ $u }}</span><span class="font-bold text-amber-950 select-all">{{ $s }}</span>@endforeach
                </div>
            </div>
        </div>
    </div>
@endif
