// Pasang aplikasi (PWA) 1 klik: Android & desktop Chromium lewat beforeinstallprompt; iPhone/iPad & Safari Mac lewat petunjuk.
let tunda = null;

const terpasang = () => matchMedia('(display-mode: standalone)').matches || matchMedia('(display-mode: window-controls-overlay)').matches || navigator.standalone === true;
const ios = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
const safariMac = () => /Macintosh/.test(navigator.userAgent) && /Safari\//.test(navigator.userAgent) && !/Chrome|Chromium|Edg|OPR|Firefox/.test(navigator.userAgent);

function status() {
    if (terpasang() || localStorage.getItem('pasang-selesai')) return 'terpasang';
    if (tunda) return 'siap';
    if (ios()) return 'ios';
    if (safariMac()) return 'mac';
    return 'tidak';
}

function perbarui() {
    const s = status();
    document.documentElement.dataset.pasangStatus = s;
    const tampil = s === 'siap' || s === 'ios' || s === 'mac';
    document.querySelectorAll('[data-pasang-wrap]').forEach((el) => {
        const banner = el.dataset.pasangWrap === 'banner';
        el.classList.toggle('hidden', !tampil || (banner && localStorage.getItem('pasang-banner-tutup')));
    });
}

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    tunda = e;
    localStorage.removeItem('pasang-selesai');
    perbarui();
});

window.addEventListener('appinstalled', () => {
    tunda = null;
    localStorage.setItem('pasang-selesai', '1');
    perbarui();
});

document.addEventListener('click', async (e) => {
    const tutup = e.target.closest('button[data-pasang-tutup]');
    if (tutup) {
        localStorage.setItem('pasang-banner-tutup', '1');
        perbarui();
        return;
    }
    const b = e.target.closest('button[data-pasang]');
    if (!b) return;
    e.preventDefault();
    const s = status();
    if (s === 'siap') {
        const p = tunda;
        tunda = null;
        await p.prompt();
        const { outcome } = await p.userChoice;
        if (outcome === 'accepted') localStorage.setItem('pasang-selesai', '1');
        perbarui();
    } else if (s === 'ios' || s === 'mac') {
        window.dispatchEvent(new CustomEvent('pasang-petunjuk', { detail: { mode: s } }));
    }
});

// Pintasan aplikasi: /dashboard?tanya=1 membuka Asisten.
function aksiUrl() {
    const url = new URL(location.href);
    if (url.searchParams.get('tanya') === '1' && window.Livewire) {
        window.Livewire.dispatch('asisten-buka');
        url.searchParams.delete('tanya');
        history.replaceState(history.state, '', url.pathname + (url.search || '') + url.hash);
    }
}

perbarui();
document.addEventListener('livewire:navigated', () => { perbarui(); aksiUrl(); });
document.addEventListener('livewire:initialized', aksiUrl);
