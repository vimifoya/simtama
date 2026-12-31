<div class="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-3 min-w-0">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($jenisList as $k => $v)
                <button wire:click="$set('jenis', '{{ $k }}')" @class(['tab', 'tab-on' => $jenis === $k])>{{ $v }}</button>
            @endforeach
            <button wire:click="baru" class="btn btn-sm ml-auto"><x-ikon n="plus" size="14" />Tambah syarat</button>
        </div>

        @if ($form)
            <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah syarat' : 'Syarat baru'" ikon="clipboard" x-init="$el.scrollIntoView({behavior: 'smooth', block: 'nearest'})">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label">Nama berkas</label><input wire:model="nama" class="field" placeholder="mis. KRS terakhir">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="label">Keterangan untuk mahasiswa (opsional)</label><input wire:model="keterangan" class="field" placeholder="mis. Ditandatangani PA dan Wakil Dekan Akademik">@error('keterangan')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Berlaku untuk jalur</label><select wire:model="jalur" class="field"><option value="">Semua jalur</option><option value="reguler">Reguler saja</option><option value="publikasi">Publikasi ilmiah saja</option></select></div>
                    <div class="grid grid-cols-[1fr_96px] gap-2">
                        <div><label class="label">Jenis berkas</label><input wire:model="tipe" class="field font-mono" placeholder="pdf, docx">@error('tipe')<p class="err">{{ $message }}</p>@enderror</div>
                        <div><label class="label">Maks MB</label><input wire:model="maksMb" type="number" class="field" placeholder="{{ pengaturan('penyimpanan.maks_mb') }}">@error('maksMb')<p class="err">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap gap-2">
                        <label class="pilihan"><input type="checkbox" wire:model="wajib" class="cek">Wajib</label>
                        <label class="pilihan"><input type="checkbox" wire:model="ttdBasah" class="cek">Perlu TTD basah (asli dibawa ke staf)</label>
                        @if ($jenis !== 'akhir')<label class="pilihan" title="Syarat bernama sama di Sempro, Semhas, dan Sidang memakai berkas yang sudah valid"><input type="checkbox" wire:model="sekali" class="cek">Cukup unggah sekali</label>@endif
                        @if (in_array($jenis, ['semhas', 'sidang'], true))<label class="pilihan"><input type="checkbox" wire:model="lewatBatas" class="cek">Hanya bila lewat batas waktu ({{ $jenis === 'semhas' ? $maksSemhas.' bln setelah Sempro' : $maksSidang.' bln setelah Semhas' }})</label>@endif
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Templat yang bisa diunduh mahasiswa (opsional)</label>
                        <input type="file" wire:model="template" class="field !h-auto py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-navy-50 file:px-2.5 file:py-1 file:text-[12.5px] file:font-semibold file:text-navy">
                        @error('template')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn" wire:loading.attr="disabled" wire:target="template,simpan"><x-ikon n="check" size="16" />Simpan</button><button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button></div>
            </x-form-panel>
        @endif

        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th class="w-10"></th><th>Syarat</th><th>Jalur</th><th>Berkas</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                @forelse ($daftar as $p)
                    <tr wire:key="p{{ $p->id }}" @class(['opacity-50' => ! $p->aktif])>
                        <td class="hp-sembunyi"><div class="flex flex-col"><button wire:click="geser({{ $p->id }}, -1)" class="text-slate-400 hover:text-navy" aria-label="Naik"><x-ikon n="chevron-down" size="14" class="rotate-180" /></button><button wire:click="geser({{ $p->id }}, 1)" class="text-slate-400 hover:text-navy" aria-label="Turun"><x-ikon n="chevron-down" size="14" /></button></div></td>
                        <td class="td-utama">
                            <div class="font-semibold text-slate-800 flex flex-wrap items-center gap-1.5">{{ $p->nama }}
                                @unless ($p->wajib)<span class="chip chip-neutral">opsional</span>@endunless
                                @if ($p->ttd_basah)<span class="chip chip-warn">TTD basah</span>@endif
                                @if ($p->kondisi === 'lewat_batas')<span class="chip chip-navy">bila lewat batas</span>@endif
                                @if ($p->kunci)<span class="chip chip-ok">unggah sekali</span>@endif
                                @unless ($p->aktif)<span class="chip chip-neutral">nonaktif</span>@endunless</div>
                            @if ($p->keterangan)<div class="text-[12px] text-slate-400">{{ $p->keterangan }}</div>@endif
                        </td>
                        <td data-label="Jalur" class="text-[12.5px] text-slate-600">{{ $p->jalur ? \App\Enums\Jalur::from($p->jalur)->label() : 'Semua' }}</td>
                        <td data-label="Berkas" class="text-[12px] text-slate-500"><span class="font-mono">{{ $p->tipe }}</span> · {{ $p->maks_mb ?: pengaturan('penyimpanan.maks_mb') }} MB
                            @if ($p->template)<div><a href="{{ route('berkas.show', $p->template) }}" class="link">templat</a></div>@endif</td>
                        <td class="td-aksi text-right whitespace-nowrap">
                            <button wire:click="ubah({{ $p->id }})" class="btn btn-ghost btn-icon" aria-label="Ubah"><x-ikon n="pencil" size="14" /></button>
                            <button wire:click="alihAktif({{ $p->id }})" class="btn btn-ghost btn-icon" aria-label="{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}" title="{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}"><x-ikon n="power" size="14" /></button>
                            <button wire:click="hapus({{ $p->id }})" wire:confirm="Hapus syarat ini?" class="btn btn-ghost btn-icon !text-rose-600" aria-label="Hapus"><x-ikon n="trash" size="14" /></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-kosong ikon="clipboard" judul="Belum ada syarat" pesan="Tambahkan syarat berkas untuk jenis ujian ini." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="muted flex gap-1.5"><x-ikon n="info" size="14" class="mt-0.5 shrink-0" />ACC & rekomendasi pembimbing, log bimbingan, berita acara seminar sebelumnya, kelulusan Kompre untuk Sidang, dan SKS dicek otomatis oleh sistem, jadi tidak perlu dijadikan syarat unggah.</p>
    </div>

    <div class="flex flex-col gap-4 min-w-0">
    <form wire:submit="simpanAturan" class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="sliders" size="16" /></span>
            <div><div class="card-title">Aturan seminar & sidang</div><div class="card-sub">Berlaku untuk Sempro, Semhas, dan Sidang.</div></div>
        </div>
        <div class="grid gap-3 grid-cols-3">
            <div><label class="label">SKS Sempro</label><input wire:model="sksSempro" type="number" class="field">@error('sksSempro')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">SKS Semhas</label><input wire:model="sksSemhas" type="number" class="field">@error('sksSemhas')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">SKS Sidang</label><input wire:model="sksSidang" type="number" class="field">@error('sksSidang')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div class="grid gap-3 grid-cols-2 mt-3">
            <div><label class="label">Semhas maks. (bln setelah Sempro)</label><input wire:model="maksSemhas" type="number" class="field">@error('maksSemhas')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Sidang maks. (bln setelah Semhas)</label><input wire:model="maksSidang" type="number" class="field">@error('maksSidang')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Sidang publikasi min. (bln setelah Sempro)</label><input wire:model="pubMin" type="number" class="field">@error('pubMin')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Sidang publikasi maks. (bln setelah Sempro)</label><input wire:model="pubMaks" type="number" class="field">@error('pubMaks')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Kuorum (dosen hadir luring dari 4)</label><input wire:model="kuorum" type="number" min="1" max="4" class="field">@error('kuorum')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">TOEFL minimal</label><input wire:model="toefl" type="number" class="field">@error('toefl')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Turnitin maks. (%)</label><input wire:model="turnitin" type="number" step="0.1" class="field">@error('turnitin')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Minimal audiens</label><input wire:model="minAudiens" type="number" class="field">@error('minAudiens')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Durasi (menit)</label><input wire:model="durasi" type="number" class="field">@error('durasi')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Naskah fisik H-</label><input wire:model="naskahHari" type="number" class="field"><p class="text-[11px] text-slate-400 mt-0.5">hari kerja dosen</p>@error('naskahHari')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-200 px-3 py-2.5">
                <label class="flex items-start gap-2 text-[13px]"><input type="checkbox" wire:model.live="qrAudiens" class="cek mt-0.5"><span><strong class="text-slate-800">Izinkan absen audiens lewat QR</strong><span class="block text-[11.5px] text-slate-500">Opsional. Pencatatan NPM oleh staf tetap utama; staf menyalakan QR per seminar pada hari-H.</span></span></label>
                @if ($qrAudiens)<div class="mt-2 flex items-center gap-2"><label class="label !mb-0">Kode berganti tiap</label><input wire:model="qrDetik" type="number" class="field !w-20 !h-8"><span class="text-[12px] text-slate-500">detik</span></div>@error('qrDetik')<p class="err">{{ $message }}</p>@enderror @endif
            </div>
            <div class="col-span-2"><label class="label">Daftar ruang (satu per baris)</label><textarea wire:model="ruang" rows="4" class="field"></textarea>@error('ruang')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
            <button type="button" wire:click="kembalikanAturan" wire:confirm="Kembalikan aturan seminar & sidang ke pengaturan bawaan?" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Kembalikan ke bawaan</button>
            <button class="btn ml-auto"><x-ikon n="check" size="16" />Simpan aturan</button>
        </div>
    </form>

    <livewire:pengaturan.batas-unggah />
    <livewire:pengaturan.aturan halaman="seminar" />
    </div>
</div>
