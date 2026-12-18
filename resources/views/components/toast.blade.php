{{-- Notifikasi singkat: dari session('status') saat halaman dimuat, atau event browser "toast" setelah aksi Livewire. --}}
<div x-data="{ buka: false, pesan: '', t: null,
        tampil(p) { if (!p) return; this.pesan = p; this.buka = true; clearTimeout(this.t); this.t = setTimeout(() => this.buka = false, 4500) } }"
     x-init="tampil(@js(session('status')))"
     @toast.window="tampil($event.detail.pesan ?? $event.detail[0]?.pesan ?? $event.detail)"
     x-show="buka" x-cloak x-transition.opacity.duration.300ms
     class="fixed z-[55] bottom-[calc(4.5rem+env(safe-area-inset-bottom))] right-3 left-3 sm:bottom-[calc(5.5rem+env(safe-area-inset-bottom))] sm:right-5 sm:left-auto sm:max-w-sm flex items-start gap-2.5 rounded-xl bg-navy text-white px-4 py-3 shadow-2xl ring-1 ring-white/10" role="status" aria-live="polite">
    <x-ikon n="check-circle" class="text-gold mt-0.5" />
    <p class="text-[13.5px] leading-snug flex-1" x-text="pesan"></p>
    <button type="button" @click="buka = false" class="text-navy-100 hover:text-white" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
</div>
