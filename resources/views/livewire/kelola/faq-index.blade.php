<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="flex gap-1.5">
            <button wire:click="$set('tab', 'faq')" @class(['tab', 'tab-on' => $tab === 'faq'])>FAQ · {{ $faq->count() }}</button>
            <button wire:click="$set('tab', 'tanya')" @class(['tab', 'tab-on' => $tab === 'tanya'])>Belum terjawab @if ($jumlahTanya)<span class="chip chip-warn !py-0 ml-1">{{ $jumlahTanya }}</span>@endif</button>
            <button wire:click="$set('tab', 'umpan')" @class(['tab', 'tab-on' => $tab === 'umpan'])>Kurang tepat @if ($jumlahUmpan)<span class="chip chip-warn !py-0 ml-1">{{ $jumlahUmpan }}</span>@endif</button>
            <button wire:click="$set('tab', 'statistik')" @class(['tab', 'tab-on' => $tab === 'statistik'])>Statistik</button>
        </div>
        <button wire:click="baru" class="btn btn-sm ml-auto"><x-ikon n="plus" size="14" />FAQ baru</button>
    </div>

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah FAQ' : 'FAQ baru'" ikon="sparkles" tutup="$set('form', false)">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">Pertanyaan</label><input wire:model="f.pertanyaan" class="field font-semibold" maxlength="300">@error('f.pertanyaan')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Cara lain menanyakannya (satu per baris)</label><textarea wire:model="f.variasi" rows="5" class="field" placeholder="kapan daftar sempro&#10;syarat seminar proposal"></textarea>@error('f.variasi')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Jawaban</label><textarea wire:model.blur="f.jawaban" rows="5" class="field"></textarea>@error('f.jawaban')<p class="err">{{ $message }}</p>@enderror
                    @if (str_contains($f['jawaban'] ?? '', '[['))<p class="mt-1 text-[12px] text-slate-500 whitespace-pre-line"><span class="font-semibold text-slate-600">Tampil:</span> {{ \App\Models\Faq::isiAngka($f['jawaban']) }}</p>@endif</div>
                <div><label class="label">Tombol ke halaman (opsional)</label>
                    <select wire:model="f.rute" class="field"><option value="">Tanpa tombol</option>@foreach ($rute as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="flex flex-wrap items-end gap-2">
                    <label class="pilihan"><input type="checkbox" wire:model="f.publik" class="cek">Juga untuk tamu di beranda</label>
                    <label class="pilihan"><input type="checkbox" wire:model="f.aktif" class="cek">Aktif</label>
                </div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="16" />Simpan</button></div>
        </x-form-panel>
    @endif

    @if ($tab === 'faq')
        <section class="card">
            <div class="card-head !mb-2"><span class="card-ikon"><x-ikon n="sparkles" size="16" /></span><div><div class="card-title">Coba tanya</div><div class="card-sub">Lihat jawaban asisten untuk sebuah pertanyaan</div></div></div>
            <input wire:model.live.debounce.500ms="coba" class="field" placeholder="mis. kapan sempro dibuka?">
            @if ($hasilCoba)
                <div class="mt-2 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-200 px-3 py-2 text-[13px] whitespace-pre-line text-slate-700">{{ $hasilCoba['teks'] }}</div>
                @if ($hasilCoba['saran'])<p class="text-[12px] text-slate-500 mt-1">Saran: {{ implode(' · ', $hasilCoba['saran']) }}</p>@endif
            @endif
        </section>

        <div class="tbl-wrap">
            <div class="p-3 border-b border-slate-100"><div class="field-cari sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari FAQ" class="field"></div></div>
            <table class="tbl tbl-r">
                <thead><tr><th>Pertanyaan & jawaban</th><th>Dipakai</th><th>Status</th><th class="text-right"></th></tr></thead>
                <tbody>
                @forelse ($faq as $x)
                    <tr wire:key="f{{ $x->id }}">
                        <td class="td-utama max-w-[560px]"><div class="font-semibold text-slate-800 leading-snug">{{ $x->pertanyaan }}</div><div class="text-[12.5px] text-slate-500 line-clamp-2">{{ $x->jawabanTampil() }}</div></td>
                        <td data-label="Dipakai" class="tabular-nums">{{ $x->dipakai }}×</td>
                        <td data-label="Status"><span class="chip {{ $x->aktif ? 'chip-ok' : 'chip-neutral' }}">{{ $x->aktif ? 'Aktif' : 'Nonaktif' }}</span>@unless ($x->publik)<span class="chip chip-info ml-1">Hanya login</span>@endunless</td>
                        <td class="text-right whitespace-nowrap">
                            <button wire:click="ubah({{ $x->id }})" class="btn btn-ghost btn-icon" aria-label="Ubah"><x-ikon n="pencil" size="15" /></button>
                            <button wire:click="hapus({{ $x->id }})" wire:confirm="Hapus FAQ ini?" class="btn btn-ghost btn-icon" aria-label="Hapus"><x-ikon n="trash" size="15" /></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="sparkles" judul="Belum ada FAQ" pesan="Tambahkan tanya-jawab yang sering ditanyakan mahasiswa." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($tab === 'statistik')
        <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
            @foreach ([['Pertanyaan (30 hari)', $statistik['total'], 'sparkles'], ['Terjawab', $statistik['terjawab'] !== null ? $statistik['terjawab'].'%' : '–', 'check-circle'], ['Dinilai membantu', $statistik['membantu'] !== null ? $statistik['membantu'].'% dari '.$statistik['dinilai'] : '–', 'award'], ['Pengguna', $statistik['pengguna'], 'users']] as [$l, $v, $ik])
                <div class="card !p-3"><div class="flex items-center gap-2 text-[12px] text-slate-500"><x-ikon n="{{ $ik }}" size="14" />{{ $l }}</div><div class="text-xl font-bold text-navy mt-1 tabular-nums">{{ $v }}</div></div>
            @endforeach
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="tbl-wrap">
                <div class="px-3 pt-3 card-title">Pertanyaan teratas</div>
                <table class="tbl tbl-r"><thead><tr><th>Pertanyaan</th><th>Jumlah</th><th>Belum paham</th></tr></thead><tbody>
                @forelse ($statistik['teratas'] as $r)
                    <tr><td class="td-utama">{{ $r->p }}</td><td data-label="Jumlah" class="tabular-nums">{{ $r->n }}×</td><td data-label="Belum paham" class="tabular-nums">@if ($r->gagal)<span class="chip chip-warn">{{ $r->gagal }}</span>@else – @endif</td></tr>
                @empty
                    <tr><td colspan="3"><x-kosong ikon="sparkles" judul="Belum ada pertanyaan" pesan="Statistik muncul setelah asisten dipakai." /></td></tr>
                @endforelse
                </tbody></table>
            </section>
            <section class="tbl-wrap">
                <div class="px-3 pt-3 card-title">FAQ paling sering menjawab</div>
                <table class="tbl tbl-r"><thead><tr><th>FAQ</th><th>Menjawab</th><th>👎</th></tr></thead><tbody>
                @forelse ($statistik['faq'] as $r)
                    <tr><td class="td-utama">{{ $r->faq?->pertanyaan ?? '–' }}</td><td data-label="Menjawab" class="tabular-nums">{{ $r->n }}×</td><td data-label="👎" class="tabular-nums">{{ $r->kurang ?: '–' }}</td></tr>
                @empty
                    <tr><td colspan="3"><x-kosong ikon="sparkles" judul="Belum ada data" pesan="" /></td></tr>
                @endforelse
                </tbody></table>
            </section>
        </div>
    @else
        @php($baris = $tab === 'tanya' ? $tanya : $umpan)
        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Pertanyaan</th><th>{{ $tab === 'tanya' ? 'Ditanyakan' : 'Dijawab dengan' }}</th><th>Tambahkan ke FAQ yang ada</th><th class="text-right"></th></tr></thead>
                <tbody>
                @forelse ($baris as $t)
                    @php($kunci = ($tab === 'tanya' ? 't' : 'l').$t->id)
                    <tr wire:key="{{ $kunci }}">
                        <td class="td-utama"><div class="font-semibold text-slate-800">{{ $t->pertanyaan }}</div><div class="text-[12px] text-slate-500">{{ ($tab === 'tanya' ? $t->terakhir_at : $t->created_at)->translatedFormat('j M Y H:i') }}</div></td>
                        <td data-label="{{ $tab === 'tanya' ? 'Ditanyakan' : 'Dijawab dengan' }}" class="{{ $tab === 'tanya' ? 'tabular-nums' : 'text-[12.5px] text-slate-600' }}">{{ $tab === 'tanya' ? $t->jumlah.'×' : ($t->faq?->pertanyaan ?? 'Jawaban otomatis') }}</td>
                        <td data-label="Tambahkan ke FAQ">
                            <div class="flex gap-1.5 min-w-[220px]">
                                <select wire:model="peta.{{ $kunci }}" class="field !h-8 !text-[12.5px]"><option value="">Pilih FAQ…</option>@foreach ($pilihanFaq as $id => $p)<option value="{{ $id }}">{{ \Illuminate\Support\Str::limit($p, 60) }}</option>@endforeach</select>
                                <button wire:click="tambahVariasi('{{ $tab === 'tanya' ? 't' : 'l' }}', {{ $t->id }})" class="btn btn-sm !h-8 shrink-0">Tambahkan</button>
                            </div>
                            @error('peta.'.$kunci)<p class="err">{{ $message }}</p>@enderror
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <button wire:click="{{ $tab === 'tanya' ? 'jadikanFaq' : 'jadikanFaqLog' }}({{ $t->id }})" class="btn btn-ghost btn-sm"><x-ikon n="plus" size="14" />Jadikan FAQ</button>
                            <button wire:click="{{ $tab === 'tanya' ? 'abaikan' : 'abaikanLog' }}({{ $t->id }})" class="btn btn-ghost btn-sm">Abaikan</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="check-circle" :judul="$tab === 'tanya' ? 'Semua terjawab' : 'Tidak ada'" :pesan="$tab === 'tanya' ? 'Pertanyaan yang belum bisa dijawab asisten akan muncul di sini.' : 'Jawaban yang dinilai kurang tepat oleh pengguna akan muncul di sini.'" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
