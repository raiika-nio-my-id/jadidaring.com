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
  };
  ctx.self = Object.assign(ctx.self, { });
  vm.createContext(ctx);
  vm.runInContext(src, ctx, { filename: 'sw.js' });
  return ctx;
}

const sw = loadSw();

function atHour(hour, minutes) {
  const d = new Date(2026, 11, 4, hour, minutes == null ? 0 : minutes, 0);
  return d;
}

test('isQuietHour: 20:59 is loud, 21:00–06:59 silent, 07:00 is loud', () => {
  assert.equal(typeof sw.isQuietHour, 'function');
  assert.equal(sw.isQuietHour(atHour(20, 59)), false);
  assert.equal(sw.isQuietHour(atHour(21, 0)), true);
  assert.equal(sw.isQuietHour(atHour(23, 30)), true);
  assert.equal(sw.isQuietHour(atHour(0, 0)), true);
  assert.equal(sw.isQuietHour(atHour(6, 59)), true);
  assert.equal(sw.isQuietHour(atHour(7, 0)), false);
  assert.equal(sw.isQuietHour(atHour(12, 0)), false);
});

test('pushNotificationInit: quiet hours are silent, no vibrate, renotify false, note appended', () => {
  const quiet = sw.pushNotificationInit(
    { title: 'Berita', body: 'Ada kabar baru', url: '/berita/x', tag: 'news-1' },
    atHour(21, 0)
  );
  assert.equal(quiet.title, 'Berita');
  assert.equal(quiet.options.silent, true);
  assert.ok(Array.isArray(quiet.options.vibrate) && quiet.options.vibrate.length === 0);
  assert.equal(quiet.options.renotify, false);
  assert.equal(
    quiet.options.body,
    'Ada kabar baru\n🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)'
  );
  assert.equal(quiet.options.data.url, '/berita/x');

  const late = sw.pushNotificationInit(
    { body: '', url: '/dongeng' },
    atHour(6, 59)
  );
  assert.equal(late.options.silent, true);
  assert.equal(late.options.body, '🔕 Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)');
});

test('pushNotificationInit: outside quiet hours matches previous behaviour', () => {
  const loud = sw.pushNotificationInit(
    { title: 'Berita', body: 'Ada kabar baru', url: '/berita/x', tag: 'news-1' },
    atHour(20, 59)
  );
  assert.equal(loud.title, 'Berita');
  assert.equal(loud.options.body, 'Ada kabar baru');
  assert.equal(loud.options.renotify, true);
  assert.equal('silent' in loud.options, false);
  assert.equal('vibrate' in loud.options, false);
  assert.equal(loud.options.data.url, '/berita/x');

  const morning = sw.pushNotificationInit(
    { body: 'Pagi', url: '/' },
    atHour(7, 0)
  );
  assert.equal(morning.options.body, 'Pagi');
  assert.equal(morning.options.renotify, false);
  assert.equal('silent' in morning.options, false);
});
