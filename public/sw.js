// Service worker SIMTAMA: aplikasi terpasang (PWA), halaman offline, dan push notification.
const CACHE = 'simtama-v2';
const OFFLINE = '/offline.html';

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(CACHE).then((c) => c.addAll([OFFLINE, '/img/ikon-192.png'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

// Hanya navigasi halaman yang ditangani: gagal jaringan → halaman offline. Data selalu dari server.
self.addEventListener('fetch', (e) => {
    if (e.request.mode !== 'navigate' || e.request.method !== 'GET') return;
    e.respondWith(fetch(e.request).catch(() => caches.match(OFFLINE)));
});

self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) { d = { title: 'SIMTAMA', body: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(d.title || 'SIMTAMA', {
        body: d.body || '',
        icon: d.icon || '/img/ikon-192.png',
        badge: d.badge || '/img/badge-96.png',
        tag: d.tag,
        data: d.data || {},
        lang: 'id',
    }));
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) || '/notifikasi';
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((ws) => {
        for (const w of ws) {
            if (new URL(w.url).origin === self.location.origin && 'focus' in w) {
                return w.focus().then(() => w.navigate(url));
            }
        }
        return self.clients.openWindow(url);
    }));
});
