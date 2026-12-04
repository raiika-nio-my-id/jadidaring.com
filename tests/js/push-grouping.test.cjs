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

function existingNote(partial) {
  return Object.assign({
    title: 'Teknologi · Jadidaring',
    tag: 'jd-berita',
    data: {
      kind: 'berita',
      url: '/berita/teknologi/a',
      items: [{ title: 'Teknologi · Jadidaring', headline: 'Artikel lama', url: '/berita/teknologi/a' }],
    },
  }, partial);
}

test('single news push stays a single notification and opens the article', () => {
  const shown = sw.shownFromPayload(
    { title: 'Teknologi · Jadidaring', body: 'Laravel merilis pembaruan', url: '/berita/teknologi/laravel', kind: 'berita' },
    atHour(10, 0),
    []
  );
  assert.equal(shown.title, 'Teknologi · Jadidaring');
  assert.equal(shown.options.body, 'Laravel merilis pembaruan');
  assert.equal(shown.options.data.url, '/berita/teknologi/laravel');
  assert.equal(shown.options.tag, 'jd-berita');
  assert.equal(shown.options.data.kind, 'berita');
  assert.equal(shown.options.data.items.length, 1);
  assert.equal(shown.options.renotify, true);
  assert.equal('silent' in shown.options, false);
  const actionLabels = shown.options.actions.map((a) => a.action + ':' + a.title);
  assert.equal(actionLabels.length, 2);
  assert.equal(actionLabels[0], 'settings:Atur topik');
  assert.equal(actionLabels[1], 'unsubscribe:Berhenti');
});

test('a second news push of the same kind becomes a summary of both', () => {
  const shown = sw.shownFromPayload(
    { title: 'Saham · Jadidaring', body: 'IHSG ditutup menguat', url: '/berita/saham/ihsg', kind: 'berita' },
    atHour(10, 0),
    [existingNote()]
  );
  assert.equal(shown.title, '2 berita baru dari Jadidaring');
  assert.equal(shown.options.body, 'Artikel lama\nIHSG ditutup menguat');
  assert.equal(shown.options.data.url, '/berita');
  assert.equal(shown.options.data.items.length, 2);
  assert.equal(shown.options.tag, 'jd-berita');
  assert.equal(shown.options.renotify, true);
});

test('summary body lists only the latest 3 titles when more are stacked', () => {
  const existing = [
    existingNote({ data: { kind: 'berita', url: '/berita/teknologi/a', items: [
      { title: 't1', headline: 'Satu', url: '/1' },
      { title: 't2', headline: 'Dua', url: '/2' },
      { title: 't3', headline: 'Tiga', url: '/3' },
    ] } }),
  ];
  const shown = sw.shownFromPayload(
    { title: 'Baru', body: 'Empat', url: '/berita/teknologi/empat', kind: 'berita' },
    atHour(10, 0),
    existing
  );
  assert.equal(shown.title, '4 berita baru dari Jadidaring');
  assert.equal(shown.options.body, 'Dua\nTiga\nEmpat');
  assert.equal(shown.options.data.items.length, 4);
  assert.equal(shown.options.data.url, '/berita');
});

test('dongeng groups separately from berita and opens the bedtime index', () => {
  const newsStillOpen = [existingNote()];
  const firstStory = sw.shownFromPayload(
    { title: 'Dongeng malam ini 🌙', body: 'Si Kancil', url: '/bed-time-stories/si-kancil', kind: 'dongeng' },
    atHour(20, 0),
    newsStillOpen.filter((n) => sw.notificationKind(n) === 'dongeng')
  );
  assert.equal(firstStory.title, 'Dongeng malam ini 🌙');
  assert.equal(firstStory.options.data.url, '/bed-time-stories/si-kancil');
  assert.equal(firstStory.options.tag, 'jd-dongeng');

  const second = sw.shownFromPayload(
    { title: 'Dongeng malam ini 🌙', body: 'Malin Kundang', url: '/bed-time-stories/malin', kind: 'dongeng' },
    atHour(20, 0),
    [{ tag: 'jd-dongeng', title: 'Dongeng malam ini 🌙', data: { kind: 'dongeng', url: '/bed-time-stories/si-kancil', items: [
      { title: 'Dongeng malam ini 🌙', headline: 'Si Kancil', url: '/bed-time-stories/si-kancil' },
    ] } }]
  );
  assert.equal(second.title, '2 dongeng baru dari Jadidaring');
  assert.equal(second.options.body, 'Si Kancil\nMalin Kundang');
  assert.equal(second.options.data.url, '/bed-time-stories');
  assert.equal(second.options.tag, 'jd-dongeng');
});

test('summary respects quiet hours: silent, no renotify, note appended', () => {
  const quiet = sw.shownFromPayload(
    { title: 'Saham · Jadidaring', body: 'IHSG ditutup menguat', url: '/berita/saham/ihsg', kind: 'berita' },
    atHour(21, 0),
    [existingNote()]
  );
  assert.equal(quiet.title, '2 berita baru dari Jadidaring');
  assert.equal(quiet.options.silent, true);
  assert.equal(quiet.options.renotify, false);
  assert.ok(Array.isArray(quiet.options.vibrate) && quiet.options.vibrate.length === 0);
  assert.equal(
    quiet.options.body,
    'Artikel lama\nIHSG ditutup menguat\n🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)'
  );
  assert.equal(quiet.options.data.items[0].headline, 'Artikel lama');
  assert.equal(quiet.options.data.items[1].headline, 'IHSG ditutup menguat');
});

test('kindOf infers dongeng from bedtime url or tag when kind is missing', () => {
  assert.equal(sw.kindOf({ url: '/bed-time-stories/x' }), 'dongeng');
  assert.equal(sw.kindOf({ tag: 'bedtime-12' }), 'dongeng');
  assert.equal(sw.kindOf({ tag: 'jd-dongeng' }), 'dongeng');
  assert.equal(sw.kindOf({ kind: 'news', url: '/berita/x' }), 'berita');
  assert.equal(sw.kindOf({ tag: 'news-9' }), 'berita');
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

test('leftoverNotifications keeps the just-shown tag and only closes other tags of the same kind', () => {
  const tray = [
    existingNote({ tag: 'jd-berita' }),
    existingNote({ tag: 'news-629', data: { kind: 'berita', url: '/berita/teknologi/jensen' } }),
    existingNote({
      title: 'Dongeng · Jadidaring',
      tag: 'jd-dongeng',
      data: { kind: 'dongeng', url: '/bed-time-stories/x', items: [] },
    }),
  ];
  const left = sw.leftoverNotifications(tray, 'berita', 'jd-berita');
  assert.equal(left.length, 1);
  assert.equal(left[0].tag, 'news-629');
});

test('fallbackShowOptions strips actions and items so a failed rich payload can still be shown', () => {
  const shown = sw.shownFromPayload(
    { title: 'Indonesia · Jadidaring', body: 'Sampah Besar di Jakarta', url: '/berita/indonesia/sampah', tag: 'jd-berita', kind: 'news' },
    atHour(14, 30),
    []
  );
  const fallback = sw.fallbackShowOptions(shown.options);
  assert.equal('actions' in fallback, false);
  assert.equal('vibrate' in fallback, false);
  assert.equal(fallback.data.url, '/berita/indonesia/sampah');
  assert.equal(fallback.data.kind, 'berita');
  assert.equal('items' in fallback.data, false);
  assert.equal(shown.options.actions.length, 2);
});
