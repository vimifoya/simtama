@props(['name' => 'foto', 'url' => null, 'wajib' => false, 'label' => 'Foto profil'])
{{-- Pilih foto → atur posisi (geser), zoom (slider/cubit/gulir), putar → hasil persegi 600px JPEG di input tersembunyi.
     Server tetap mengompres ulang ke 400px (App\Services\FotoProfil). Tanpa Alpine agar bisa dipakai di halaman tamu. --}}
<div data-unggah-foto data-wajib="{{ $wajib ? 1 : 0 }}" {{ $attributes }}>
    <input type="hidden" name="{{ $name }}" data-keluaran>
    <div class="flex items-center gap-3">
        <div class="w-[72px] h-[72px] rounded-full overflow-hidden ring-2 ring-gold/70 bg-slate-100 shrink-0 flex items-center justify-center text-slate-400">
            <img data-pratinjau @if ($url) src="{{ $url }}" @endif alt="" class="w-full h-full object-cover {{ $url ? '' : 'hidden' }}">
            <span data-kosong class="{{ $url ? 'hidden' : '' }}"><x-ikon n="user" size="28" /></span>
        </div>
        <div class="min-w-0">
            <div class="label !mb-1">{{ $label }} @if ($wajib)<span class="text-rose-600">*</span>@endif</div>
            <label class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-gold text-navy font-bold text-[12.5px] hover:brightness-95 cursor-pointer focus-within:ring-2 focus-within:ring-navy/40">
                <x-ikon n="camera" size="14" /><span data-teks-pilih>{{ $url ? 'Ganti foto' : 'Pilih foto' }}</span>
                <input type="file" accept="image/jpeg,image/png,image/webp,image/*" class="sr-only" data-pilih>
            </label>
            <p class="text-[11.5px] text-slate-400 mt-1">Foto wajah jelas, latar polos. Otomatis dikompres.</p>
        </div>
    </div>
    <div data-editor class="hidden mt-3 rounded-xl bg-navy-950 p-3">
        <canvas data-kanvas class="block w-full max-w-[280px] aspect-square mx-auto rounded-lg touch-none cursor-grab active:cursor-grabbing select-none"></canvas>
        <div class="flex items-center gap-2 mt-3 max-w-[300px] mx-auto text-navy-100">
            <x-ikon n="minus" size="15" />
            <input type="range" min="1" max="4" step="0.01" value="1" data-zoom class="flex-1 accent-[#FFD100]" aria-label="Perbesar">
            <x-ikon n="plus" size="15" />
            <button type="button" data-putar class="ml-1 h-8 px-2.5 rounded-md bg-white/10 hover:bg-white/20 text-[12px] font-semibold text-white" title="Putar 90°">Putar</button>
        </div>
        <p class="text-[11.5px] text-navy-200 text-center mt-2">Geser foto untuk mengatur posisi. Perbesar dengan slider, cubit, atau gulir.</p>
    </div>
    <p data-galat class="err hidden"></p>
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>

@once
<script>
(() => {
    if (window.siapkanUnggahFoto) { window.siapkanUnggahFoto(); return; }
    const S = 560, OUT = 600;

    function pasang(root) {
        if (root.dataset.siap) return;
        root.dataset.siap = 1;
        const $ = (s) => root.querySelector(s);
        const out = $('[data-keluaran]'), pilih = $('[data-pilih]'), editor = $('[data-editor]'), cv = $('[data-kanvas]'),
              zoom = $('[data-zoom]'), prev = $('[data-pratinjau]'), kosong = $('[data-kosong]'), galat = $('[data-galat]');
        const ctx = cv.getContext('2d');
        cv.width = cv.height = S;
        let img = null, z = 1, x = 0, y = 0, rot = 0, base = 1, tunda = null;
        const titik = new Map();

        const ukuran = () => {
            const w = img.naturalWidth, h = img.naturalHeight;
            return rot % 180 ? [h, w] : [w, h];
        };
        const batasi = () => {
            const [w, h] = ukuran();
            const mx = Math.max(0, (w * base * z - S) / 2), my = Math.max(0, (h * base * z - S) / 2);
            x = Math.min(mx, Math.max(-mx, x));
            y = Math.min(my, Math.max(-my, y));
        };
        const lukis = (c, n) => {
            const k = n / S;
            c.save();
            c.fillStyle = '#fff';
            c.fillRect(0, 0, n, n);
            c.translate(n / 2 + x * k, n / 2 + y * k);
            c.rotate(rot * Math.PI / 180);
            c.scale(base * z * k, base * z * k);
            c.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
            c.restore();
        };
        const gambar = () => {
            if (!img) return;
            batasi();
            lukis(ctx, S);
            ctx.save();
            ctx.beginPath();
            ctx.rect(0, 0, S, S);
            ctx.arc(S / 2, S / 2, S / 2 - 8, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(11,14,46,.55)';
            ctx.fill('evenodd');
            ctx.beginPath();
            ctx.arc(S / 2, S / 2, S / 2 - 8, 0, Math.PI * 2);
            ctx.lineWidth = 3;
            ctx.strokeStyle = '#FFD100';
            ctx.stroke();
            ctx.restore();
            clearTimeout(tunda);
            tunda = setTimeout(ekspor, 180);
        };
        const ekspor = () => {
            if (!img) return;
            const c = document.createElement('canvas');
            c.width = c.height = OUT;
            lukis(c.getContext('2d'), OUT);
            out.value = c.toDataURL('image/jpeg', 0.88);
            prev.src = out.value;
            prev.classList.remove('hidden');
            kosong.classList.add('hidden');
        };
        const salah = (pesan) => {
            galat.textContent = pesan;
            galat.classList.toggle('hidden', !pesan);
        };
        const aturZoom = (nilai) => {
            z = Math.min(4, Math.max(1, nilai));
            zoom.value = z;
            gambar();
        };

        pilih.addEventListener('change', () => {
            const f = pilih.files[0];
            if (!f) return;
            if (!f.type.startsWith('image/')) return salah('Berkas harus berupa gambar (JPG/PNG).');
            if (f.size > 20 * 1024 * 1024) return salah('Foto lebih dari 20 MB. Pilih foto lain.');
            const baru = new Image();
            baru.onload = () => {
                img = baru;
                z = 1; x = 0; y = 0; rot = 0; zoom.value = 1;
                base = S / Math.min(img.naturalWidth, img.naturalHeight);
                editor.classList.remove('hidden');
                salah('');
                $('[data-teks-pilih]').textContent = 'Ganti foto';
                gambar();
                ekspor();
            };
            baru.onerror = () => salah('Foto tidak bisa dibuka. Coba format JPG atau PNG.');
            baru.src = URL.createObjectURL(f);
        });
        zoom.addEventListener('input', () => aturZoom(parseFloat(zoom.value)));
        $('[data-putar]').addEventListener('click', () => { rot = (rot + 90) % 360; gambar(); });
        cv.addEventListener('wheel', (e) => { if (!img) return; e.preventDefault(); aturZoom(z * (1 - e.deltaY * 0.0015)); }, { passive: false });

        const skala = () => S / cv.clientWidth;
        let jarakAwal = 0, zAwal = 1;
        const jarak = () => { const [a, b] = [...titik.values()]; return Math.hypot(a.x - b.x, a.y - b.y); };
        cv.addEventListener('pointerdown', (e) => {
            if (!img) return;
            cv.setPointerCapture(e.pointerId);
            titik.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (titik.size === 2) { jarakAwal = jarak(); zAwal = z; }
        });
        cv.addEventListener('pointermove', (e) => {
            const p = titik.get(e.pointerId);
            if (!p) return;
            if (titik.size === 1) {
                x += (e.clientX - p.x) * skala();
                y += (e.clientY - p.y) * skala();
            }
            titik.set(e.pointerId, { x: e.clientX, y: e.clientY });
            if (titik.size === 2 && jarakAwal) aturZoom(zAwal * jarak() / jarakAwal); else gambar();
        });
        const lepas = (e) => { titik.delete(e.pointerId); jarakAwal = 0; };
        cv.addEventListener('pointerup', lepas);
        cv.addEventListener('pointercancel', lepas);

        const form = root.closest('form');
        form?.addEventListener('submit', (e) => {
            clearTimeout(tunda);
            ekspor();
            if (root.dataset.wajib === '1' && !out.value) {
                e.preventDefault();
                salah('Foto profil wajib diunggah.');
                root.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }

    window.siapkanUnggahFoto = () => document.querySelectorAll('[data-unggah-foto]').forEach(pasang);
    window.siapkanUnggahFoto();
    document.addEventListener('DOMContentLoaded', window.siapkanUnggahFoto);
    document.addEventListener('livewire:navigated', window.siapkanUnggahFoto);
})();
</script>
@endonce
