@php
    use App\Enums\StatusKompre as S;
    $langkah = function ($k) {
        $s = $k?->status;
        $urut = [S::Diajukan, S::DisetujuiPa, S::Peserta];
        $pos = match ($s) { null => -1, S::Diajukan, S::Perbaikan => 0, S::DisetujuiPa => 1, S::Peserta => $k->jadwal ? 3 : 2, S::Lulus, S::TidakLulus => 5 };
        $st = fn ($i) => $pos > $i ? 'selesai' : ($pos === $i ? 'aktif' : 'nanti');
        return [
            ['Daftar', $s === S::Perbaikan ? 'gagal' : ($pos >= 0 ? 'selesai' : 'aktif'), $k?->periode?->label()],
            ['Dosen PA', $s === S::Perbaikan ? 'nanti' : $st(0), $k?->pa_at?->translatedFormat('j M')],
            ['Verifikasi staf', $st(1), $k?->diverifikasi_at?->translatedFormat('j M')],
            ['Jadwal', $st(2), $k?->jadwal?->translatedFormat('j M')],
            ['Nilai', $s === S::TidakLulus ? 'gagal' : ($s === S::Lulus ? 'selesai' : $st(3)), $k?->nilai_akhir !== null ? number_format($k->nilai_akhir, 1, ',', '.') : null],
        ];
    };
@endphp
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        {{-- Status saat ini --}}
        <section class="card relative overflow-hidden">
            <div class="flex flex-wrap items-start gap-3 mb-4">
                <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="clipboard" size="19" /></span>
                <div class="min-w-0 flex-1">
                    <div class="card-title">{{ $kini ? 'Pendaftaran '.$kini->periode->label() : 'Belum mendaftar Kompre' }}</div>
                    <div class="card-sub">{{ $kini ? $kini->kbk.' · '.$kini->tema : 'Daftar pada akhir bulan, saat periode Kompre dibuka.' }}</div>
                </div>
                @if ($kini)<x-status-chip :status="$kini->status" />@endif
            </div>
            <x-langkah :langkah="$langkah($kini)" />

            @if ($kini?->status === S::Perbaikan && $kini->catatan)
                <div class="mt-4 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2.5 text-[13px] text-rose-800 flex gap-2">
                    <x-ikon n="alert" size="16" class="mt-0.5" /><div><strong>Catatan perbaikan:</strong> {{ $kini->catatan }}
                    @unless ($bisaPerbaiki)<div class="text-[12px] mt-0.5 text-rose-700">{{ today()->gt($kini->periode->tutup) ? 'Periode pendaftaran sudah lewat. Daftar kembali pada periode berikutnya.' : 'Perbaikan dapat dikirim saat periode dibuka ('.$kini->periode->rentang().').' }}</div>@endunless</div>
                </div>
            @endif
            @if ($kini?->status === S::Peserta)
                <dl class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2"><dt class="eyebrow">Jadwal</dt><dd class="font-semibold text-navy text-[13.5px]">{{ $kini->jadwal?->translatedFormat('D, j M Y · H:i') ?? 'Menunggu penjadwalan' }}</dd></div>
                    <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2"><dt class="eyebrow">Ruang</dt><dd class="font-semibold text-navy text-[13.5px]">{{ $kini->ruang ?? '-' }}</dd></div>
                    <div class="col-span-2 sm:col-span-1 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2"><dt class="eyebrow">Penguji KBK</dt><dd class="font-semibold text-navy text-[13.5px] truncate">{{ $kini->penguji?->nama_lengkap ?? '-' }}</dd></div>
                </dl>
            @endif
            @if (in_array($kini?->status, [S::Lulus, S::TidakLulus], true) && ! $kini->data_lama)
                <div class="mt-4 flex flex-wrap items-center gap-3 rounded-xl {{ $kini->status === S::Lulus ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200' }} ring-1 ring-inset px-3 py-2.5">
                    <span class="text-[26px] font-extrabold tabular-nums {{ $kini->status === S::Lulus ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format($kini->nilai_akhir, 2, ',', '.') }}</span>
                    <span class="text-[12.5px] text-slate-600 leading-snug">Klaster 1: <strong>{{ number_format($kini->nilai_klaster1, 1, ',', '.') }}</strong> · Klaster 2: <strong>{{ number_format($kini->nilai_klaster2, 1, ',', '.') }}</strong><br>Lulus bila nilai akhir ≥ {{ pengaturan('kompre.nilai_lulus') }} (50% K1 + 50% K2)</span>
                    @if ($kini->status === S::Lulus)<a href="{{ route('mahasiswa.skripsi') }}" wire:navigate class="btn btn-gold btn-sm sm:ml-auto"><x-ikon n="send" size="14" />Ajukan judul</a>@endif
                </div>
            @endif

            @if ($bisaDaftar && ! $form)
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <span class="chip chip-ok"><span class="dot"></span>Dibuka sampai {{ $dibuka->tutup->translatedFormat('j M') }}</span>
                    <button wire:click="buka" class="btn btn-gold ml-auto"><x-ikon n="{{ $bisaPerbaiki ? 'pencil' : 'plus' }}" size="16" />{{ $bisaPerbaiki ? 'Perbaiki & kirim ulang' : 'Daftar Kompre' }}</button>
                </div>
            @elseif (! $kini?->status?->berjalan() && $hambatan && $kini?->status !== S::Lulus)
                <ul class="mt-4 pt-3 border-t border-slate-100 space-y-1">
                    @foreach ($hambatan as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach
                </ul>
                @if (collect($hambatan)->contains(fn ($h) => str_starts_with($h, 'SKS lulus') || str_starts_with($h, 'IPK')) && app(\App\Services\LayananAkademik::class)->bisaPerbarui($m))
                    <a href="{{ route('mahasiswa.akademik') }}" wire:navigate class="btn btn-ghost btn-sm mt-2"><x-ikon n="refresh" size="14" />Perbarui data akademik</a>
                @endif
            @endif
        </section>

        @if ($form)
            <x-form-panel wire:submit="kirim" judul="Formulir pendaftaran Kompre" ikon="clipboard">
                @error('form')<p class="err mb-2">{{ $message }}</p>@enderror
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <span class="label">Pilihan KBK (penentu penguji Klaster 2)</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                            @foreach (pengaturan('kbk.daftar') as $k)
                                <label class="pilihan !rounded-lg"><input type="radio" wire:model="kbk" value="{{ $k }}" class="text-navy focus:ring-navy-600">{{ $k }}</label>
                            @endforeach
                        </div>
                        @error('kbk')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2"><label class="label">Tema skripsi sementara</label><input wire:model="tema" class="field" placeholder="mis. Deteksi intrusi jaringan berbasis pembelajaran mesin">@error('tema')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="label">Fokus (opsional)</label><textarea wire:model="fokus" rows="2" class="field" placeholder="Fokus atau rencana metode, boleh berubah saat pengajuan judul"></textarea></div>
                    <div class="sm:col-span-2">
                        <span class="label">Transkrip / KHS terbaru (PDF)</span>
                        <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-3 cursor-pointer hover:border-navy-300 hover:bg-navy-50/40">
                            <span class="w-9 h-9 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center"><x-ikon n="upload" size="17" /></span>
                            <span class="min-w-0"><span class="block text-[13px] font-semibold text-navy truncate">{{ $transkrip ? $transkrip->getClientOriginalName() : 'Pilih berkas PDF' }}</span><span class="block text-[11.5px] text-slate-400">maks {{ $maksMb }} MB{{ $bisaPerbaiki ? ' · kosongkan bila tidak diganti' : '' }}</span></span>
                            <input type="file" wire:model="transkrip" accept="application/pdf" class="sr-only">
                        </label>
                        <div wire:loading wire:target="transkrip" class="muted mt-1 flex items-center gap-1.5"><x-ikon n="refresh" size="14" class="animate-spin" />Mengunggah…</div>
                        @error('transkrip')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <label class="sm:col-span-2 flex gap-2 items-start rounded-lg bg-gold-50/60 ring-1 ring-inset ring-gold/30 px-3 py-2.5 text-[13px] text-slate-700 cursor-pointer">
                        <input type="checkbox" wire:model="pernyataan" class="cek mt-0.5">
                        <span>Saya menyatakan tidak memiliki nilai <strong>D atau E</strong>, sudah lulus Metodologi Penelitian minimal C, dan data yang saya isi benar.</span>
                    </label>
                    @error('pernyataan')<p class="err sm:col-span-2 -mt-2">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                    <button class="btn" wire:loading.attr="disabled" wire:target="transkrip,kirim"><x-ikon n="send" size="15" />Kirim ke Dosen PA</button>
                    <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                </div>
            </x-form-panel>
        @endif

        @if ($riwayat->count() > 1 || ($riwayat->count() === 1 && ! $kini))
            <div class="tbl-wrap">
                <div class="px-4 pt-3 pb-2 card-title">Riwayat</div>
                <table class="tbl tbl-r">
                    <thead><tr><th>Periode</th><th>KBK</th><th>Status</th><th class="text-right">Nilai</th></tr></thead>
                    <tbody>
                    @foreach ($riwayat as $r)
                        <tr wire:key="r{{ $r->id }}">
                            <td class="td-utama font-semibold text-slate-800">{{ $r->periode->label() }}</td>
                            <td data-label="KBK" class="td-lebar text-slate-600">{{ $r->kbk }}</td>
                            <td data-label="Status"><x-status-chip :status="$r->status" /></td>
                            <td data-label="Nilai" class="text-right tabular-nums font-semibold">{{ $r->nilai_akhir !== null ? number_format($r->nilai_akhir, 2, ',', '.') : '-' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="flex flex-col gap-4 min-w-0">
        <section class="card !p-0 overflow-hidden">
            <div class="px-4 py-3 bg-gradient-to-r from-gold-50 to-white border-b border-gold/30 flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-gold text-navy flex items-center justify-center"><x-ikon n="calendar" size="16" /></span>
                <div class="flex-1 min-w-0">
                    <div class="text-[14px] font-bold text-navy leading-tight">Periode {{ $berikutnya?->label() ?? '-' }}</div>
                    <div class="text-[12px] text-slate-500">{{ $berikutnya?->rentang() ?? 'Belum ada hari kerja' }}</div>
                </div>
                @if ($dibuka)<span class="chip chip-ok"><span class="dot"></span>Dibuka</span>@else<span class="chip chip-neutral">Ditutup</span>@endif
            </div>
            <ul class="px-4 py-2 divide-y divide-slate-100">
                @foreach ($syarat as [$label, $ok, $nilai])
                    <li class="flex items-center gap-2.5 py-2">
                        <span @class(['w-6 h-6 rounded-full flex items-center justify-center shrink-0', 'bg-emerald-50 text-emerald-600' => $ok, 'bg-rose-50 text-rose-600' => ! $ok])><x-ikon :n="$ok ? 'check' : 'x'" size="13" stroke="3" /></span>
                        <span class="flex-1 min-w-0 text-[13px] text-slate-700">{{ $label }}</span>
                        <span class="text-[12px] font-semibold text-slate-500 truncate max-w-[45%]">{{ $nilai }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-100 text-[11.5px] text-slate-500 leading-snug">Ujian dijadwalkan awal bulan berikutnya: Klaster 1 tertulis (MK wajib), Klaster 2 lisan oleh dosen KBK. Nilai akhir 50% + 50%, lulus ≥ {{ pengaturan('kompre.nilai_lulus') }}.</p>
        </section>
    </div>
</div>
