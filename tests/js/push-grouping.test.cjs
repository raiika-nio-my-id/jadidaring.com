const fs = require('fs');
const path = require('path');
const vm = require('vm');
const test = require('node:test');
const assert = require('node:assert/strict');

const src = fs.readFileSync(path.join(__dirname, '../../resources/pwa/sw.js'), 'utf8');

function loadSw() {
  const ctx = {
    self: {
      addEventListener() {},
      location: { origin: 'https://jadidaring.com' },
      skipWaiting() {},
      clients: { claim() {} },
    },
    caches: {
      open() { return Promise.resolve({ addAll() { return Promise.resolve(); } }); },
      keys() { return Promise.resolve([]); },
      delete() { return Promise.resolve(); },
    },
    Date,
    URL,
    Promise,
    fetch() { return Promise.resolve({ ok: true, json() { return Promise.resolve({}); } }); },
  };
  vm.createContext(ctx);
  vm.runInContext(src, ctx, { filename: 'sw.js' });
  return ctx;
}

const sw = loadSw();

function atHour(hour, minutes) {
  return new Date(2026, 11, 4, hour, minutes == null ? 0 : minutes, 0);
}

test('single news push stays a single notification, keeps the unique tag, and opens the article', () => {
  const shown = sw.shownFromPayload(
    { title: 'Teknologi · Jadidaring', body: 'Laravel merilis pembaruan', url: '/berita/teknologi/laravel', tag: 'jd-berita-12', kind: 'berita' },
    atHour(14, 30)
  );
  assert.equal(shown.title, 'Teknologi · Jadidaring');
  assert.equal(shown.options.body, 'Laravel merilis pembaruan');
  assert.equal(shown.options.tag, 'jd-berita-12');
  assert.equal(shown.options.renotify, true);
  assert.equal(shown.options.silent, undefined);
  assert.equal(shown.options.data.url, '/berita/teknologi/laravel');
  assert.equal(shown.options.data.kind, 'berita');
  assert.equal('items' in shown.options.data, false);
  assert.equal(shown.options.actions.length, 2);
  assert.equal(shown.options.actions[0].action, 'settings');
  assert.equal(shown.options.actions[0].title, 'Atur topik');
  assert.equal(shown.options.actions[1].action, 'unsubscribe');
  assert.equal(shown.options.actions[1].title, 'Berhenti');
});

test('a second news push stays its own notification and does not become a summary', () => {
  const first = sw.shownFromPayload(
    { title: 'Teknologi · Jadidaring', body: 'Artikel lama', url: '/berita/teknologi/a', tag: 'jd-berita-1', kind: 'berita' },
    atHour(14, 30)
  );
  const second = sw.shownFromPayload(
    { title: 'Saham · Jadidaring', body: 'IHSG ditutup menguat', url: '/berita/saham/ihsg', tag: 'jd-berita-2', kind: 'berita' },
    atHour(14, 31),
    [{ title: first.title, tag: first.options.tag, data: first.options.data }]
  );
  assert.equal(second.title, 'Saham · Jadidaring');
  assert.equal(second.options.body, 'IHSG ditutup menguat');
  assert.equal(second.options.tag, 'jd-berita-2');
  assert.notEqual(second.options.tag, first.options.tag);
  assert.equal(second.title.includes('berita baru'), false);
  assert.equal(second.options.data.url, '/berita/saham/ihsg');
});

test('dongeng stays one notification per story with its own tag', () => {
  const firstStory = sw.shownFromPayload(
    { title: 'Dongeng malam ini 🌙', body: 'Si Kancil', url: '/bed-time-stories/si-kancil', tag: 'jd-dongeng-8', kind: 'dongeng' },
    atHour(20, 5)
  );
  const second = sw.shownFromPayload(
    { title: 'Dongeng malam ini 🌙', body: 'Malin Kundang', url: '/bed-time-stories/malin', tag: 'jd-dongeng-9', kind: 'dongeng' },
    atHour(20, 6),
    [{ tag: firstStory.options.tag, title: firstStory.title, data: firstStory.options.data }]
  );
  assert.equal(firstStory.options.tag, 'jd-dongeng-8');
  assert.equal(firstStory.options.data.url, '/bed-time-stories/si-kancil');
  assert.equal(second.title, 'Dongeng malam ini 🌙');
  assert.equal(second.options.body, 'Malin Kundang');
  assert.equal(second.options.tag, 'jd-dongeng-9');
  assert.equal(second.options.data.url, '/bed-time-stories/malin');
  assert.equal(second.title.includes('dongeng baru'), false);
});

test('quiet hours stay silent on a single article, with unique tag and no summary', () => {
  const quiet = sw.shownFromPayload(
    { title: 'Saham · Jadidaring', body: 'IHSG ditutup menguat', url: '/berita/saham/ihsg', tag: 'jd-berita-9', kind: 'berita' },
    atHour(22, 0)
  );
  assert.equal(quiet.title, 'Saham · Jadidaring');
  assert.equal(quiet.options.tag, 'jd-berita-9');
  assert.equal(quiet.options.silent, true);
  assert.equal(quiet.options.renotify, false);
  assert.ok(Array.isArray(quiet.options.vibrate) && quiet.options.vibrate.length === 0);
  assert.equal(
    quiet.options.body,
    'IHSG ditutup menguat\n🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)'
  );
});

test('unsubscribe confirmation is silent and points at /notifikasi, without actions', () => {
  const conf = sw.unsubscribedConfirmation();
  assert.equal(conf.title, 'Notifikasi Jadidaring dimatikan');
  assert.equal(conf.options.body, 'Mau nyalakan lagi? Tap di sini.');
  assert.equal(conf.options.silent, true);
  assert.equal(conf.options.renotify, false);
  assert.equal(conf.options.data.url, '/notifikasi');
  assert.equal('actions' in conf.options, false);
});

test('fallbackShowOptions strips actions so a failed rich payload can still be shown', () => {
  const shown = sw.shownFromPayload(
    { title: 'Indonesia · Jadidaring', body: 'Sampah Besar di Jakarta', url: '/berita/indonesia/sampah', tag: 'jd-berita-631', kind: 'berita' },
    atHour(14, 30)
  );
  const fallback = sw.fallbackShowOptions(shown.options);
  assert.equal('actions' in fallback, false);
  assert.equal('vibrate' in fallback, false);
  assert.equal(fallback.data.url, '/berita/indonesia/sampah');
  assert.equal(fallback.data.kind, 'berita');
  assert.equal('items' in fallback.data, false);
  assert.equal(shown.options.actions.length, 2);
});

test('grouping helpers are gone from the worker', () => {
  assert.equal(typeof sw.leftoverNotifications, 'undefined');
  assert.equal(typeof sw.summaryCopy, 'undefined');
  assert.equal(typeof sw.kindTag, 'undefined');
  assert.equal(typeof sw.collectGroupItems, 'undefined');
});
