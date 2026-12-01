/* Anomali Mini Market app glue: 2D cashier desk, 5 nights, boss 03.33. window.AMApp for tests. */
(function () {
'use strict';
var J = window.JDK, AM = window.AM, AR = window.AR, $ = J.$;
var PROG_KEY = 'anomaliminimarket.progress', NAME_KEY = 'anomaliminimarket.name';
var GAME_URL = 'https://www.jadidaring.com/game/anomaliminimarket';
var G = null, mode = 'home', paused = false, last = 0, endTimer = 0, lastCust = null, lastBossP = 0, bubbleKey = '', seedBase = (Date.now() % 100000) | 0;

/* ---------- SFX (mute-friendly, all synth) ---------- */
var SFX = {
  tap: function () { J.tone(660, 0.04, 'triangle', 0.035); },
  mark: function (on) { J.tone(on ? 880 : 440, 0.05, 'square', 0.03); },
  stamp: function () { J.noise(0.09, 0.22, 0, 0, 380); J.tone(90, 0.12, 'sine', 0.12, 50); J.buzz(18); },
  bell: function () { J.tone(988, 0.22, 'sine', 0.04); J.tone(784, 0.3, 'sine', 0.04, 0, 0.2); },
  ok: function () { J.tone(523, 0.08, 'triangle', 0.05); J.tone(784, 0.1, 'triangle', 0.05, 0, 0.07); },
  catch: function () { [440, 554, 659, 880].forEach(function (f, i) { J.tone(f, 0.12, 'square', 0.035, 0, i * 0.06); }); },
  bad: function () { J.tone(180, 0.22, 'sawtooth', 0.06, 90); J.buzz(40); },
  scream: function () { J.tone(1400, 0.35, 'sawtooth', 0.05, 300); J.noise(0.35, 0.18, 1200); J.buzz([60, 40, 90]); },
  paper: function () { J.noise(0.12, 0.08, 2400); J.noise(0.08, 0.06, 3000, 0.12); },
  tool: function () { J.tone(1200, 0.05, 'sine', 0.03); J.tone(1600, 0.06, 'sine', 0.025, 0, 0.05); },
  sting: function () { J.tone(110, 0.6, 'sawtooth', 0.07, 55); J.tone(233, 0.6, 'square', 0.03, 117, 0.05); J.noise(0.5, 0.1, 0, 0, 600); },
  win: function () { [523, 659, 784, 1047, 1319].forEach(function (f, i) { J.tone(f, 0.2, 'triangle', 0.055, 0, i * 0.1); }); },
  lose: function () { [392, 330, 262, 196].forEach(function (f, i) { J.tone(f, 0.24, 'triangle', 0.05, 0, i * 0.13); }); }
};

/* ---------- progress (localStorage, migrates old v1 keys) ---------- */
function loadProg() {
  var p = null;
  try { p = JSON.parse(J.getLS(PROG_KEY) || 'null'); } catch (e) { p = null; }
  if (!p || p.v !== 2) {
    p = { v: 2, unlocked: 1, nights: {}, ends: [] };
    if (J.getLS('anomaliminimarket.unlock') === '1' || J.getLS('anomaliminimarket.tut') === '1') p.unlocked = 2; // v1 veterans skip ahead one night
  }
  p.unlocked = AM.clamp(p.unlocked | 0 || 1, 1, 5);
  if (!p.nights || typeof p.nights !== 'object') p.nights = {};
  var ids = AM.ENDINGS.map(function (e) { return e.id; });
  p.ends = Array.isArray(p.ends) ? p.ends.filter(function (id) { return ids.indexOf(id) >= 0; }) : [];
  return p;
}
function saveProg(p) { J.setLS(PROG_KEY, JSON.stringify(p)); }
var myName = function () { return ($('nameInput').value || '').replace(/[\u0000-\u001f<>]/g, '').trim().slice(0, 16); };

/* ---------- instant tap feedback for every button ---------- */
function pop(el, cls) {
  if (!el) return;
  cls = cls || 'pop';
  el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls);
  setTimeout(function () { el.classList.remove(cls); }, 420);
}
document.addEventListener('pointerdown', function (e) {
  var b = e.target && e.target.closest && e.target.closest('button,.mode,summary');
  if (b && !b.disabled) pop(b, 'pressed');
}, true);

/* ---------- home ---------- */
function nightName(n) { var c = AM.NIGHTS[n - 1]; return 'Malam ' + n + ' · ' + c.day; }
function paintHome() {
  var p = loadProg(), next = p.unlocked;
  for (var k = 1; k <= 5; k++) if (k <= p.unlocked && !(p.nights[k] && p.nights[k].done)) { next = k; break; }
  $('contTitle').textContent = (p.nights[1] ? 'Lanjut ' : 'Mulai ') + nightName(next);
  $('contSub').textContent = AM.NIGHTS[next - 1].newTools + (next === 5 ? ' · Boss 03.33' : '') + ' · ±2-3 menit';
  $('contBtn').onclick = function () { openMemo(next); };
  $('nightList').innerHTML = AM.NIGHTS.map(function (nt) {
    var n = nt.n, lock = n > p.unlocked, rec = p.nights[n] || {};
    var st = rec.stars ? '★★★'.slice(0, rec.stars) + '☆☆☆'.slice(rec.stars) : (lock ? '🔒' : 'Baru');
    return '<button type="button" class="night' + (lock ? ' lock' : '') + (n === 5 ? ' kliwon' : '') + '" data-n="' + n + '"' + (lock ? ' aria-disabled="true"' : '') + '>' +
      '<i>' + (lock ? '🔒' : nt.memo.tool.icon) + '</i><b>' + n + ' · ' + J.esc(nt.day) + '</b><small>' + (lock ? 'Selesaikan malam ' + (n - 1) : J.esc(nt.title)) + '</small>' +
      '<em>' + st + (rec.best ? ' · ' + rec.best : '') + '</em></button>';
  }).join('');
  Array.prototype.forEach.call($('nightList').children, function (b) {
    b.onclick = function () { var n = +b.dataset.n; if (n > loadProg().unlocked) { J.toast('🔒 Selesaikan ' + nightName(n - 1) + ' dulu', 'warn'); SFX.bad(); return; } openMemo(n); };
  });
  var open = AM.ANOMALIES.filter(function (a) { return a.night <= p.unlocked; });
  $('glossN').textContent = open.length + '/' + AM.ANOMALIES.length;
  $('glossHome').innerHTML = open.map(function (a) { return '<dt>' + (a.folk ? '👻 ' : '') + J.esc(a.label) + ' <small>Malam ' + a.night + '</small></dt><dd>' + J.esc(a.tip) + ' <i>Cek: ' + J.esc(a.look) + '</i></dd>'; }).join('');
  $('endCount').textContent = p.ends.length + '/' + AM.ENDINGS.length;
  $('endList').innerHTML = AM.ENDINGS.map(function (e) {
    return p.ends.indexOf(e.id) >= 0 ? '<li class="on"><i>' + e.icon + '</i><b>' + J.esc(e.name) + '</b><small>' + J.esc(e.flavor) + '</small></li>' : '<li class="lock"><i>❔</i><b>???</b><small>Tamatkan Jumat Kliwon untuk membuka</small></li>';
  }).join('');
}
function goHome() {
  mode = 'home'; G = null; paused = false;
  $('memo').hidden = true; $('pause').hidden = true;
  J.show('home', true); paintHome();
}

/* ---------- memo (night intro) ---------- */
var memoNight = 1;
function rulesFor(n) {
  var out = ['🪪 KTP: nama = yang disebut, tgl lahir wajar, JK = Pak/Bu, status wajar, foto = orangnya'];
  if (n >= 2) out.push('🧊 Kaca kulkas memantulkan dia, kaki napak, ada bayangan, mata normal');
  if (n >= 3) out.push('🔦 Uang ada benang pengaman (UV), EDC: Diterima = Harus bayar, harga & barang wajar, total yang dia sebut = struk');
  if (n >= 4) out.push('🕰️ Jam jalan maju, suhu normal (26-29°C), jawaban 💬 Tanya wajar');
  if (n >= 5) out.push('🪔 Dupa: cium bau aneh. Waspadai pocong, kuntilanak, genderuwo, tuyul. Tutup toko jam 03.33');
  return out;
}
function openMemo(n, inGame) {
  memoNight = n;
  var nt = AM.NIGHTS[n - 1], m = nt.memo;
  if (!inGame) { start(n, { hold: true }); }
  $('memoKick').textContent = inGame ? 'BUKU MEMO · ATURAN MALAM INI' : nightName(n).toUpperCase();
  $('memoTitle').textContent = m.title;
  $('memoBody').innerHTML = inGame ? '' : m.body.map(function (s) { return '<p>' + J.esc(s) + '</p>'; }).join('');
  $('memoTool').innerHTML = '<i>' + m.tool.icon + '</i><div><b>Alat baru: ' + J.esc(m.tool.name) + '</b><small>' + J.esc(m.tool.how) + '</small></div>';
  $('memoRules').innerHTML = rulesFor(n).map(function (s) { return '<li>' + J.esc(s) + '</li>'; }).join('');
  $('memoGo').textContent = inGame ? '▶ Kembali ke kasir' : 'Mulai shift ▶';
  $('memo').classList.toggle('kliwon', n === 5);
  $('memo').hidden = false; paused = true;
  AR.drawMemoPortrait($('memoCv'));
  SFX.paper();
}
function closeMemo() { $('memo').hidden = true; paused = false; SFX.tap(); }

/* ---------- start / loop ---------- */
function start(n, opts) {
  opts = opts || {};
  G = AM.create((seedBase++ * 7919 + n * 131) >>> 0 || 1, { night: n, boss: !!opts.boss });
  mode = 'play'; paused = !!opts.hold; endTimer = 0; lastCust = null; lastBossP = 0; bubbleKey = '';
  $('result').hidden = true; $('pause').hidden = true; if (!opts.hold) $('memo').hidden = true;
  J.show('play', false);
  $('play').classList.toggle('kliwon', n === 5);
  for (var k = 1; k <= 5; k++) $('play').classList.toggle('n' + k, k === n);
  $('nightHud').textContent = nightName(n);
  $('uvBtn').hidden = n < 3; $('tanyaBtn').hidden = n < 4; $('dupaBtn').hidden = n < 5;
  $('cardPay').hidden = n < 3; closeDoc(); $('reveal').hidden = true;
  paintDesk(); hud();
  return G;
}
function loop(ts) {
  requestAnimationFrame(loop);
  var dt = Math.min(0.05, (ts - last) / 1000 || 0.016); last = ts;
  var t = ts / 1000;
  if (mode === 'home') { var hc = $('heroCv'); if (hc && !$('home').hidden) { var hf = J.fitCanvas(hc); AR.hero(hf.g, hf.W, hf.H, t); } return; }
  if (!G) return;
  if (!paused && !G.over) { AM.step(G, dt); drainEv(); }
  if (G.reveal && $('reveal').hidden) openReveal();
  else if (G.over && endTimer > 0 && $('reveal').hidden) { AM.step(G, 0); endTimer -= dt; if (endTimer <= 0) showResult(); }
  var f = J.fitCanvas($('cv'));
  AR.scene(f.g, f.W, f.H, G, t);
  if (G.phase === 'boss' && G.boss && G.boss.p === 3) { var sc = $('sealCv'); AR.drawBossSeal(sc, G, t); }
  syncDesk(t); hud();
}
function drainEv() {
  for (var i = 0; i < G.ev.length; i++) {
    var e = G.ev[i];
    if (e.t === 'enter') { SFX.bell(); }
    else if (e.t === 'catch') { SFX.catch(); banner('👻 HANTU DITOLAK!', 'good'); }
    else if (e.t === 'pass') { SFX.ok(); banner('✓ Dilayani +' + e.score, 'good'); }
    else if (e.t === 'false') { SFX.bad(); banner('✖ Salah tolak — dia manusia!', 'bad'); }
    else if (e.t === 'ghostpass') { SFX.scream(); banner('😱 Kamu melayani hantu…', 'bad'); }
    else if (e.t === 'timeout') { SFX.bad(); banner(e.ghost ? '👻 Dia menghilang… tak diperiksa' : '😤 Pelanggan pergi, kelamaan', 'bad'); }
    else if (e.t === 'mark') SFX.mark(e.on);
    else if (e.t === 'tool') SFX.tool();
    else if (e.t === 'phase') { SFX.sting(); banner(e.phase === 1 ? '03.33 · KTP-NYA HIDUP!' : e.phase === 2 ? 'FASE 2 · SABOTASE!' : 'FASE 3 · SEGEL TUTUP TOKO!', 'boss'); }
    else if (e.t === 'sabotage') SFX.sting();
    else if (e.t === 'bosshit') { SFX.catch(); banner(e.phase === 1 ? '✔ KTP tercoret! ' + G.boss.p1Hits + '/' + G.boss.p1Need : e.phase === 2 ? '✔ Sabotase digagalkan!' : '🔒 Segel terkunci!', 'good'); }
    else if (e.t === 'bossmiss') { SFX.scream(); }
    else if (e.t === 'win') { SFX.win(); endTimer = G.night === 5 ? 2.6 : 1.1; }
    else if (e.t === 'lose') { SFX.lose(); endTimer = 1.2; }
  }
  G.ev.length = 0;
}
var bannerT = 0;
function banner(text, kind) {
  var b = $('banner'); b.textContent = text; b.className = 'banner ' + (kind || ''); b.hidden = false; pop(b, 'show');
  clearTimeout(bannerT); bannerT = setTimeout(function () { b.hidden = true; }, kind === 'boss' ? 2200 : 1400);
}

/* ---------- HUD + desk ---------- */
function hud() {
  if (!G) return;
  $('clockHud').textContent = '🕰️ ' + AM.clockLabel(G);
  $('scoreHud').textContent = AM.scoreOf(G);
  $('leftHud').textContent = G.phase === 'boss' ? '👹 BOSS' : '👥 ' + Math.max(0, G.total - G.idx) + ' lagi';
  $('fearFill').style.width = G.fear.toFixed(1) + '%'; $('repFill').style.width = G.rep.toFixed(1) + '%';
  $('fearRow').classList.toggle('danger', G.fear >= 70); $('repRow').classList.toggle('danger', G.rep <= 30);
  var tip = AM.coachText(G); $('coach').hidden = !tip; if (tip && $('coach').textContent !== tip) { $('coach').textContent = tip; pop($('coach'), 'show'); }
}
function cur() { return G ? AM.current(G) : null; }
/* repaint static desk documents when the customer (or boss phase) changes */
function paintDesk() {
  var c = cur(), boss = G && G.phase === 'boss' && G.boss;
  $('desk').classList.toggle('empty', !c && !boss);
  $('stamps').hidden = !!(boss && boss.p === 3); $('sealBox').hidden = !(boss && boss.p === 3);
  $('laciBtn').hidden = !(boss && boss.p === 2); $('edcCancel').hidden = !(boss && boss.p === 2);
  if (boss) { $('cardPay').hidden = false; $('cashNote').hidden = true; $('edcBox').hidden = false; $('miniPayH').textContent = '📲 EDC'; $('miniPay').textContent = 'Rp666.666?'; }
  if (boss && boss.p === 1) openDoc('ktp'); else if (boss) closeDoc();
  $('imprint').hidden = true;
  if (boss) {
    var s = AM.SIGNATURES.pak_darto;
    AR.drawKtpFace($('ktpFace'), { skin: s.skin, hair: s.hair, shirt: s.shirt, gender: 'L', face: s.face, glitch: boss.fields.foto.isBad });
    $('rcItems').innerHTML = '<li>🕯️ Dupa aneh <small>tidak dijual</small></li><li>🪦 Tanah kuburan <small>tidak dijual</small></li>';
    $('rcTotal').textContent = 'Rp666.666'; $('rcClaim').hidden = true; $('miniKtp').textContent = 'Pak Darto?'; $('miniRc').textContent = '2 barang · Rp666.666'; copyMini();
    return;
  }
  if (!c) { ['kName', 'kDob', 'kJk', 'kStatus'].forEach(function (id) { $(id).textContent = '—'; }); $('rcItems').innerHTML = '<li class="muted">Menunggu pelanggan…</li>'; $('rcTotal').textContent = '—'; $('rcClaim').hidden = true; clearCanvas($('ktpFace')); $('miniKtp').textContent = '—'; $('miniRc').textContent = '—'; $('miniPay').textContent = '—'; copyMini(); return; }
  var ev = AM.evidence(c, G);
  $('kName').textContent = ev.ktp.name; $('kDob').textContent = ev.ktp.dob; $('kJk').textContent = ev.ktp.jk; $('kStatus').textContent = ev.ktp.status;
  AR.drawKtpFace($('ktpFace'), c.photoTraits);
  $('rcItems').innerHTML = ev.basket.map(function (b) { return '<li class="' + (b.weird ? 'weird' : b.oddTag ? 'odd' : '') + '">' + b.icon + ' ' + J.esc(b.name) + ' <small>' + J.esc(b.label) + '</small></li>'; }).join('');
  $('rcTotal').textContent = AM.money(ev.total);
  $('rcClaim').hidden = ev.claim == null; if (ev.claim != null) $('rcClaimV').textContent = '"Totalnya ' + AM.money(ev.claim) + ' kan?"';
  $('miniKtp').textContent = ev.ktp.name; $('miniRc').textContent = ev.basket.length + ' barang · ' + AM.money(ev.total); copyMini();
  pop($('cardKtp'), 'slide'); pop($('cardRc'), 'slide'); pop($('cardPay'), 'slide');
}
function copyMini() { var m = $('ktpMini'), g = m.getContext('2d'); g.clearRect(0, 0, m.width, m.height); g.drawImage($('ktpFace'), 0, 0, m.width, m.height); }
function clearCanvas(cv) { var g = cv.getContext('2d'); g.clearRect(0, 0, cv.width, cv.height); }
function syncDesk(t) {
  var c = cur(), boss = G.phase === 'boss' ? G.boss : null, key = boss ? 'boss' + boss.p : c ? 'c' + c.id : 'none';
  if (!$('reveal').hidden) return;
  if (key !== lastCust) { lastCust = key; paintDesk(); }
  // marks
  var marks = G.marks || [];
  Array.prototype.forEach.call(document.querySelectorAll('#docModal .mk'), function (el) { el.classList.toggle('marked', !boss && marks.indexOf(el.dataset.mark) >= 0); });
  ['cardKtp', 'cardRc', 'cardPay'].forEach(function (id) { var a = $($(id).dataset.doc), n = 0; Array.prototype.forEach.call(a.querySelectorAll('.mk'), function (el) { if (!boss && marks.indexOf(el.dataset.mark) >= 0) n++; }); $(id).classList.toggle('marked', n > 0); });
  // patience
  $('patWrap').hidden = !c; if (c) { var pf = AM.clamp(c.pat / (c.patMax || 40), 0, 1); $('patFill').style.width = (pf * 100).toFixed(1) + '%'; $('patWrap').classList.toggle('low', pf < 0.3); }
  // pay box (N3+)
  if (c && G.night >= 3) {
    var ev = AM.evidence(c, G), p = ev.pay;
    $('payHead').textContent = p.kind === 'cash' ? '💵 TUNAI' : '📲 QRIS';
    $('miniPayH').textContent = p.kind === 'cash' ? '💵 Uang' : '📲 EDC'; $('miniPay').textContent = p.kind === 'cash' ? AM.money(p.bill) + (G.uvOn ? ' · UV' : '') : 'QRIS ' + AM.money(p.edc.got);
    $('cashNote').hidden = p.kind !== 'cash'; $('edcBox').hidden = p.kind !== 'qris';
    if (p.kind === 'cash') {
      $('cashV').textContent = AM.money(p.bill); $('cashNote').classList.toggle('uv', G.uvOn); $('cashDrips').hidden = !p.wet;
      $('cashThread').className = 'thread' + (G.uvOn ? (p.uvThread ? ' on' : ' none') : '');
      $('cashSerial').textContent = G.uvOn ? 'Seri ' + (p.serial || '') : '';
    } else {
      $('edcNeed').textContent = AM.money(p.edc.need); $('edcGot').textContent = AM.money(p.edc.got);
      $('edcLed').className = 'led ' + p.edc.led;
    }
  }
  if (boss) {
    var F = boss.fields, set = function (id, k) { var el = $(id); el.textContent = F[k].isBad ? F[k].bad : F[k].good; el.parentNode.classList.toggle('glitch', F[k].isBad); el.parentNode.classList.toggle('hit', F[k].hitFx > 0); };
    set('kName', 'nama'); set('kDob', 'dob'); set('kJk', 'jk'); set('kStatus', 'status');
    var ph = document.querySelector('.ktp-photo'); ph.classList.toggle('glitch', F.foto.isBad); ph.classList.toggle('hit', F.foto.hitFx > 0);
    if (((t * 8) | 0) % 2 === 0) { var s = AM.SIGNATURES.pak_darto; AR.drawKtpFace($('ktpFace'), { skin: F.foto.isBad ? '#d8d4cc' : s.skin, hair: s.hair, shirt: s.shirt, gender: 'L', face: s.face, glitch: F.foto.isBad }); }
    var edcOn = boss.p === 2 && boss.p2State === 'active' && boss.p2Kind === 'edc';
    $('edcNeed').textContent = 'Rp0'; $('edcGot').textContent = edcOn ? 'Rp666.666' : '—'; $('edcLed').className = 'led ' + (edcOn ? 'red' : 'ok');
    $('edcBox').classList.toggle('alarm', edcOn); $('cardPay').classList.toggle('alarm', edcOn); $('edcCancel').classList.toggle('alarm', edcOn);
    $('laciBtn').classList.toggle('alarm', boss.p === 2 && boss.p2State === 'active' && boss.p2Kind === 'laci');
    $('uvBtn').classList.toggle('alarm', boss.p === 2 && boss.p2State === 'active' && boss.p2Kind === 'lampu');
  }
  $('uvBtn').classList.toggle('on', !!G.uvOn);
  $('tanyaBtn').disabled = !boss && (!c || G.tanyaUsed); $('dupaBtn').disabled = !boss && (!c || G.dupaUsed);
  var busy = !c && !(boss && boss.p === 2);
  $('layaniBtn').disabled = busy || !!boss; $('tolakBtn').disabled = busy;
  // speech bubble
  var say = '';
  if (boss) say = boss.p === 1 ? '"Saya Pak Darto… manajermu. Ini KTP saya."' : boss.p === 2 ? (boss.p2State === 'active' && boss.p2Kind === 'wajah' ? '"Saya ' + boss.p2Mimic + '… layani saya…"' : '"Kamu tidak bisa menutup toko ini…"') : '"BUKA… PINTUNYA…"';
  else if (c) { var e2 = AM.evidence(c, G); say = e2.aroma ? '🪔 ' + e2.aroma : e2.answer ? '💬 "' + e2.answer.q + '"  → "' + e2.answer.a + '"' : '"' + e2.says + '"'; }
  if (say !== bubbleKey) { bubbleKey = say; $('bubble').textContent = say; $('bubble').hidden = !say; if (say) pop($('bubble'), 'show'); }
}

/* ---------- actions ---------- */
function doStamp(kind) {
  if (!G || paused || G.over) return;
  if (G.phase === 'boss') { var rb = AM.stamp(G, kind); SFX.stamp(); if (rb && rb.msg && !rb.good) note(rb.msg, 'warn'); drainEv(); return; }
  if (!cur()) { note('Tunggu pelanggan maju ke kasir'); return; }
  var im = $('imprint'); im.textContent = kind === 'layani' ? 'LAYANI' : 'TOLAK'; im.className = 'imprint ' + (kind === 'layani' ? 'ok' : 'no'); im.hidden = false; pop(im, 'thunk');
  SFX.stamp();
  closeDoc(); var r = AM.stamp(G, kind); drainEv(); if (G.reveal) openReveal(); else if (r && r.kind === 'catch' && r.msg.indexOf('Tandanya') >= 0) note(r.msg, 'good');
  pop($('ktp'), 'away'); pop($('receipt'), 'away');
}
function doTool(tool) {
  if (!G || paused || G.over) return;
  if (G.phase === 'boss') { if (tool === 'uv') { var rb = AM.bossInput(G, 'uv'); if (rb.msg) note(rb.msg, rb.good ? 'good' : 'warn'); drainEv(); } else note('Bukan saatnya!', 'warn'); return; }
  if (!cur()) { note('Tunggu pelanggan maju ke kasir'); return; }
  if (!AM.useTool(G, tool)) { note(tool === 'tanya' ? 'Sudah ditanya' : tool === 'dupa' ? 'Dupa sudah dinyalakan' : 'Belum bisa'); return; }
  drainEv();
}
function doMark(el) {
  if (!G || paused || G.over) return;
  if (G.phase === 'boss') {
    var b = G.boss;
    if (b.p === 1 && el.dataset.boss) { var r = AM.bossTapField(G, el.dataset.boss); if (r.msg && !r.good) note(r.msg, 'warn'); drainEv(); }
    else if (b.p === 2 && el.id === 'edcBox') bossAct('edc_cancel');
    return;
  }
  if (!cur()) return;
  AM.toggleMark(G, el.dataset.mark); drainEv();
}
function bossAct(a) { if (!G || paused || G.phase !== 'boss') return; var r = AM.bossInput(G, a); if (r.msg && !r.good) note(r.msg, 'warn'); drainEv(); }
function note(msg, kind) { J.toast(msg, kind || '', 1600); }
function tapScene(e) {
  if (!G || paused || G.over) return;
  var cv = $('cv'), rc = cv.getBoundingClientRect(), x = e.clientX - rc.left, y = e.clientY - rc.top;
  for (var i = AR.hits.length - 1; i >= 0; i--) {
    var h = AR.hits[i];
    if (x >= h.x && x <= h.x + h.w && y >= h.y && y <= h.y + h.h) {
      if (h.key === 'boss.laci') { bossAct('laci'); return; }
      if (G.phase === 'desk' && cur()) { var on = AM.toggleMark(G, h.key); drainEv(); note((on ? '⭕ Ditandai: ' : 'Tanda dihapus: ') + h.label); }
      return;
    }
  }
}

/* ---------- result ---------- */
function showResult() {
  var p = loadProg(), n = G.night, won = G.won, sc = AM.scoreOf(G), stars = AM.starsOf(G), rec = p.nights[n] || {};
  var best = Math.max(rec.best || 0, sc), fresh = false;
  p.nights[n] = { best: best, stars: Math.max(rec.stars || 0, stars), done: !!(rec.done || won) };
  if (won && n < 5 && p.unlocked < n + 1) { p.unlocked = n + 1; fresh = true; }
  var en = AM.ENDINGS.filter(function (e) { return e.id === G.ending; })[0], newEnd = en && p.ends.indexOf(en.id) < 0;
  if (newEnd) p.ends.push(en.id);
  saveProg(p);
  var nt = AM.NIGHTS[n - 1];
  $('result').hidden = false; $('result').classList.toggle('kliwon', n === 5); $('result').classList.toggle('lost', !won);
  $('resKick').textContent = 'LAPORAN SHIFT · ' + nightName(n).toUpperCase();
  $('resTitle').textContent = won ? (n === 5 ? 'Kamu bertahan sampai subuh!' : 'Shift selesai, toko aman!') : (G.loseWhy === 'reputasi' ? 'Reputasi habis — kamu dipecat' : 'Takut penuh — kamu kabur');
  $('resSub').textContent = 'Dilayani ' + G.correctPass + ' · Hantu ditolak ' + G.caught + ' · Lolos ' + G.missed + ' · Salah tolak ' + G.falseReject;
  $('resStars').textContent = won ? '★★★'.slice(0, stars) + '☆☆☆'.slice(stars) : '';
  $('resScore').textContent = sc; $('resBest').textContent = 'Rekor malam ini: ' + best + (fresh ? ' · 🔓 ' + nightName(n + 1) + ' terbuka!' : '');
  $('resStats').innerHTML = '<li>Omzet <b>' + AM.money(G.money) + '</b></li><li>Pergi / menghilang <b>' + (G.left + G.vanished) + '</b></li><li>Takut <b>' + Math.round(G.fear) + '</b></li><li>Reputasi <b>' + Math.round(G.rep) + '</b></li>';
  $('resNews').hidden = !won || !nt.news; $('resNews').textContent = nt.news || '';
  $('resEnd').hidden = !en; if (en) $('resEnd').innerHTML = '<i>' + en.icon + '</i><b>Akhir: ' + J.esc(en.name) + (newEnd ? ' <em>BARU!</em>' : '') + '</b><small>' + J.esc(en.flavor) + '</small>';
  $('nextBtn').hidden = !(won && n < 5); $('nextBtn').onclick = function () { $('result').hidden = true; openMemo(n + 1); };
  $('againBtn').onclick = function () { $('result').hidden = true; openMemo(n); };
  var ms = G.misses || [];
  $('resMiss').hidden = !ms.length;
  $('resMiss').innerHTML = ms.length ? '<h3>Yang kelewatan malam ini</h3><ul>' + ms.slice(0, 8).map(function (m) { return '<li><b>' + J.esc(m.who) + '</b> · ' + (m.kind === 'false' ? 'manusia ditolak (semua normal)' : (m.kind === 'vanished' ? 'hantu menghilang: ' : 'hantu lolos: ') + J.esc(m.items.join(', '))) + '</li>'; }).join('') + '</ul>' : '';
  pop($('result').querySelector('.sheet'), 'rise');
}

var DOC_KICK = { ktp: '🪪 KTP PELANGGAN', receipt: '🧾 STRUK BELANJA', paybox: '💵 UANG / EDC' };
function openDoc(id) {
  var m = $('docModal');
  ['ktp', 'receipt', 'paybox'].forEach(function (k) { $(k).hidden = k !== id; });
  $('docKick').textContent = DOC_KICK[id] || 'DETAIL';
  if (m.hidden) { m.hidden = false; pop(m.querySelector('.sheet'), 'rise'); }
}
function closeDoc() { $('docModal').hidden = true; }
function openReveal() {
  var R = G.reveal; if (!R) return;
  closeDoc(); paused = true;
  var t = R.kind === 'false' ? 'Salah tolak: ' + R.who + ' itu manusia' : R.kind === 'vanished' ? R.who + ' menghilang… dia hantu' : 'Kamu melayani hantu: ' + R.who;
  $('revKick').textContent = R.kind === 'catch' ? 'CATATAN BUKTI' : 'KAMU KELEWATAN';
  $('revTitle').textContent = t;
  $('revealSheet').className = 'sheet reveal-sheet ' + (R.kind === 'catch' ? 'good' : 'bad');
  $('revList').innerHTML = R.human ? '<li class="ok"><b>✔ Semua normal — orang ini manusia</b><small>KTP, wajah, dan semua alat cocok. Tolak hanya kalau ada yang janggal.</small></li>'
    : R.items.map(function (x) { var miss = R.unmarked.indexOf(x.id) >= 0; return '<li class="' + (miss ? 'miss' : 'ok') + '"><b>' + (miss ? '⚠ ' : '✔ ') + J.esc(x.label) + ' — ' + J.esc(x.what) + '</b><small>📍 Lihat: ' + J.esc(x.where) + '</small></li>'; }).join('');
  var keys = R.items.map(function (x) { return x.key; });
  Array.prototype.forEach.call(document.querySelectorAll('#docModal .mk'), function (el) { el.classList.toggle('revhl', keys.indexOf(el.dataset.mark) >= 0); });
  ['cardKtp', 'cardRc', 'cardPay'].forEach(function (id) { var a = $($(id).dataset.doc), hit = false; Array.prototype.forEach.call(a.querySelectorAll('.mk'), function (el) { if (keys.indexOf(el.dataset.mark) >= 0) hit = true; }); $(id).classList.toggle('revhl', hit); });
  $('sceneWrap').classList.toggle('revhl', keys.some(function (k) { return /^scene|^answer|^aroma/.test(k); }));
  $('reveal').hidden = false; pop($('revealSheet'), 'rise');
  if (R.kind !== 'catch') SFX.bad();
}
function closeReveal() {
  if (!G) return;
  G.reveal = null; $('reveal').hidden = true; paused = false; SFX.tap();
  Array.prototype.forEach.call(document.querySelectorAll('.revhl'), function (el) { el.classList.remove('revhl'); });
  lastCust = null;
}
function togglePause() {
  if (!G || G.over || !$('memo').hidden || !$('reveal').hidden) return;
  paused = !paused; $('pause').hidden = !paused; $('pauseSub').textContent = nightName(G.night) + ' · ' + AM.clockLabel(G);
}

function boot() {
  J.initMute('anomaliminimarket.mute', ['muteBtn', 'muteBtn2']);
  paintHome();
  $('memoGo').onclick = closeMemo;
  $('memoBtn').onclick = function () { if (G && !G.over) { openMemo(G.night, true); } };
  $('layaniBtn').onclick = function () { doStamp('layani'); };
  $('tolakBtn').onclick = function () { doStamp('tolak'); };
  $('sealBtn').onclick = function () { if (G && !paused) { SFX.stamp(); var r = AM.bossStamp(G, 'tolak'); if (r.msg && !r.good) note(r.msg, 'warn'); pop($('sealCv'), 'thunk'); drainEv(); } };
  $('uvBtn').onclick = function () { doTool('uv'); };
  $('tanyaBtn').onclick = function () { doTool('tanya'); };
  $('dupaBtn').onclick = function () { doTool('dupa'); };
  $('laciBtn').onclick = function () { bossAct('laci'); };
  $('edcCancel').onclick = function (e) { e.stopPropagation(); bossAct('edc_cancel'); };
  Array.prototype.forEach.call(document.querySelectorAll('#docModal .mk'), function (el) { el.addEventListener('click', function () { doMark(el); }); });
  ['cardKtp', 'cardRc', 'cardPay'].forEach(function (id) { $(id).onclick = function () { if (G && !paused) { openDoc($(id).dataset.doc); SFX.paper(); } }; });
  $('docClose').onclick = function () { closeDoc(); SFX.tap(); };
  $('docModal').addEventListener('click', function (e) { if (e.target === $('docModal')) { closeDoc(); SFX.tap(); } });
  $('revGo').onclick = closeReveal;
  $('cv').addEventListener('pointerdown', tapScene);
  $('pauseBtn').onclick = togglePause; $('resumeBtn').onclick = togglePause;
  $('restartBtn').onclick = function () { var n = G ? G.night : 1; $('pause').hidden = true; openMemo(n); };
  $('quitBtn').onclick = goHome; $('exitBtn').onclick = goHome; $('resMenu').onclick = goHome;
  $('shareBtn').onclick = function () {
    var t = 'Aku ' + (G && G.won ? 'selamat melewati ' : 'mencoba ') + (G ? nightName(G.night) : '') + ' di Anomali Mini Market, skor ' + (G ? AM.scoreOf(G) : 0) + '!';
    if (navigator.share) navigator.share({ text: t, url: GAME_URL }).catch(function () {});
    else if (navigator.clipboard) navigator.clipboard.writeText(t + ' ' + GAME_URL).then(function () { J.toast('Tersalin', 'good'); });
  };
  document.addEventListener('keydown', function (e) {
    if (mode !== 'play' || (e.target && /INPUT|TEXTAREA/.test(e.target.tagName))) return;
    var k = e.key.toLowerCase();
    if (k === 'escape' && !$('docModal').hidden) closeDoc();
    else if (!$('reveal').hidden) { if (k === 'enter' || k === ' ') closeReveal(); }
    else if (k === 'p' || k === 'escape') togglePause();
    else if (!$('memo').hidden && (k === 'enter' || k === ' ')) closeMemo();
    else if (k === 'l') doStamp('layani');
    else if (k === 't') { if (G && G.phase === 'boss' && G.boss.p === 3) $('sealBtn').onclick(); else doStamp('tolak'); }
    else if (k === 'u') doTool('uv'); else if (k === 'q') doTool('tanya'); else if (k === 'd') doTool('dupa');
  });
  requestAnimationFrame(loop);
}

window.AMApp = { get G() { return G; }, openDoc: openDoc, closeDoc: closeDoc, closeReveal: closeReveal, get mode() { return mode; }, start: start, openMemo: openMemo, closeMemo: closeMemo, goHome: goHome, progress: loadProg, stamp: doStamp, tool: doTool, bossAct: bossAct, showResult: showResult };
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
