const CACHE = 'plantcare-shell-build-20261220084922995';
const APP_SHELL = ['/dashboard', '/manifest.webmanifest', '/icons/plantcare-192.svg', '/icons/plantcare-512.svg'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(APP_SHELL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('plantcare-shell-') && key !== CACHE).map((key) => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || new URL(event.request.url).origin !== self.location.origin) return;
    const path = new URL(event.request.url).pathname;
    if (path.startsWith('/api/') || path.startsWith('/sync/') || path.includes('/events') || path.includes('/page') || /\.(js|css|map)$/.test(path) || path.startsWith('/@vite/')) {
        event.respondWith(fetch(event.request, { cache: 'no-store' }));
        return;
    }
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).then((response) => {
            const copy = response.clone();
            caches.open(CACHE).then((cache) => cache.put(event.request, copy));
            return response;
        }).catch(() => caches.match(event.request).then((cached) => cached || caches.match('/dashboard'))));
        return;
    }
    event.respondWith(caches.match(event.request).then((cached) => cached || fetch(event.request).then((response) => {
        const copy = response.clone();
        caches.open(CACHE).then((cache) => cache.put(event.request, copy));
        return response;
    })));
});
