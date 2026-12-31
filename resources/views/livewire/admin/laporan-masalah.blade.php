@php use App\Models\LaporanMasalah as L; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex flex-wrap gap-1.5">
            <button wire:click="$set('tab', 'masuk')" @class(['tab', 'tab-on' => $tab === 'masuk'])>Dari pengguna <span class="ml-1 opacity-70 tabular-nums">{{ $jumlah['masuk'] }}</span></button>
            <button wire:click="$set('tab', 'otomatis')" @class(['tab', 'tab-on' => $tab === 'otomatis'])>Otomatis <span class="ml-1 opacity-70 tabular-nums">{{ $jumlah['otomatis'] }}</span></button>
            <button wire:click="$set('tab', 'arsip')" @class(['tab', 'tab-on' => $tab === 'arsip'])>Arsip</button>
        </div>
    </x-kepala>

    <div class="flex flex-wrap gap-2">
        <input wire:model.live.debounce.400ms="q" class="field !w-56" placeholder="Cari nomor, isi, pelapor">
        <select wire:model.live="status" class="field !w-auto"><option value="">Semua status</option>@foreach (L::STATUS as $k => [$lbl])<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
        @if ($tab !== 'otomatis')
            <select wire:model.live="jenis" class="field !w-auto"><option value="">Semua jenis</option>@foreach ($daftarJenis as $j)<option value="{{ $j }}">{{ $j }}</option>@endforeach</select>
        @endif
        <select wire:model.live="peran" class="field !w-auto"><option value="">Semua peran</option>@foreach ($daftarPeran as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select>
    </div>

    <div class="grid gap-3 grid-cols-[minmax(0,1fr)] xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] items-start">
        <section class="card !p-0 overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($daftar as $l)
                    <li wire:key="l{{ $l->id }}">
                        <button type="button" wire:click="bukaLaporan({{ $l->id }})" @class(['w-full text-left px-3.5 py-2.5 hover:bg-slate-50 flex flex-col gap-1', 'bg-navy-50/70' => $buka === $l->id])>
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-[12px] text-slate-500">{{ $l->label() }}</span>
                                <span class="chip {{ $l->chipStatus() }}">{{ $l->labelStatus() }}</span>
                                @if ($l->prioritas !== 'sedang')<span class="chip {{ $l->chipPrioritas() }}">{{ $l->labelPrioritas() }}</span>@endif
                                @if ($l->otomatis)<span class="chip chip-neutral tabular-nums">{{ $l->jumlah }}× · {{ count((array) $l->akun_terdampak) }} akun</span>@endif
                                @if ($l->anak_count)<span class="chip chip-info">+{{ $l->anak_count }} laporan sama</span>@endif
                                @if ($l->induk)<span class="chip chip-neutral">Digabung ke {{ $l->induk->label() }}</span>@endif
                                <span class="ml-auto text-[11.5px] text-slate-400">{{ ($l->terakhir_at ?? $l->created_at)->diffForHumans() }}</span>
                            </span>
                            <span class="text-[13px] text-slate-700 line-clamp-2 break-words">{{ $l->isi }}</span>
                            <span class="text-[11.5px] text-slate-400">{{ $l->otomatis ? ($l->data['rute'] ?? '') : ($l->pelapor?->name ?? 'Akun dihapus').' · '.($l->peran ? \App\Enums\Peran::tryFrom($l->peran)?->label() : '-').' · '.$l->jenis }}</span>
                        </button>
                    </li>
                @empty
                    <li><x-kosong ikon="check-circle" judul="Tidak ada laporan" class="!py-6" /></li>
                @endforelse
            </ul>
            @if ($daftar->hasPages())<div class="px-3 py-2 border-t border-slate-100">{{ $daftar->links() }}</div>@endif
        </section>

        @if ($d)
            <section class="card xl:sticky xl:top-3" wire:key="d{{ $d->id }}">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h2 class="card-title">{{ $d->label() }}</h2>
                            <span class="chip {{ $d->chipStatus() }}">{{ $d->labelStatus() }}</span>
                            <span class="chip {{ $d->chipPrioritas() }}">{{ $d->labelPrioritas() }}</span>
                        </div>
                        <p class="card-sub">{{ $d->jenis }} · {{ $d->created_at->translatedFormat('j M Y H:i') }}@if ($d->otomatis) · terakhir {{ $d->terakhir_at?->translatedFormat('j M H:i') }}@endif</p>
                    </div>
                    <button wire:click="tutup" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
                </div>

                @if ($d->pelapor)
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-[13px]">
                        <x-avatar :user="$d->pelapor" :size="8" />
                        <div class="min-w-0 flex-1"><div class="font-semibold text-slate-800">{{ $d->pelapor->name }}</div><div class="text-[11.5px] text-slate-500">{{ $d->peran ? \App\Enums\Peran::tryFrom($d->peran)?->label() : '' }} · {{ $d->pelapor->username }}</div></div>
                        @unless ($d->pelapor->hasRole('admin'))
                            <form method="POST" action="{{ route('masuk-sebagai', $d->pelapor) }}">@csrf<button class="btn btn-ghost btn-sm"><x-ikon n="user" size="14" />Masuk sebagai</button></form>
                        @endunless
                    </div>
                @endif

                <p class="mt-3 text-[13px] text-slate-800 whitespace-pre-line break-words">{{ $d->isi }}</p>
                @if ($d->langkah)<p class="mt-1 text-[12.5px] text-slate-600 whitespace-pre-line"><strong>Sebelumnya:</strong> {{ $d->langkah }}</p>@endif
                @if ($d->lampiran)
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach ($d->berkasLampiran() as $b)
                            <a href="{{ route('berkas.show', [$b, 'lihat' => 1]) }}" target="_blank"><img src="{{ route('berkas.show', [$b, 'tampil' => 1]) }}" alt="Tangkapan layar" class="h-24 w-36 object-cover rounded-lg ring-1 ring-slate-200 hover:ring-navy-300"></a>
                        @endforeach
                    </div>
                @endif

                <details class="mt-3 rounded-lg ring-1 ring-inset ring-slate-200 px-3 py-2 text-[12.5px]" open>
                    <summary class="cursor-pointer font-semibold text-navy">Data otomatis</summary>
                    <dl class="mt-1.5 grid grid-cols-[110px_minmax(0,1fr)] gap-x-2 gap-y-1">
                        @foreach (['halaman' => 'Halaman', 'judul_halaman' => 'Judul halaman', 'rute' => 'Rute', 'metode' => 'Metode', 'tempat' => 'Lokasi kode', 'browser' => 'Browser', 'layar' => 'Layar', 'jendela' => 'Jendela', 'pwa' => 'Aplikasi terpasang', 'bahasa' => 'Bahasa', 'koneksi' => 'Koneksi', 'waktu' => 'Waktu'] as $k => $lbl)
                            @if (filled($d->data[$k] ?? null))<dt class="text-slate-500">{{ $lbl }}</dt><dd class="break-all text-slate-700">{{ $d->data[$k] }}</dd>@endif
                        @endforeach
                        @if ($g = $d->data['galat_terakhir'] ?? null)
                            <dt class="text-slate-500">Galat terakhir</dt><dd class="break-words text-rose-700">{{ $g['waktu'] ?? '' }} · {{ $g['pesan'] ?? '' }}</dd>
                        @endif
                    </dl>
                    @php $w = ($d->otomatis ? $d->terakhir_at : $d->created_at); @endphp
                    <a href="{{ route('admin.log-sistem', array_filter(['pelaku' => $d->pelapor?->name, 'dari' => $w->toDateString(), 'sampai' => $w->toDateString()])) }}" wire:navigate class="link inline-block mt-2">Buka log sistem hari itu</a>
                </details>

                @if ($logSekitar->isNotEmpty() || $galatSekitar)
                    <details class="mt-2 rounded-lg ring-1 ring-inset ring-slate-200 px-3 py-2 text-[12.5px]">
                        <summary class="cursor-pointer font-semibold text-navy">Sekitar waktu kejadian (±10 menit)</summary>
                        <ul class="mt-1.5 flex flex-col gap-1">
                            @foreach ($galatSekitar as $g)<li class="text-rose-700 break-words"><span class="font-mono text-[11px]">{{ $g['waktu'] }}</span> {{ $g['pesan'] }}</li>@endforeach
                            @foreach ($logSekitar as $lg)<li class="text-slate-600"><span class="font-mono text-[11px]">{{ $lg->created_at->format('H:i:s') }}</span> {{ $lg->keterangan }}</li>@endforeach
                        </ul>
                    </details>
                @endif

                @if ($d->anak->isNotEmpty())
                    <div class="mt-2 text-[12.5px] text-slate-600"><strong>Laporan yang digabung:</strong>
                        @foreach ($d->anak as $a)<button wire:click="bukaLaporan({{ $a->id }})" class="link">{{ $a->label() }}</button> ({{ $a->pelapor?->name }})@if (! $loop->last), @endif @endforeach
                    </div>
                @endif

                @if ($d->tanggapan->isNotEmpty())
                    <ol class="mt-3 flex flex-col gap-2">
                        @foreach ($d->tanggapan as $t)
                            <li @class(['rounded-lg px-3 py-2 text-[13px] ring-1 ring-inset', 'bg-navy-50 ring-navy-100 ml-6' => $t->dari_admin, 'bg-white ring-slate-200 mr-6' => ! $t->dari_admin])>
                                <div class="text-[11.5px] text-slate-500 mb-0.5"><strong class="text-slate-700">{{ $t->pengirim?->name ?? 'Sistem' }}</strong> · {{ $t->created_at->translatedFormat('j M H:i') }}@if ($t->status) · <span class="chip {{ L::STATUS[$t->status][1] ?? 'chip-neutral' }} !text-[10.5px]">{{ L::STATUS[$t->status][0] ?? $t->status }}</span>@endif</div>
                                @if ($t->isi)<div class="whitespace-pre-line text-slate-700">{{ $t->isi }}</div>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if (! $d->induk_id)
                    <form wire:submit="kirim" class="mt-3 pt-3 border-t border-slate-100 flex flex-col gap-2">
                        @unless ($d->otomatis)
                            <textarea wire:model="tanggapan" rows="3" class="field" placeholder="Tanggapan untuk pelapor"></textarea>
                        @endunless
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Status</label><select wire:model="statusBaru" class="field">@foreach (L::STATUS as $k => [$lbl])@if (! $d->otomatis || ! in_array($k, ['menunggu_info'], true))<option value="{{ $k }}">{{ $lbl }}</option>@endif @endforeach</select></div>
                            <div><label class="label">Prioritas</label><select wire:model="prioritasBaru" class="field">@foreach (L::PRIORITAS as $k => [$lbl])<option value="{{ $k }}">{{ $lbl }}</option>@endforeach</select></div>
                        </div>
                        @error('tanggapan')<p class="err">{{ $message }}</p>@enderror
                        <div class="flex justify-end"><button class="btn btn-sm"><x-ikon n="send" size="14" />Simpan{{ $d->pelapor ? ' & kabari pelapor' : '' }}</button></div>
                    </form>
                    @unless ($d->otomatis)
                        <form wire:submit="gabung" class="mt-2 flex flex-wrap items-center gap-2 text-[12.5px]">
                            <span class="text-slate-500">Masalah sama dengan</span>
                            <input wire:model="gabungKe" class="field !w-32 !h-8 font-mono" placeholder="LM-0001">
                            <button class="btn btn-ghost btn-sm">Gabungkan</button>
                            @error('gabung')<p class="err w-full">{{ $message }}</p>@enderror
                        </form>
                    @endunless
                @endif
            </section>
        @else
            <section class="card hidden xl:block"><x-kosong ikon="alert" judul="Pilih laporan untuk melihat rinciannya" class="!py-10" /></section>
        @endif
    </div>
</div>
