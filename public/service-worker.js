const CACHE_NAME = 'resculuma-reporter-v1';
const APP_SHELL = ['/laporan-warga'];

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE_NAME);
        await cache.addAll(APP_SHELL);
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((key) => key.startsWith('resculuma-reporter-') && key !== CACHE_NAME).map((key) => caches.delete(key)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Always prefer fresh HTML so Laravel can issue a current CSRF token.
    if (request.mode === 'navigate' && url.pathname === '/laporan-warga') {
        event.respondWith((async () => {
            try {
                const response = await fetch(request);
                if (response.ok) {
                    const cache = await caches.open(CACHE_NAME);
                    await cache.put('/laporan-warga', response.clone());
                }
                return response;
            } catch {
                return (await caches.match('/laporan-warga')) || Response.error();
            }
        })());
    }
});
