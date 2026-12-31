// Menu samping dibangun ulang server tiap pindah halaman (sorotan & lencana ikut berubah),
// jadi posisi gulirnya disimpan sebelum pindah lalu dipulihkan, agar tidak terasa "refresh".
const KUNCI = 'menu.gulir';

const nav = () => document.querySelector('nav[data-tur="menu"]');

document.addEventListener('livewire:navigating', () => {
    const el = nav();
    if (el) sessionStorage.setItem(KUNCI, String(el.scrollTop));
});

function pulihkan() {
    const el = nav();
    if (!el) return;
    const y = Number(sessionStorage.getItem(KUNCI) || 0);
    if (y) el.scrollTop = y;

    // Pastikan menu yang aktif tetap terlihat (mis. dibuka dari tautan di luar menu).
    const aktif = el.querySelector('.navlink-on');
    if (aktif) {
        const a = aktif.getBoundingClientRect();
        const n = el.getBoundingClientRect();
        if (a.top < n.top || a.bottom > n.bottom) aktif.scrollIntoView({ block: 'nearest' });
    }
}

document.addEventListener('livewire:navigated', pulihkan);
