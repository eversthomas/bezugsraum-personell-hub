// Service Worker: macht die App installierbar, hält statische Dateien bereit und
// zeigt offline die Erfassungsseite. Authentifizierte Seiten und die API werden nie zwischengespeichert.
//
// Die Seite registriert /sw.js?v=<hash>. Der Hash kommt aus App\Core\Assets und ändert sich,
// sobald eine CSS-, JS- oder Schriftdatei, offline.html oder diese Datei sich ändert.
// Dadurch installiert der Browser den Worker neu. Der Cache-Name ist ph-<hash>,
// der alte Cache wird beim Aktivieren gelöscht. Asset-URLs in der Seite tragen denselben Hash.
const version = new URL(self.location.href).searchParams.get('v') || 'dev';
const CACHE = 'ph-' + version;
const OFFLINE_URL = '/offline.html';
const q = '?v=' + encodeURIComponent(version);
const FILES = [
    '/assets/css/base.css',
    '/assets/css/components.css',
    '/assets/css/shell.css',
    '/assets/css/tokens.css',
    '/assets/css/views.css',
    '/assets/fonts/atkinson-hyperlegible-next-latin-ext-wght-normal.woff2',
    '/assets/fonts/atkinson-hyperlegible-next-latin-wght-normal.woff2',
    '/assets/js/capture.js',
    '/assets/js/theme.js',
    '/offline.html',
];
const PRECACHE = FILES.map((path) => (path === OFFLINE_URL ? path : path + q));

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Statische Dateien: Netz zuerst, ohne den HTTP-Cache, bei Ausfall aus dem Zwischenspeicher.
    if (url.pathname.startsWith('/assets/')) {
        event.respondWith(
            fetch(new Request(request, { cache: 'no-cache' }))
                .then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE).then((cache) => cache.put(request, copy));
                    }
                    return response;
                })
                .catch(() => caches.match(request, { ignoreSearch: true })),
        );
        return;
    }

    // Seitenaufrufe: nie zwischenspeichern; offline kommt die Erfassungsseite
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    }
});

// Push: Nachricht anzeigen, Tippen öffnet die Seite oder holt sie in den Vordergrund
self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { title: 'Erinnerung', body: event.data ? event.data.text() : '' };
    }
    event.waitUntil(
        self.registration.showNotification(data.title || 'Erinnerung', {
            body: data.body || '',
            tag: data.tag || undefined,
            icon: '/assets/icons/icon-192.png',
            badge: '/assets/icons/icon-192.png',
            data: { url: typeof data.url === 'string' && data.url.startsWith('/') ? data.url : '/' },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/', self.location.origin).href;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if ('focus' in client) {
                    client.navigate?.(target);
                    return client.focus();
                }
            }
            return self.clients.openWindow(target);
        }),
    );
});
