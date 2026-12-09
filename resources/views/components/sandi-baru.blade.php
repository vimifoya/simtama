@props(['daftar'])
@if ($daftar)
    <div class="card border-amber-300 bg-amber-50 text-sm" role="alert">
        <div class="font-bold mb-1">Akun baru dibuat ({{ count($daftar) }}). Catat kata sandi sementara berikut; hanya tampil sekali.</div>
        <div class="max-h-48 overflow-y-auto font-mono text-[13px] grid grid-cols-[auto_1fr] gap-x-4">
            @foreach ($daftar as [$u, $s])<span>{{ $u }}</span><span class="font-bold">{{ $s }}</span>@endforeach
        </div>
    </div>
@endif
