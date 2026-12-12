// Tur interaktif (driver.js). Langkah diambil dari server (App\Support\Tur) lewat GET {tur-url}/{kunci}.
// Mulai: event window "tur-mulai" {kunci}, parameter ?tur=kunci, atau #tur-auto[data-kunci] (pengenalan login pertama).
import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

const HP = () => window.innerWidth < 1024;
const info = () => document.getElementById('tur-auto');
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function terlihat(el) {
    if (!el) return false;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0 && getComputedStyle(el).visibility !== 'hidden';
}
const diLaci = (el) => !!el?.closest('aside');
function laciTertutup() {
    const a = document.querySelector('aside');
    return !!a && a.getBoundingClientRect().right <= 1;
}

function cari(sel) {
    if (!sel) return null;
    if (sel.startsWith('teks:')) {
        const t = sel.slice(5).trim().toLowerCase();
        const kandidat = document.querySelectorAll('main button, main a, main label, main h2, main h3, main .card-title, main summary, main th, main [role=tab]');
        let pas = null;
        for (const el of kandidat) {
            const isi = el.textContent.replace(/\s+/g, ' ').trim().toLowerCase();
            if (!isi.includes(t) || !terlihat(el)) continue;
            if (isi === t) return el;
            pas ??= el;
        }
        return pas;
    }
    for (const el of document.querySelectorAll(sel)) {
        if (terlihat(el)) return el;
    }
    return null;
}

let berjalan = null;

async function mulai(kunci, catat = false) {
    const dasar = info()?.dataset.url;
    if (!dasar || !kunci) return;
    let data;
    try {
        const r = await fetch(`${dasar}/${encodeURIComponent(kunci)}`, { headers: { Accept: 'application/json' } });
        if (!r.ok) return;
        data = await r.json();
    } catch {
        return;
    }
    const langkah = data.langkah
        .map((l) => ({ ...l, node: cari(l.el) }))
        .filter((l) => !l.el || l.node);
    if (!langkah.length) {
        langkah.push({ el: null, judul: data.judul, teks: 'Bagian yang dijelaskan tur ini belum tampil di halaman ini.' });
    }

    berjalan?.destroy();
    const tutupLaci = () => HP() && window.dispatchEvent(new CustomEvent('tutup-laci'));
    const d = driver({
        showProgress: langkah.length > 1,
        progressText: '{{current}} dari {{total}}',
        nextBtnText: 'Lanjut',
        prevBtnText: 'Kembali',
        doneBtnText: 'Selesai',
        overlayColor: '#0b1030',
        overlayOpacity: 0.55,
        stagePadding: 6,
        stageRadius: 10,
        popoverClass: 'tur-simtama',
        steps: langkah.map((l) => ({
            element: l.node ?? undefined,
            popover: { title: l.judul, description: l.teks },
            onHighlightStarted: (el) => {
                if (!HP()) return;
                if (el && diLaci(el) && laciTertutup()) {
                    window.dispatchEvent(new CustomEvent('buka-laci'));
                    setTimeout(() => d.refresh(), 260);
                } else if (!diLaci(el)) {
                    tutupLaci();
                }
            },
        })),
        onDestroyed: () => {
            tutupLaci();
            berjalan = null;
            if (catat) {
                fetch(`${dasar}/${encodeURIComponent(kunci)}/selesai`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } }).catch(() => {});
            }
        },
    });
    berjalan = d;
    d.drive();
}

window.simtamaTur = mulai;
window.addEventListener('tur-mulai', (e) => setTimeout(() => mulai(e.detail?.kunci), 150));

function otomatis() {
    const url = new URL(window.location.href);
    const minta = url.searchParams.get('tur');
    if (minta) {
        url.searchParams.delete('tur');
        history.replaceState(history.state, '', url.toString());
        setTimeout(() => mulai(minta), 450);
        return;
    }
    const auto = info()?.dataset.kunci;
    if (auto) setTimeout(() => mulai(auto, true), 700);
}

// Pindah halaman (mis. mengklik menu yang sedang disorot) menutup tur, lalu sisa kunci klik driver.js dibersihkan.
function bersihkan() {
    try { berjalan?.destroy(); } catch { berjalan = null; }
    const kelas = ['driver-active', 'driver-fade', 'driver-simple', 'driver-no-scroll', 'driver-page-interactive'];
    document.documentElement.classList.remove(...kelas);
    document.body?.classList.remove(...kelas);
    document.querySelectorAll('.driver-layer, .driver-overlay, .driver-popover').forEach((el) => el.remove());
    document.querySelectorAll('.driver-active-element, .driver-no-interaction, .driver-active-element-raised').forEach((el) =>
        el.classList.remove('driver-active-element', 'driver-no-interaction', 'driver-active-element-raised'));
}
document.addEventListener('livewire:navigating', bersihkan);
window.addEventListener('pagehide', bersihkan);

let sudah = false;
document.addEventListener('livewire:navigated', () => { sudah = true; if (!berjalan) bersihkan(); otomatis(); });
document.addEventListener('DOMContentLoaded', () => setTimeout(() => { if (!sudah) otomatis(); }, 50));
