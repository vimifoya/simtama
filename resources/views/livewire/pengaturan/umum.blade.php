<div class="grid gap-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] items-start">
    <form wire:submit="simpan" class="flex flex-col gap-4">
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="graduation" size="16" /></span>
                <div><div class="card-title">Identitas prodi</div><div class="card-sub">Tampil di beranda publik dan surat</div></div>
            </div>
            <div class="grid gap-3 grid-cols-2 sm:grid-cols-3">
                <div><label class="label">Program studi</label><input wire:model="prodiNama" class="field">@error('prodiNama')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Fakultas</label><input wire:model="prodiFakultas" class="field"></div>
                <div class="col-span-2 sm:col-span-1"><label class="label">Universitas</label><input wire:model="prodiUniversitas" class="field"></div>
                <div class="col-span-2"><label class="label">Email prodi</label><div class="field-cari"><x-ikon n="mail" size="15" /><input wire:model="prodiEmail" class="field"></div>@error('prodiEmail')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="col-span-2 sm:col-span-1"><label class="label">Telepon / WA</label><div class="field-cari"><x-ikon n="phone" size="15" /><input wire:model="prodiTelepon" class="field"></div></div>
                <div class="col-span-2 sm:col-span-1"><label class="label">Instagram</label><div class="field-cari"><x-ikon n="instagram" size="15" /><input wire:model="prodiInstagram" class="field" placeholder="@informatika.unib"></div></div>
                <div class="col-span-2"><label class="label">Website</label><div class="field-cari"><x-ikon n="globe" size="15" /><input wire:model="prodiWebsite" class="field" placeholder="informatika.unib.ac.id"></div></div>
                <div class="col-span-2 sm:col-span-3"><label class="label">Pengembang sistem (jawaban asisten untuk "siapa yang membuat SIMTAMA?")</label><textarea wire:model="aplikasiKredit" rows="2" class="field" placeholder="SIMTAMA dikembangkan untuk Program Studi Informatika, Universitas Bengkulu."></textarea>@error('aplikasiKredit')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-3">
                <div><label class="label">Batas email undangan akun per jam</label><div class="flex items-center gap-2"><input wire:model="undanganPerJam" type="number" min="1" max="1000" class="field !w-24"><span class="muted">email/jam</span></div>@error('undanganPerJam')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Sandi hasil reset berlaku</label><div class="flex items-center gap-2"><input wire:model="sandiHari" type="number" min="1" max="30" class="field !w-24"><span class="muted">hari</span></div>@error('sandiHari')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="eyebrow mt-4 mb-1.5 flex items-center gap-2">Kop surat resmi & tanda tangan <a href="{{ route('pengaturan.kop') }}" target="_blank" class="ml-auto normal-case tracking-normal text-[12px] font-semibold text-navy underline">Lihat contoh kop (PDF)</a></div>
            <div class="grid gap-3 grid-cols-2 sm:grid-cols-3">
                <div class="col-span-2 sm:col-span-3 flex flex-wrap items-center gap-3">
                    @if ($logoKopSaatIni = \App\Support\KopSurat::logo())<img src="{{ $logoKopSaatIni }}" alt="Logo kop" class="w-14 h-14 object-contain rounded-lg ring-1 ring-slate-200 bg-white p-1">@endif
                    <div class="flex-1 min-w-[200px]"><label class="label">Logo kop (PNG/JPG, resolusi tinggi)</label><input type="file" wire:model="logoKop" accept="image/png,image/jpeg" class="field !py-1.5">@error('logoKop')<p class="err">{{ $message }}</p>@enderror</div>
                    <button type="button" wire:click="simpanLogo" wire:loading.attr="disabled" @disabled(! $logoKop) class="btn btn-sm">Simpan logo</button>
                    @if (pengaturan('prodi.logo_kop'))<button type="button" wire:click="hapusLogo" class="btn btn-ghost btn-sm">Pakai logo bawaan</button>@endif
                </div>
                <div class="col-span-2 sm:col-span-3"><label class="label">Kementerian (baris pertama kop)</label><input wire:model="prodiKementerian" class="field"></div>
                <div class="col-span-2 sm:col-span-3"><label class="label">Alamat (baris bawah kop)</label><input wire:model="prodiAlamat" class="field"></div>
                @php($kp = \App\Support\KoordinatorProdi::penandaTangan())
                <div class="col-span-2 sm:col-span-3 flex items-start gap-2 rounded-lg px-3 py-2 text-[12.5px] {{ $kp ? 'bg-slate-50 text-slate-600' : 'bg-amber-50 text-amber-800' }}">
                    <x-ikon n="{{ $kp ? 'user' : 'alert' }}" size="15" class="mt-0.5 shrink-0" />
                    @if ($kp)
                        <span>Penanda tangan Koordinator Program Studi diambil dari akun berperan Koordinator Prodi: <b>{{ $kp['nama'] }}</b>{{ $kp['nip'] ? ' · NIP '.$kp['nip'] : ' (NIP belum diisi di data dosen)' }}. Ganti lewat halaman <a href="{{ route('akun.index') }}" class="underline">Akun</a>.</span>
                    @else
                        <span>Belum ada akun aktif berperan Koordinator Prodi, jadi nama di berita acara dibiarkan titik-titik. Tetapkan perannya di halaman <a href="{{ route('akun.index') }}" class="underline">Akun</a>.</span>
                    @endif
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="phone" size="16" /></span>
                <div><div class="card-title">Pesan pembuka ke dosen</div><div class="card-sub">Terisi otomatis saat mahasiswa menekan tombol WhatsApp/Email di kartu dosen. Dosen bisa memakai pesannya sendiri.</div></div>
            </div>
            <p class="text-[11.5px] text-slate-500 mb-2">Isian: <code>{dosen}</code> <code>{nama}</code> <code>{npm}</code> <code>{judul}</code> <code>{peran}</code>. Bagian dalam <code>[ ]</code> hilang bila isiannya kosong.</p>
            <label class="label">Pesan WhatsApp</label><textarea wire:model="templatWa" rows="3" class="field"></textarea>@error('templatWa')<p class="err">{{ $message }}</p>@enderror
            <label class="label mt-2">Subjek email</label><input wire:model="templatEmail" class="field">@error('templatEmail')<p class="err">{{ $message }}</p>@enderror
        </section>

        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
                <div><div class="card-title">Hari kerja</div><div class="card-sub">Dua kalender terpisah; hari libur berlaku untuk keduanya</div></div>
            </div>
            <div class="space-y-3">
                @foreach ([['hariStaf', 'Staf', 'Periode pendaftaran, verifikasi berkas'], ['hariDosen', 'Dosen', 'Slot, jadwal ujian, H-3 naskah, pengingat']] as [$prop, $judul, $ket])
                    <fieldset>
                        <legend class="text-[13px] font-semibold text-slate-700">{{ $judul }} <span class="font-normal text-slate-400">· {{ $ket }}</span></legend>
                        <div class="grid grid-cols-7 gap-1 mt-1.5 max-w-sm">
                            @foreach ($namaHari as $n => $h)
                                <label class="pilihan !px-0 justify-center"><input type="checkbox" wire:model.live="{{ $prop }}" value="{{ $n }}" class="sr-only">{{ mb_substr($h, 0, 3) }}</label>
                            @endforeach
                        </div>
                        @error($prop)<p class="err">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            </div>
        </section>

        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="clock" size="16" /></span>
                <div><div class="card-title">Periode pendaftaran</div><div class="card-sub">Dihitung dalam hari kerja staf</div></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 items-end">
                <div><label class="label">Sempro, Semhas, Sidang · hari pertama tiap bulan</label><div class="flex items-center gap-2"><input wire:model="hariAwalBulan" type="number" min="1" max="15" class="field !w-20">@error('hariAwalBulan')<p class="err">{{ $message }}</p>@enderror<span class="muted">hari kerja</span></div></div>
                <div><label class="label">Kompre · hari terakhir tiap bulan</label><div class="flex items-center gap-2"><input wire:model="hariAkhirBulan" type="number" min="1" max="15" class="field !w-20">@error('hariAkhirBulan')<p class="err">{{ $message }}</p>@enderror<span class="muted">hari kerja</span></div></div>
            </div>
            <div class="mt-4 rounded-lg ring-1 ring-inset ring-slate-100 overflow-hidden">
                <div class="px-3 py-2 bg-slate-50 text-[12px] font-semibold text-slate-500 flex items-center gap-1.5"><x-ikon n="eye" size="13" />Pratinjau (pengaturan tersimpan)</div>
                <table class="tbl">
                    <thead><tr><th>Bulan</th><th>Sempro · Semhas · Sidang</th><th>Kompre</th></tr></thead>
                    <tbody>
                    @foreach ($pratinjau as $b)
                        <tr>
                            <td class="font-semibold">{{ $b['bulan']->translatedFormat('M Y') }}</td>
                            <td class="tabular-nums whitespace-nowrap">{{ $b['ujian'] ? $b['ujian']['mulai']->translatedFormat('j M').' – '.$b['ujian']['selesai']->translatedFormat('j M') : '-' }}</td>
                            <td class="tabular-nums whitespace-nowrap">{{ $b['kompre'] ? $b['kompre']['mulai']->translatedFormat('j M').' – '.$b['kompre']['selesai']->translatedFormat('j M') : '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="sticky bottom-3 z-10 flex justify-end">
            <button class="btn shadow-lg shadow-navy/25 !h-10 !px-5 w-full sm:w-auto"><x-ikon n="check" size="16" />Simpan pengaturan</button>
        </div>
    </form>

    <section class="card xl:sticky xl:top-4">
        <div class="card-head">
            <span class="card-ikon !bg-rose-50 !text-rose-600 !ring-rose-200/60"><x-ikon n="calendar" size="16" /></span>
            <div><div class="card-title">Hari libur & cuti bersama</div><div class="card-sub">Batas waktu yang jatuh di hari libur bergeser ke hari kerja berikutnya</div></div>
        </div>
        <form wire:submit="tambahLibur" class="grid gap-2 grid-cols-2">
            <div><label class="label">Tanggal</label><input wire:model="liburTanggal" type="date" class="field">@error('liburTanggal')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Sampai (opsional)</label><input wire:model="liburSampai" type="date" class="field">@error('liburSampai')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2 flex gap-2 items-start">
                <div class="flex-1"><input wire:model="liburKet" class="field" placeholder="Keterangan, mis. Cuti bersama Natal">@error('liburKet')<p class="err">{{ $message }}</p>@enderror</div>
                <button class="btn"><x-ikon n="plus" size="16" />Tambah</button>
            </div>
        </form>
        <ul class="mt-3 divide-y divide-slate-100">
            @forelse ($libur as $l)
                <li wire:key="l{{ $l->id }}" @class(['flex items-center gap-3 py-2', 'opacity-45' => $l->tanggal->isPast() && ! $l->tanggal->isToday()])>
                    <span class="w-11 shrink-0 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-100 text-center py-1 leading-none">
                        <span class="block text-[15px] font-extrabold text-rose-700">{{ $l->tanggal->format('j') }}</span>
                        <span class="block text-[10px] font-semibold uppercase text-rose-500 mt-0.5">{{ $l->tanggal->translatedFormat('M') }}</span>
                    </span>
                    <span class="flex-1 min-w-0"><span class="block text-[13.5px] font-semibold text-slate-800 truncate">{{ $l->keterangan }}</span><span class="block text-[12px] text-slate-400">{{ $l->tanggal->translatedFormat('l, Y') }}</span></span>
                    <button wire:click="hapusLibur({{ $l->id }})" class="btn btn-ghost btn-sm btn-icon hover:!text-rose-600" title="Hapus"><x-ikon n="trash" size="15" /></button>
                </li>
            @empty
                <li><x-kosong ikon="calendar" judul="Belum ada hari libur" pesan="Tambahkan libur nasional dan cuti bersama." class="!py-6" /></li>
            @endforelse
        </ul>
    </section>
    <div class="xl:col-span-2"><livewire:pengaturan.aturan halaman="umum" /></div>
</div>
