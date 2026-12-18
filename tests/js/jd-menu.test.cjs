const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const mod = { exports: {} };
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/jd-menu.js'), 'utf8'), { module: mod });
const { installState, isStandalone, isIOS } = mod.exports;

test('install state: installed wins, then prompt, else guide', () => {
  assert.equal(installState({ standalone: true, installed: false, hasPrompt: true }), 'installed');
  assert.equal(installState({ standalone: false, installed: true, hasPrompt: false }), 'installed');
  assert.equal(installState({ standalone: false, installed: false, hasPrompt: true }), 'prompt');
  assert.equal(installState({ standalone: false, installed: false, hasPrompt: false }), 'guide');
});

test('standalone detection via navigator.standalone or display-mode', () => {
  assert.equal(isStandalone({ navigator: { standalone: true } }), true);
  assert.equal(isStandalone({ navigator: {}, matchMedia: (q) => ({ matches: q === '(display-mode: standalone)' }) }), true);
  assert.equal(isStandalone({ navigator: {}, matchMedia: () => ({ matches: false }) }), false);
  assert.equal(isStandalone({ navigator: {} }), false);
});

test('iOS detection (incl. iPadOS desktop UA)', () => {
  assert.equal(isIOS({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)' }), true);
  assert.equal(isIOS({ userAgent: 'Mozilla/5.0 (Macintosh)', platform: 'MacIntel', maxTouchPoints: 5 }), true);
  assert.equal(isIOS({ userAgent: 'Mozilla/5.0 (Linux; Android 14)', platform: 'Linux armv8l', maxTouchPoints: 5 }), false);
});
