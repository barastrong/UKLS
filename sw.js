const CACHE_PREFIX = 'ukls-static-';
const CACHE_VERSION = 'v3';
const CACHE_NAME = CACHE_PREFIX + CACHE_VERSION;
const SCOPE = self.registration.scope;

const OFFLINE_HTML = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — UKLS</title><body style="margin:0;display:grid;place-items:center;min-height:100vh;background:#FECE14;color:#111827;font:16px/1.6 system-ui,sans-serif"><main style="max-width:28rem;padding:32px;text-align:center"><h1 style="font-size:1.4rem">Kamu sedang offline</h1><p>Periksa koneksi internet lalu muat ulang halaman ini.</p><button onclick="location.reload()" style="padding:12px 20px;border:1px solid #111827;border-radius:6px;background:#111827;color:#fff;font:inherit;font-weight:600">Muat ulang</button></main></body></html>';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll([
                new URL('assets/images/logo.svg', SCOPE).href,
                new URL('assets/images/pwa-192.png', SCOPE).href,
            ]))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    const assetsPath = new URL('assets/', SCOPE).pathname;

    if (url.origin === self.location.origin && url.pathname.startsWith(assetsPath)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return response;
                });
            })
        );
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => new Response(OFFLINE_HTML, {
                status: 503,
                headers: { 'Content-Type': 'text/html; charset=utf-8' },
            }))
        );
    }
});
