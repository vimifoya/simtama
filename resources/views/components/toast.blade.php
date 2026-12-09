@if (session('status'))
    <div x-data="{ buka: true }" x-init="setTimeout(() => buka = false, 4500)" x-show="buka" x-transition.opacity.duration.300ms
         class="fixed z-50 bottom-4 right-4 left-4 sm:left-auto sm:max-w-sm flex items-start gap-2.5 rounded-xl bg-navy text-white px-4 py-3 shadow-2xl ring-1 ring-white/10" role="status">
        <x-ikon n="check-circle" class="text-gold mt-0.5" />
        <p class="text-[13.5px] leading-snug flex-1">{{ session('status') }}</p>
        <button type="button" @click="buka = false" class="text-navy-100 hover:text-white" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
    </div>
@endif
