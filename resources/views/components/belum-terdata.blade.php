{{-- Akun berperan Mahasiswa/Dosen yang belum punya data master: menu belum bisa tampil lengkap. --}}
@php
    $wa = \App\Support\KontakProdi::wa();
    $email = pengaturan('prodi.email');
    $telp = pengaturan('prodi.telepon');
@endphp
<section class="card ring-rose-200 bg-rose-50/40">
    <div class="flex items-start gap-3">
        <span class="card-ikon !bg-rose-100 !text-rose-700 !ring-rose-200"><x-ikon n="alert" size="16" /></span>
        <div class="min-w-0 flex-1">
            <div class="card-title">Data kamu belum lengkap di sistem</div>
            <p class="text-[13px] text-slate-600 mt-0.5">Hubungi staf prodi agar datamu dilengkapi. Setelah itu menu kamu akan muncul lengkap.</p>
            @if ($wa || $email || $telp)
                <div class="flex flex-wrap gap-2 mt-2.5">
                    @if ($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-soft"><x-ikon n="phone" size="14" />WhatsApp prodi</a>
                    @elseif ($telp)<span class="chip chip-info"><x-ikon n="phone" size="13" />{{ $telp }}</span>@endif
                    @if ($email)<a href="mailto:{{ $email }}" class="btn btn-sm btn-soft"><x-ikon n="mail" size="14" />{{ $email }}</a>@endif
                </div>
            @endif
        </div>
    </div>
</section>
