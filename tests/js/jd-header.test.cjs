const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const mod = { exports: {} };
vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/jd-header.js'), 'utf8'), { module: mod });
const { step } = mod.exports;

const H = 56, MAX = 5000;
const run = (ys, start = { offset: 0, lastY: 0 }) => ys.reduce((s, y) => step(s, y, H, MAX), start);

test('fully shown at the top', () => {
  assert.equal(run([0]).offset, 0);
  assert.equal(run([100, 0]).offset, 0);
});

test('scrolling down moves it up in proportion, clamped to its height', () => {
  assert.equal(run([20]).offset, -20);
  assert.equal(run([20, 40]).offset, -40);
  assert.equal(run([20, 400, 900]).offset, -H);
});

test('scrolling up brings it back in proportion to the distance scrolled up', () => {
  const hidden = run([20, 400, 900]);
  assert.equal(hidden.offset, -H);
  assert.equal(step(hidden, 890, H, MAX).offset, -46);
  assert.equal(step(hidden, 870, H, MAX).offset, -26);
  assert.equal(step(hidden, 900 - H, H, MAX).offset, 0);
  assert.equal(step(hidden, 500, H, MAX).offset, 0);
});

test('continuous: past the clamp, scrolling up 10 reveals exactly 10', () => {
  assert.equal(run([300, 330]).offset, -H);
  assert.equal(run([300, 330, 320]).offset, -46);
  assert.equal(run([20, 10]).offset, -10);
});

test('near the top it is never hidden more than the page scrolled', () => {
  const s = run([10, 300, 900, 40, 5]);
  assert.ok(s.offset >= -5);
  assert.equal(run([900, 900 - H, 30]).offset, 0);
});

test('negative scrollTop (iOS top bounce) is ignored', () => {
  const s = run([300, 0, -40]);
  assert.equal(s.offset, 0);
  assert.equal(s.lastY, 0);
  assert.equal(step({ offset: -H, lastY: 0 }, -60, H, MAX).offset, 0);
});

test('bottom overscroll does not move the header', () => {
  const atBottom = run([MAX - 10, MAX]);
  assert.equal(atBottom.offset, -H);
  const bounce = step(atBottom, MAX + 80, H, MAX);
  assert.equal(bounce.offset, -H);
  assert.equal(bounce.lastY, MAX);
  const back = step(bounce, MAX, H, MAX);
  assert.equal(back.offset, -H);
});
