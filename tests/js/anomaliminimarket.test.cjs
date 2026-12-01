// Anomali Mini Market v2 (5 nights, 2D cashier desk): pure sim tests for resources/games/anomaliminimarket/src/game.js
const test = require('node:test');
const assert = require('node:assert');
require('../../resources/games/anomaliminimarket/src/game.js');
const AM = global.AM;

function runNight(n, seed, decide) {
  const G = AM.create(seed, { night: n });
  for (let i = 0; i < 20000 && !G.over && G.phase === 'desk'; i++) {
    const c = AM.current(G);
    if (c) AM.stamp(G, decide(c, G));
    else AM.step(G, 0.05);
  }
  return G;
}

test('five nights unlock one detector each, in order', () => {
  assert.strictEqual(AM.NIGHTS.length, 5);
  assert.deepStrictEqual(AM.NIGHTS.map(n => n.tool), ['ktp', 'kulkas', 'uv', 'jam', 'dupa']);
  assert.strictEqual(AM.NIGHTS[4].day, 'Jumat Kliwon');
  for (const nt of AM.NIGHTS) assert.ok(nt.memo && nt.memo.tool && nt.memo.body.length, 'memo for night ' + nt.n);
  for (const a of AM.ANOMALIES) assert.ok(a.night >= 1 && a.night <= 5, a.id);
  assert.ok(AM.ANOMALIES.some(a => a.id === 'jawab_aneh' && a.night === 4));
});

test('every anomaly is solvable from visible evidence; ghosts only use unlocked anomalies', () => {
  for (let n = 1; n <= 5; n++) for (let seed = 1; seed <= 150; seed++) {
    const G = AM.create(seed, { night: n });
    for (const c of G.customers) {
      const got = AM.observe(AM.evidence(c, true)).sort();
      assert.deepStrictEqual(got, c.isGhost ? c.anomalies.slice().sort() : [], 'night ' + n + ' seed ' + seed + ' cust ' + c.id);
      for (const id of c.anomalies) assert.ok(AM.ANOMALIES.find(a => a.id === id).night <= n, id + ' locked on night ' + n);
    }
  }
});

test('night evidence hides tools that are not unlocked yet', () => {
  const G = AM.create(3, { night: 1 });
  const ev = AM.evidence(G.customers[0], G);
  assert.strictEqual(ev.scene.reflect, null);
  assert.strictEqual(ev.pay, null);
  assert.strictEqual(ev.answer, null);
});

test('scripted hooks: N1 third customer is MENINGGAL ghost, N2 second has no reflection', () => {
  const g1 = AM.create(9, { night: 1 }), c = g1.customers[2];
  assert.ok(c.isGhost && c.status === 'MENINGGAL');
  assert.ok(!g1.customers[0].isGhost && !g1.customers[1].isGhost);
  const g2 = AM.create(9, { night: 2 });
  assert.ok(g2.customers[1].isGhost && g2.customers[1].anomalies.includes('pantulan_hilang'));
});

test('perfect play clears nights 1-4 with 3 stars; passing ghosts fails by fear', () => {
  for (let n = 1; n <= 4; n++) {
    const G = runNight(n, 5, c => c.isGhost ? 'tolak' : 'layani');
    assert.ok(G.over && G.won, 'night ' + n + ' cleared');
    assert.strictEqual(AM.starsOf(G), 3);
    assert.ok(AM.scoreOf(G) > 0);
  }
  const bad = runNight(2, 5, () => 'layani');
  assert.ok(bad.over && !bad.won && bad.loseWhy === 'takut');
  const harsh = runNight(1, 5, () => 'tolak');
  assert.ok(harsh.over && (harsh.falseReject >= 4 ? !harsh.won && harsh.loseWhy === 'reputasi' : harsh.rep === 100 - 25 * harsh.falseReject), 'false rejects cost reputation');
});

test('night 5 leads into the 03:33 boss after the last customer', () => {
  const G = runNight(5, 11, c => c.isGhost ? 'tolak' : 'layani');
  for (let i = 0; i < 40 && G.phase !== 'boss'; i++) AM.step(G, 0.1);
  assert.strictEqual(G.phase, 'boss');
  assert.strictEqual(AM.clockLabel(G), '03:33');
  assert.strictEqual(G.boss.p, 1);
});

function winBoss(G) {
  const b = G.boss;
  for (let i = 0; i < 400 && b.p === 1; i++) {
    AM.step(G, 0.1);
    for (const k of Object.keys(b.fields)) if (b.fields[k].isBad) AM.bossTapField(G, k);
  }
  assert.strictEqual(b.p, 2, 'phase 1 done');
  const want = { lampu: 'uv', edc: 'edc_cancel', laci: 'laci', wajah: 'tolak' };
  for (let i = 0; i < 400 && b.p === 2; i++) { AM.step(G, 0.1); if (b.p2State === 'active') AM.bossInput(G, want[b.p2Kind]); }
  assert.strictEqual(b.p, 3, 'phase 2 done');
  for (let i = 0; i < 4000 && !G.over; i++) {
    AM.step(G, 0.01);
    let d = Math.abs(b.sealAngle - b.sealTarget); if (d > 0.5) d = 1 - d;
    if (d < b.sealWidth / 4) AM.bossStamp(G, 'tolak');
  }
}

test('boss: three phases to sunrise, true ending on a clean run', () => {
  const G = AM.create(4, { night: 5, boss: true });
  winBoss(G);
  assert.ok(G.over && G.won);
  assert.strictEqual(AM.clockLabel(G), '06:00');
  assert.strictEqual(AM.endingOf(G), 'sejati');
});

test('boss: wrong taps and idling raise fear until the bad ending', () => {
  const G = AM.create(4, { night: 5, boss: true });
  for (let i = 0; i < 4000 && !G.over; i++) AM.step(G, 0.1);
  assert.ok(G.over && !G.won);
  assert.strictEqual(AM.endingOf(G), 'dipanggil');
  const G2 = AM.create(4, { night: 5, boss: true }); G2.missed = 3; winBoss(G2);
  assert.strictEqual(AM.endingOf(G2), 'disegel');
});

test('marks give bonus only on a correct reject; tools respect the night', () => {
  const G = AM.create(9, { night: 1 });
  while (!AM.current(G)) AM.step(G, 0.1);
  assert.strictEqual(AM.useTool(G, 'uv'), false);
  AM.stamp(G, 'layani'); while (!AM.current(G)) AM.step(G, 0.1);
  AM.stamp(G, 'layani'); while (!AM.current(G)) AM.step(G, 0.1);
  AM.toggleMark(G, 'ktp.status');
  const before = G.score, r = AM.stamp(G, 'tolak');
  assert.ok(r.good);
  assert.strictEqual(G.score - before, 115);
  assert.ok(AM.coachText(AM.create(1, { night: 1 })).length > 0, 'night 1 has a built-in tutorial');
});

test('reveal card lists every real anomaly, keyed to the same evidence the player can mark', () => {
  for (let n = 1; n <= 5; n++) for (let s = 1; s <= 60; s++) {
    const G = AM.create(s * 7 + n, { night: n });
    for (const c of G.customers) {
      const R = AM.revealOf(c);
      assert.deepStrictEqual(R.map(x => x.id).sort(), c.anomalies.slice().sort());
      const seen = AM.observe(AM.evidence(c, true));
      for (const x of R) {
        assert.ok(x.what && x.where && !/undefined|NaN/.test(x.what), n + '/' + s + ' ' + x.id + ': ' + x.what);
        assert.ok(seen.indexOf(x.id) >= 0);
        if (n >= 1 && x.key) assert.ok(AM.EVID_MAP[x.key].indexOf(x.id) >= 0, x.id + ' key ' + x.key);
      }
      if (!c.isGhost) assert.strictEqual(R.length, 0, 'humans reveal as all-normal');
    }
  }
});

test('wrong verdicts set G.reveal + G.misses; clean catches do not', () => {
  const G = AM.create(5, { night: 2 });
  let sawPass = false, sawFalse = false;
  for (let i = 0; i < 20000 && !G.over && G.phase === 'desk'; i++) {
    const c = AM.current(G);
    if (!c) { AM.step(G, 0.05); continue; }
    G.reveal = null;
    if (c.isGhost && !sawPass) { AM.stamp(G, 'layani'); assert.strictEqual(G.reveal.kind, 'ghostpass'); assert.ok(G.reveal.items.length > 0); sawPass = true; }
    else if (!c.isGhost && !sawFalse) { AM.stamp(G, 'tolak'); assert.strictEqual(G.reveal.kind, 'false'); assert.ok(G.reveal.human); sawFalse = true; }
    else if (c.isGhost) {
      AM.observe(AM.evidence(c, true)).forEach(id => { const k = Object.keys(AM.EVID_MAP).find(k => AM.EVID_MAP[k].indexOf(id) >= 0 && (G.night >= 1)); if (k && G.marks.indexOf(k) < 0) AM.toggleMark(G, k); });
      const marked = G.markedList.slice();
      AM.stamp(G, 'tolak');
      assert.strictEqual(G.reveal, null, 'correct catch: no card, ticks or not');
    } else AM.stamp(G, 'layani');
  }
  assert.ok(sawPass && sawFalse);
  assert.ok(G.misses.length >= 2 && G.misses.some(m => m.kind === 'false'));
});

test('ticks are optional: unticked catch on a ghost is fully correct, no card, no miss; ticks only add bonus', () => {
  for (const night of [1, 3, 5]) {
    const G = AM.create(11, { night });
    let caught = 0;
    for (let i = 0; i < 20000 && !G.over && G.phase === 'desk' && caught < 3; i++) {
      const c = AM.current(G);
      if (!c) { AM.step(G, 0.05); continue; }
      if (!c.isGhost) { AM.stamp(G, 'layani'); continue; }
      const before = { score: G.score, missed: G.missed, misses: G.misses.length, caught: G.caught, fear: G.fear };
      G.reveal = null;
      assert.strictEqual(G.marks.length, 0);
      const r = AM.stamp(G, 'tolak');
      assert.ok(r.good && r.kind === 'catch');
      assert.strictEqual(G.score - before.score, 100, 'full score without ticks');
      assert.strictEqual(G.caught, before.caught + 1);
      assert.strictEqual(G.missed, before.missed);
      assert.strictEqual(G.misses.length, before.misses, 'no recap entry');
      assert.ok(G.fear <= before.fear);
      assert.strictEqual(G.reveal, null, 'no Kamu kelewatan card');
      assert.ok(/Tandanya: /.test(r.msg), 'toast names the tell');
      caught++;
    }
    assert.ok(caught > 0, 'night ' + night + ' had a ghost');
  }
  // ticking a real anomaly is a bonus on top of 100
  const G = AM.create(11, { night: 1 });
  for (let i = 0; i < 20000 && !G.over && G.phase === 'desk'; i++) {
    const c = AM.current(G);
    if (!c) { AM.step(G, 0.05); continue; }
    if (!c.isGhost) { AM.stamp(G, 'layani'); continue; }
    const k = Object.keys(AM.EVID_MAP).find(k => AM.EVID_MAP[k].indexOf(c.anomalies[0]) >= 0);
    AM.toggleMark(G, k);
    const s0 = G.score, r = AM.stamp(G, 'tolak');
    assert.ok(G.score - s0 > 100 && /bukti/.test(r.msg));
    break;
  }
});
