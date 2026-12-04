/* Jadidaring service worker. Network-first, no content caching.
   Only the offline fallback page (+ logo) is precached. Bump VERSION to roll a new worker.
   Also shows Web Push notifications (news / Bed Time Stories) and opens their page on click. */
const VERSION = 'v7';
const CACHE = 'jd-offline-' + VERSION;
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/marketing/images/logo-mark-light.svg'];
const SETTINGS_URL = '/notifikasi';
const UNSUBSCRIBE_API = '/api/push/unsubscribe';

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
// Exported for unit tests via the same source file (see tests/js/quiet-hours.test.cjs and tests/js/push-grouping.test.cjs).
const QUIET_HOUR_START = 21; // inclusive
const QUIET_HOUR_END = 7;    // exclusive — 07:00 is loud again
const QUIET_HOUR_NOTE = '🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)';

function isQuietHour(now) {
  const h = (now instanceof Date ? now : new Date()).getHours();
  return h >= QUIET_HOUR_START || h < QUIET_HOUR_END;
}

function safeUrl(url) {
  return (typeof url === 'string' && url.charAt(0) === '/') ? url : '/';
}

function pushActions() {
  return [
    { action: 'settings', title: 'Atur topik' },
    { action: 'unsubscribe', title: 'Berhenti' }
  ];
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
    data: {
      url: safeUrl(data.url),
      kind: data.kind || undefined
    }
  };
  if (!data.noActions) options.actions = pushActions();
  if (quiet) {
    options.silent = true;
    options.vibrate = [];
  }
  return { title: data.title || 'Jadidaring', options: options };
}

// One notification per article. The unique tag comes from the payload (jd-berita-<id> / jd-dongeng-<id>)
// so Android can group them natively without this worker collapsing earlier items.
function shownFromPayload(data, now) {
  data = data || {};
  return pushNotificationInit({
    title: data.title || 'Jadidaring',
    body: data.body || '',
    url: data.url,
    icon: data.icon,
    badge: data.badge,
    tag: data.tag,
    kind: data.kind,
    noActions: data.noActions
  }, now);
}

function unsubscribedConfirmation() {
  return {
    title: 'Notifikasi Jadidaring dimatikan',
    options: {
      body: 'Mau nyalakan lagi? Tap di sini.',
      icon: '/web-app-manifest-192x192.png?v=2',
      badge: '/images/push-badge-96.png?v=1',
      tag: 'jd-unsubscribed',
      renotify: false,
      silent: true,
      vibrate: [],
      lang: 'id',
      data: { url: SETTINGS_URL, kind: 'unsubscribed' }
    }
  };
}

function openClient(path) {
  const target = new URL(safeUrl(path), self.location.origin).href;
  return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
    for (const c of list) {
      if (c.url === target && 'focus' in c) return c.focus();
    }
    for (const c of list) {
      if (new URL(c.url).origin === self.location.origin && 'navigate' in c) {
        return c.focus().then(() => c.navigate(target)).catch(() => self.clients.openWindow(target));
      }
    }
    return self.clients.openWindow(target);
  });
}

function unsubscribeFromNotification() {
  return (async () => {
    let sub = null;
    try { sub = await self.registration.pushManager.getSubscription(); } catch (e) {}
    const endpoint = sub && sub.endpoint;
    if (endpoint) {
      try {
        await fetch(UNSUBSCRIBE_API, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({ endpoint: endpoint })
        });
      } catch (e) {}
    }
    if (sub) {
      try { await sub.unsubscribe(); } catch (e) {}
    }
    try {
      const all = await self.registration.getNotifications();
      all.forEach(function (n) { try { n.close(); } catch (e) {} });
    } catch (e) {}
    const conf = unsubscribedConfirmation();
    await self.registration.showNotification(conf.title, conf.options);
  })();
}


// If actions / a large data payload can't be shown, fall back to a minimal notification
// so Chrome does not treat the push as silent (and the reader still sees the headline).
function fallbackShowOptions(options) {
  const o = Object.assign({}, options || {});
  delete o.actions;
  delete o.vibrate;
  const data = o.data && typeof o.data === 'object' ? o.data : {};
  o.data = { url: data.url || '/', kind: data.kind || 'berita' };
  return o;
}

async function showPushNotification(shown) {
  try {
    await self.registration.showNotification(shown.title, shown.options);
  } catch (e) {
    await self.registration.showNotification(shown.title, fallbackShowOptions(shown.options));
  }
}

// Web Push: payload {title, body, url, icon, badge, tag, kind} (JSON). Always show something: iOS/Chrome revoke silent pushes.
self.addEventListener('push', (event) => {
  event.waitUntil((async () => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data ? event.data.text() : '' }; }
    const shown = shownFromPayload(data, new Date());
    await showPushNotification(shown);
  })());
});

self.addEventListener('notificationclick', (event) => {
  const action = event.action;
  event.notification.close();
  if (action === 'unsubscribe') {
    event.waitUntil(unsubscribeFromNotification());
    return;
  }
  const path = (action === 'settings')
    ? SETTINGS_URL
    : ((event.notification.data && event.notification.data.url) || '/');
  event.waitUntil(openClient(path));
});
