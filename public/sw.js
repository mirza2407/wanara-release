const CACHE_NAME = 'wanara-shell-v4';
const DATA_CACHE = 'wanara-data-v6';

const CORE_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/icons/icon.svg',
];

// Install Event: Pra-cache shell aset penting
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(CORE_ASSETS).catch((err) => {
                console.warn('Gagal memuat beberapa shell asset WANARA ke cache:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

// Activate Event: Bersihkan cache versi lama
self.addEventListener('activate', (event) => {
    const validCaches = [CACHE_NAME, DATA_CACHE];
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (/^(wanara|pyroguard)-/.test(key) && !validCaches.includes(key)) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch Event: Aset lokal dan data zona
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Ubin lintas asal mengikuti cache HTTP bawaan peramban dan kebijakan penyedia.
    if (url.origin !== self.location.origin) return;
    if (request.mode !== 'navigate'
        && !/^\/(build|icons|api\/v1)\//.test(url.pathname)) return;
    if (request.method !== 'GET' || url.pathname.startsWith('/admin') || url.pathname.startsWith('/petugas') || url.pathname.startsWith('/api/v1/geospatial')) {
        return;
    }

    // Jangan ulangi label cuaca segar dari cache ketika jaringan terputus.
    if (/^\/api\/v1\/(zones|forecast|weather-history|hotspots|tourism-zones|tourism-pois)(\/|$)/.test(url.pathname)) {
        event.respondWith(fetch(request, { cache: 'no-store' }).catch(() => Response.json({
            status: 'luring', offline: true, pesan: url.pathname.endsWith('/tourism-pois') ? 'POI tidak dapat dimuat saat luring.' : 'DATA CUACA BELUM TERSEDIA'
        }, { status: 503 })));
        return;
    }

    // 2. Cache untuk data logistik.
    if (url.pathname.startsWith('/api/v1/')) {
        event.respondWith(
            fetch(request).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200) {
                    const copy = networkResponse.clone();
                    caches.open(DATA_CACHE).then((cache) => cache.put(request, copy));
                }
                return networkResponse;
            }).catch(() => {
                return caches.match(request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    return new Response(JSON.stringify({
                        status: 'luring',
                        pesan: 'Anda sedang luring. Menampilkan status tersimpan terakhir.',
                        offline: true
                    }), {
                        headers: { 'Content-Type': 'application/json' }
                    });
                });
            })
        );
        return;
    }

    // 3. Tangani Navigasi Halaman HTML
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => {
                return caches.match(request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    return caches.match('/offline.html');
                });
            })
        );
        return;
    }

    // 4. Default: Stale While Revalidate untuk aset statis internal
    event.respondWith(
        caches.match(request).then((cachedResponse) => {
            const fetchPromise = fetch(request).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200 && request.method === 'GET') {
                    const copy = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                }
                return networkResponse;
            }).catch(() => cachedResponse);

            return cachedResponse || fetchPromise;
        })
    );
});
