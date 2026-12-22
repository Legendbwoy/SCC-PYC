const CACHE_NAME = 'scc-cyc-app-v2026-12-22-1';
const PRECACHE_URLS = [
  '/games',
  '/manifest.webmanifest',
  '/images/cyc-app-icon-180.png',
  '/images/cyc-app-icon-192.png',
  '/images/cyc-app-icon-512.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  const isGamesPage = url.pathname === '/games';
  const isBuildAsset = url.pathname.startsWith('/build/assets/') || url.pathname === '/manifest.webmanifest';

  if (isGamesPage || isBuildAsset) {
    event.respondWith(
      fetch(event.request)
        .then((response) => {
          if (response && response.ok) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy)).catch(() => {});
          }
          return response;
        })
        .catch(() => caches.match(event.request).then((cached) => cached || caches.match('/games')))
    );
    return;
  }

  // Let browser handle all other requests natively without intercepting/rejecting FetchEvent
  return;
});
