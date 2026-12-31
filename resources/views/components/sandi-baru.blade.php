@props(['daftar'])
@if ($daftar)
    <div class="card !py-3 bg-amber-50 !ring-amber-200 animate-muncul" role="alert">
        <div class="flex items-start gap-2.5">
            <x-ikon n="key" class="text-amber-600 mt-0.5" />
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="font-bold text-[13.5px] text-amber-900 flex-1">Sandi sementara {{ count($daftar) }} akun, berlaku {{ pengaturan('akun.sandi_sementara_hari') }} hari dan wajib diganti setelah masuk. Cetak kartu akun atau unduh CSV untuk dibagikan.</div>
                    <a href="{{ route('akun.kartu') }}" class="btn btn-gold btn-sm"><x-ikon n="printer" size="14" />Cetak kartu</a>
                    <a href="{{ route('akun.kartu.csv') }}" class="btn btn-sm"><x-ikon n="download" size="14" />Unduh CSV</a>
                </div>
                <div class="mt-2 max-h-48 overflow-y-auto grid grid-cols-[auto_1fr] gap-x-5 gap-y-0.5 font-mono text-[13px]">
                    @foreach ($daftar as [$u, $s])<span class="text-amber-900/80">{{ $u }}</span><span @class(['font-bold text-amber-950', 'select-all' => $s !== \App\Support\SandiReset::KETERANGAN, 'font-sans' => $s === \App\Support\SandiReset::KETERANGAN])>{{ $s }}</span>@endforeach
                </div>
            </div>
        </div>
    </div>
@endif
