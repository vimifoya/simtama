// PWA + push notification: daftar service worker, tombol "Aktifkan notifikasi" (opt-in per perangkat).
const meta = (n) => document.querySelector(`meta[name="${n}"]`)?.content;
const didukung = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

function keUint8(b64) {
    const pad = '='.repeat((4 - (b64.length % 4)) % 4);
    const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

async function kirim(method, body) {
    const r = await fetch('/push/langganan', {
        method,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': meta('csrf-token') },
        body: JSON.stringify(body),
    });
    if (!r.ok) throw new Error('Gagal menyimpan');
}

async function registrasi() {
    return navigator.serviceWorker.register('/sw.js', { scope: '/' });
}

async function langganan(buat) {
    const reg = await navigator.serviceWorker.ready;
    let sub = await reg.pushManager.getSubscription();
    if (!sub && buat) {
        sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keUint8(meta('push-key')) });
    }
    return sub;
}

async function perbaruiTombol() {
    const wadah = document.querySelectorAll('[data-push-wrap]');
    if (!wadah.length) return;
    let status = 'tidak';
    if (didukung() && meta('push-key')) {
        if (Notification.permission === 'denied') status = 'diblokir';
        else status = (await langganan(false).catch(() => null)) ? 'aktif' : 'mati';
    }
    wadah.forEach((w) => {
        w.querySelectorAll('[data-push-tampil]').forEach((el) => el.classList.toggle('hidden', !el.dataset.pushTampil.split(' ').includes(status)));
        const mode = w.dataset.pushWrap;
        w.classList.toggle('hidden', (mode === 'sembunyi' && status === 'tidak') || (mode === 'mati' && status !== 'mati'));
    });
}

document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-push]');
    if (!b) return;
    e.preventDefault();
    b.disabled = true;
    try {
        if (b.dataset.push === 'aktifkan') {
            if ((await Notification.requestPermission()) !== 'granted') return;
            const sub = await langganan(true);
            await kirim('POST', sub.toJSON());
        } else {
            const sub = await langganan(false);
            if (sub) {
                await kirim('DELETE', { endpoint: sub.endpoint }).catch(() => {});
                await sub.unsubscribe();
            }
        }
    } catch (err) {
        console.warn(err);
    } finally {
        b.disabled = false;
        perbaruiTombol();
    }
});

async function mulai() {
    if (!('serviceWorker' in navigator)) return;
    await registrasi().catch(() => null);
    // Perangkat yang sudah berlangganan disinkronkan ke akun yang sedang masuk (mis. ganti akun di HP yang sama).
    if (meta('push-key') && didukung() && Notification.permission === 'granted') {
        const sub = await langganan(false).catch(() => null);
        if (sub && sessionStorage.getItem('push-sinkron') !== sub.endpoint) {
            kirim('POST', sub.toJSON()).then(() => sessionStorage.setItem('push-sinkron', sub.endpoint)).catch(() => {});
        }
    }
    perbaruiTombol();
}

mulai();
document.addEventListener('livewire:navigated', perbaruiTombol);
