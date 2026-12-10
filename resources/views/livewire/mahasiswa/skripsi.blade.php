@php use App\Enums\StatusJudul as J; @endphp
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        @if ($skripsi)
            <section class="relative overflow-hidden rounded-xl bg-gradient-to-br from-navy via-navy to-navy-700 text-white p-4 sm:p-5 shadow-lg shadow-navy/20">
                <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-16 -top-16 w-56 h-56 opacity-[.08]"><circle r="60" fill="#FFD100"/>@for ($i = 0; $i < 12; $i++)@php($a = $i / 12 * M_PI * 2)<line x1="{{ round(cos($a) * 80) }}" y1="{{ round(sin($a) * 80) }}" x2="{{ round(cos($a) * 150) }}" y2="{{ round(sin($a) * 150) }}" stroke="#FFD100" stroke-width="10" stroke-linecap="round"/>@endfor</svg>
                <div class="relative">
                    <div class="flex flex-wrap gap-1.5 mb-2">
                        <span class="chip bg-gold text-navy ring-gold">{{ $skripsi->tahap->label() }}</span>
                        <span class="chip bg-white/10 text-white ring-white/20">Jalur {{ $skripsi->jalur->label() }}</span>
                        <span class="chip bg-white/10 text-white ring-white/20">{{ $skripsi->kbk }}</span>
                    </div>
                    <h2 class="text-[17px] sm:text-[19px] font-extrabold leading-snug">{{ $skripsi->judul }}</h2>
                    <p class="text-[12px] text-navy-100/80 mt-1">Disetujui {{ $skripsi->tgl_mulai?->translatedFormat('j F Y') }}</p>
                </div>
            </section>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($skripsi->pembimbingAktif as $p)
                    <div class="card flex items-center gap-3">
                        <span @class(['w-10 h-10 rounded-xl flex items-center justify-center text-[13px] font-extrabold shrink-0', 'bg-navy text-gold' => $p->peran === 'pu', 'bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold/30' => $p->peran === 'pp'])>{{ strtoupper($p->peran) }}</span>
                        <div class="min-w-0">
                            <div class="eyebrow">{{ \App\Models\Pembimbing::PERAN[$p->peran] }}</div>
                            <div class="font-bold text-slate-800 leading-tight truncate">{{ $p->dosen->nama_lengkap }}</div>
                            @if ($p->dosen->email)<a href="mailto:{{ $p->dosen->email }}" class="text-[12px] text-navy-600 hover:underline truncate block">{{ $p->dosen->email }}</a>@endif
                        </div>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('mahasiswa.bimbingan') }}" wire:navigate class="card group flex items-center gap-3 hover:ring-navy-200">
                <span class="card-ikon"><x-ikon n="layers" size="16" /></span>
                <div class="min-w-0 flex-1">
                    <div class="card-title">Bimbingan & ACC proposal</div>
                    <div class="card-sub">Log {{ strtolower($skripsi->faseBimbingan()->label()) }} disetujui {{ $logDisetujui }} dari minimal {{ $minLog }}{{ $accStatus ? ' · ACC: '.strtolower($accStatus) : '' }}</div>
                    <div class="mt-2 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $logDisetujui >= $minLog ? 'bg-emerald-500' : 'bg-gold' }}" style="width: {{ min(100, $minLog ? round($logDisetujui / $minLog * 100) : 100) }}%"></div></div>
                </div>
                <x-ikon n="chevron-right" size="18" class="text-slate-300 group-hover:text-navy-600" />
            </a>
        @else
            <section class="card">
                <div class="flex flex-wrap items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="send" size="18" /></span>
                    <div class="min-w-0 flex-1">
                        <div class="card-title">{{ $terakhir ? 'Pengajuan judul terakhir' : 'Ajukan judul skripsi' }}</div>
                        <div class="card-sub">{{ $terakhir ? $terakhir->created_at->translatedFormat('j M Y') : 'Diperiksa Koordinator Skripsi, yang lalu menetapkan PU dan PP.' }}</div>
                    </div>
                    @if ($terakhir)<x-status-chip :status="$terakhir->status" />@endif
                </div>
                @if ($terakhir)
                    <p class="mt-3 font-semibold text-slate-800 leading-snug">{{ $terakhir->judul }}</p>
                    @if ($terakhir->catatan && $terakhir->status !== J::Diajukan)
                        <div @class(['mt-3 rounded-lg ring-1 ring-inset px-3 py-2.5 text-[13px] flex gap-2', 'bg-sky-50 ring-sky-200 text-sky-900' => $terakhir->status === J::Revisi, 'bg-rose-50 ring-rose-200 text-rose-800' => $terakhir->status === J::Ditolak])>
                            <x-ikon n="info" size="16" class="mt-0.5" /><div><strong>Catatan Koordinator Skripsi:</strong> {{ $terakhir->catatan }}</div>
                        </div>
                    @endif
                @endif
                @if (! $form)
                    @if ($bolehRevisi || ! $hambatan)
                        <div class="mt-4 pt-3 border-t border-slate-100 flex"><button wire:click="buka" class="btn btn-gold ml-auto"><x-ikon n="{{ $bolehRevisi ? 'pencil' : 'plus' }}" size="16" />{{ $bolehRevisi ? 'Perbaiki & kirim ulang' : 'Ajukan judul' }}</button></div>
                    @elseif ($terakhir?->status !== J::Diajukan)
                        <ul class="mt-4 pt-3 border-t border-slate-100 space-y-1">
                            @foreach ($hambatan as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach
                        </ul>
                        @if (in_array('Belum lulus Ujian Komprehensif.', $hambatan, true))<a href="{{ route('mahasiswa.kompre') }}" wire:navigate class="btn btn-ghost btn-sm mt-2"><x-ikon n="clipboard" size="14" />Ke halaman Kompre</a>@endif
                    @endif
                @endif
            </section>

            @if ($form)
                <x-form-panel wire:submit="kirim" judul="Pengajuan judul" ikon="send">
                    @error('form')<p class="err mb-2">{{ $message }}</p>@enderror
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="label">Judul</label><textarea wire:model="judul" rows="2" class="field font-semibold"></textarea>@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="label">Ringkasan (latar belakang, tujuan, metode)</label><textarea wire:model="ringkasan" rows="4" class="field"></textarea>@error('ringkasan')<p class="err">{{ $message }}</p>@enderror</div>
                        <div><label class="label">KBK</label><select wire:model="kbk" class="field"><option value="">Pilih KBK</option>@foreach (config('simtama.kbk') as $k)<option>{{ $k }}</option>@endforeach</select>@error('kbk')<p class="err">{{ $message }}</p>@enderror</div>
                        <div><span class="label">Jalur</span><div class="flex gap-1.5">@foreach (\App\Enums\Jalur::options() as $v => $l)<label class="pilihan flex-1 justify-center"><input type="radio" wire:model="jalur" value="{{ $v }}" class="text-navy focus:ring-navy-600">{{ $l }}</label>@endforeach</div></div>

                        <div class="sm:col-span-2 rounded-xl bg-slate-50 ring-1 ring-inset ring-slate-200 p-3">
                            <div class="flex items-center gap-2 mb-2"><x-ikon n="users" size="15" class="text-navy" /><span class="text-[13px] font-bold text-navy">Usulan pembimbing (opsional)</span></div>
                            <p class="text-[12px] text-slate-500 mb-2.5">Koordinator Skripsi tetap yang menetapkan. Dosen yang belum memenuhi syarat atau kuotanya penuh ({{ $kuota }} mahasiswa) tidak bisa dipilih.</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach (['usul_pu_id' => ['pu', 'Pembimbing Utama'], 'usul_pp_id' => ['pp', 'Pembimbing Pendamping']] as $f => [$peran, $label])
                                    <div><label class="label">{{ $label }}</label>
                                        <select wire:model="{{ $f }}" class="field">
                                            <option value="">Serahkan ke Koordinator</option>
                                            @foreach ($pilihanDosen as $d)
                                                <option value="{{ $d['id'] }}" @disabled($d[$peran])>{{ $d['nama'] }}{{ $d[$peran] ? ' — '.$d[$peran] : ($d['homebase'] ? ' ('.$d['beban'].'/'.$kuota.')' : ' (luar)') }}</option>
                                            @endforeach
                                        </select>@error($f)<p class="err">{{ $message }}</p>@enderror</div>
                                @endforeach
                                <div class="sm:col-span-2"><label class="label">Alasan usulan</label><input wire:model="alasan_usulan" class="field" placeholder="mis. sesuai bidang penelitian dosen">@error('alasan_usulan')<p class="err">{{ $message }}</p>@enderror</div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="label">Draf proposal (PDF, opsional)</span>
                            <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-3 cursor-pointer hover:border-navy-300 hover:bg-navy-50/40">
                                <span class="w-9 h-9 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center"><x-ikon n="upload" size="17" /></span>
                                <span class="min-w-0"><span class="block text-[13px] font-semibold text-navy truncate">{{ $proposal ? $proposal->getClientOriginalName() : 'Pilih berkas PDF' }}</span><span class="block text-[11.5px] text-slate-400">maks {{ $maksMb }} MB</span></span>
                                <input type="file" wire:model="proposal" accept="application/pdf" class="sr-only">
                            </label>
                            @error('proposal')<p class="err">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                        <button class="btn" wire:loading.attr="disabled" wire:target="proposal,kirim"><x-ikon n="send" size="15" />Kirim ke Koordinator Skripsi</button>
                        <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                    </div>
                </x-form-panel>
            @endif
        @endif
    </div>

    <div class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="card-head !mb-1"><span class="card-ikon"><x-ikon n="clock" size="16" /></span><div class="card-title">Riwayat pengajuan</div></div>
            <ol class="relative border-l-2 border-slate-100 ml-2 mt-2 space-y-3">
                @forelse ($pengajuan as $p)
                    <li class="pl-4 relative" wire:key="pj{{ $p->id }}">
                        <span class="absolute -left-[7px] top-1 w-3 h-3 rounded-full ring-2 ring-white {{ ['diajukan' => 'bg-amber-400', 'revisi' => 'bg-sky-500', 'ditolak' => 'bg-rose-500', 'disetujui' => 'bg-emerald-500'][$p->status->value] }}"></span>
                        <div class="text-[11.5px] text-slate-400">{{ $p->created_at->translatedFormat('j M Y') }} · {{ $p->status->label() }}</div>
                        <div class="text-[13px] font-semibold text-slate-800 leading-snug">{{ $p->judul }}</div>
                        @if ($p->usulPu || $p->usulPp)<div class="text-[11.5px] text-slate-500 mt-0.5">Usulan: {{ collect([$p->usulPu?->nama, $p->usulPp?->nama])->filter()->join(', ') }}</div>@endif
                    </li>
                @empty
                    <li class="pl-4 text-[13px] text-slate-400">Belum ada pengajuan.</li>
                @endforelse
            </ol>
        </section>
    </div>
</div>
