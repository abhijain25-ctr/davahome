// Disable and unregister Service Worker to prevent caching conflicts and ERR_FAILED
self.addEventListener('install', (e) => {
    self.skipWaiting();
});

self.addEventListener('activate', (e) => {
    self.registration.unregister();
    caches.keys().then(keys => Promise.all(keys.map(k => caches.delete(k))));
});

self.addEventListener('fetch', (e) => {
    e.respondWith(fetch(e.request));
});
