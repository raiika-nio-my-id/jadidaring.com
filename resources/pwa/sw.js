/* Jadidaring service worker. Network-first, no content caching.
   Only the offline fallback page (+ logo) is precached. Bump VERSION to roll a new worker.
   Also shows Web Push notifications (news / Bed Time Stories) and opens their page on click. */
const VERSION = 'v3';
const CACHE = 'jd-offline-' + VERSION;
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/marketing/images/logo-mark-light.svg'];

// Never intercepted: APIs, admin, auth/OAuth, realtime sockets, game rooms.
const SKIP = /^\/(api|admin|auth|masuk|daftar|keluar|app|apps|rt|game|sw\.js|up)(\/|$)/;

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('jd-') && k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET' || req.mode !== 'navigate') return; // sub-resources go straight to the network
  const url = new URL(req.url);
  if (url.origin !== self.location.origin || SKIP.test(url.pathname)) return;

  event.respondWith(
    fetch(req).catch(() => caches.open(CACHE).then((c) => c.match(OFFLINE_URL)).then((r) => r || Response.error()))
  );
});

// Web Push: payload {title, body, url, icon, badge, tag} (JSON). Always show something: iOS/Chrome revoke silent pushes.
self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }
  const title = data.title || 'Jadidaring';
  const url = (typeof data.url === 'string' && data.url.charAt(0) === '/') ? data.url : '/';
  event.waitUntil(self.registration.showNotification(title, {
    body: data.body || '',
    icon: data.icon || '/web-app-manifest-192x192.png?v=2',
    badge: data.badge || '/images/push-badge-96.png?v=1',
    tag: data.tag || undefined,
    renotify: !!data.tag,
    lang: 'id',
    data: { url: url }
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = new URL((event.notification.data && event.notification.data.url) || '/', self.location.origin).href;
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const c of list) {
        if (c.url === target && 'focus' in c) return c.focus();
      }
      for (const c of list) {
        if (new URL(c.url).origin === self.location.origin && 'navigate' in c) {
          return c.focus().then(() => c.navigate(target)).catch(() => self.clients.openWindow(target));
        }
      }
      return self.clients.openWindow(target);
    })
  );
});
