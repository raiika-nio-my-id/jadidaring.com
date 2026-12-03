/* Jadidaring service worker. Network-first, no content caching.
   Only the offline fallback page (+ logo) is precached. Bump VERSION to roll a new worker.
   Also shows Web Push notifications (news / Bed Time Stories) and opens their page on click. */
const VERSION = 'v4';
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

// Quiet hours use the device's local clock (not the server). 21:00–06:59 is silent; 07:00–20:59 is unchanged.
// Exported for unit tests via the same source file (see tests/js/quiet-hours.test.cjs).
const QUIET_HOUR_START = 21; // inclusive
const QUIET_HOUR_END = 7;    // exclusive — 07:00 is loud again
const QUIET_HOUR_NOTE = '🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)';

function isQuietHour(now) {
  const h = (now instanceof Date ? now : new Date()).getHours();
  return h >= QUIET_HOUR_START || h < QUIET_HOUR_END;
}

function pushNotificationInit(data, now) {
  const quiet = isQuietHour(now);
  let body = data.body || '';
  if (quiet) body = body ? (body + '\n' + QUIET_HOUR_NOTE) : QUIET_HOUR_NOTE;
  const options = {
    body: body,
    icon: data.icon || '/web-app-manifest-192x192.png?v=2',
    badge: data.badge || '/images/push-badge-96.png?v=1',
    tag: data.tag || undefined,
    renotify: quiet ? false : !!data.tag,
    lang: 'id',
    data: { url: (typeof data.url === 'string' && data.url.charAt(0) === '/') ? data.url : '/' }
  };
  if (quiet) {
    options.silent = true;
    options.vibrate = [];
  }
  return { title: data.title || 'Jadidaring', options: options };
}

// Web Push: payload {title, body, url, icon, badge, tag} (JSON). Always show something: iOS/Chrome revoke silent pushes.
self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }
  const shown = pushNotificationInit(data, new Date());
  event.waitUntil(self.registration.showNotification(shown.title, shown.options));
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
