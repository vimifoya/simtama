<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="flex gap-1.5">
            <button wire:click="$set('tab', 'faq')" @class(['tab', 'tab-on' => $tab === 'faq'])>FAQ · {{ $faq->count() }}</button>
            <button wire:click="$set('tab', 'tanya')" @class(['tab', 'tab-on' => $tab === 'tanya'])>Belum terjawab @if ($jumlahTanya)<span class="chip chip-warn !py-0 ml-1">{{ $jumlahTanya }}</span>@endif</button>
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
    @else
        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Pertanyaan</th><th>Ditanyakan</th><th>Terakhir</th><th class="text-right"></th></tr></thead>
                <tbody>
                @forelse ($tanya as $t)
                    <tr wire:key="t{{ $t->id }}">
                        <td class="td-utama font-semibold text-slate-800">{{ $t->pertanyaan }}</td>
                        <td data-label="Ditanyakan" class="tabular-nums">{{ $t->jumlah }}×</td>
                        <td data-label="Terakhir">{{ $t->terakhir_at->translatedFormat('j M Y H:i') }}</td>
                        <td class="text-right whitespace-nowrap">
                            <button wire:click="jadikanFaq({{ $t->id }})" class="btn btn-sm"><x-ikon n="plus" size="14" />Jadikan FAQ</button>
                            <button wire:click="abaikan({{ $t->id }})" class="btn btn-ghost btn-sm">Abaikan</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="check-circle" judul="Semua terjawab" pesan="Pertanyaan yang belum bisa dijawab asisten akan muncul di sini." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
