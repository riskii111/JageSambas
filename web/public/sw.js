const CACHE_NAME = 'jagesambas-offline-v2';
const OFFLINE_ASSETS = [
    '/offline.html',
    '/images/logo.png',
    '/css/native-polish.css',
    '/panduan-siaga',
    '/posko-evakuasi',
];
const OFFLINE_PAGES = new Set(['/panduan-siaga', '/posko-evakuasi']);

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => Promise.allSettled(OFFLINE_ASSETS.map((asset) => cache.add(asset))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname.startsWith('/api/')) return;

    // Navigasi HTML Laravel selalu network-first; halaman panduan & posko ikut di-cache untuk darurat offline.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok && OFFLINE_PAGES.has(url.pathname)) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(url.pathname, copy));
                    }
                    return response;
                })
                .catch(async () => {
                    if (OFFLINE_PAGES.has(url.pathname)) {
                        const cachedPage = await caches.match(url.pathname);
                        if (cachedPage) return cachedPage;
                    }
                    return caches.match('/offline.html');
                })
        );
        return;
    }

    if (url.pathname === '/images/logo.png' || url.pathname === '/css/native-polish.css') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return response;
                })
                .catch(() => caches.match(request))
        );
    }
});

self.addEventListener('push', (event) => {
    if (!event.data) return;

    let payload = {};
    try {
        payload = event.data.json();
    } catch {
        payload = { title: 'Peringatan JageSambas', body: event.data.text() };
    }

    const title = payload.title || 'Peringatan Siaga JageSambas';
    const options = {
        body: payload.body || 'Pembaruan kondisi kewaspadaan banjir Kabupaten Sambas.',
        icon: '/images/logo.png',
        badge: '/images/logo.png',
        tag: payload.tag || 'jagesambas-alert',
        renotify: true,
        data: {
            url: payload.url || '/notifikasi',
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/notifikasi';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if ('focus' in client) {
                    client.focus();
                    if ('navigate' in client) {
                        return client.navigate(targetUrl);
                    }
                    return client;
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
            return null;
        })
    );
});
