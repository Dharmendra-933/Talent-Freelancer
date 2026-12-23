/* Talent Freelancer service worker: installable app + offline fallback.
   Pages are always fetched fresh (network-first); static assets are cached. */
const CACHE = 'tf-v3';
const ASSETS = ['/offline.html', '/assets/css/style.css?v=15', '/assets/js/app.js?v=7', '/assets/img/logo.png', '/assets/img/icon-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ASSETS)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('tf-') && k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== self.location.origin) return;
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
    return;
  }
  // Cache only public static files. Uploaded documents and avatars stay out of Cache Storage.
  const url = new URL(req.url);
  if (url.pathname.startsWith('/assets/')) {
    e.respondWith((async () => {
      const cache = await caches.open(CACHE);
      const hit = await cache.match(req);
      if (hit && url.searchParams.has('v')) return hit;
      try {
        const response = await fetch(req);
        if (response.ok && !response.redirected) {
          await cache.put(req, response.clone()).catch(() => {});
        }
        return response;
      } catch (error) {
        if (hit) return hit;
        throw error;
      }
    })());
  }
});
