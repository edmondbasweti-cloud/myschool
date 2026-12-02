const CACHE_NAME = 'ebas-pwa-v3';
const PRECACHE_URLS = [
    '/manifest.json',
    '/assets/images/icon-192.png',
    '/assets/images/icon-512.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => Promise.all(
                cacheNames
                    .filter((cacheName) => cacheName !== CACHE_NAME)
                    .map((cacheName) => caches.delete(cacheName))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);
    const isPublicAsset = event.request.method === 'GET'
        && requestUrl.origin === self.location.origin
        && /^\/(?:assets|css|js)\//.test(requestUrl.pathname);

    if (!isPublicAsset) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then((cachedResponse) => {
            if (cachedResponse) {
                return cachedResponse;
            }

            return fetch(event.request).then((response) => {
                if (!response.ok) {
                    return response;
                }

                return caches.open(CACHE_NAME)
                    .then((cache) => cache.put(event.request, response.clone()))
                    .then(() => response);
            });
        })
    );
});
