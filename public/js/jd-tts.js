/* Listen-to-this player for news articles and Bed Time Stories (Web Speech API).
   Reads [data-tts-item] elements and the p/h2/h3/li inside [data-tts-body], in document order.
   Speaks short chunks (<= 230 chars) one at a time: Chrome silently stops long utterances after ~15s.
   Pause/speed change = cancel + restart at the current chunk, which behaves the same on every browser
   (Chrome Android ignores speechSynthesis.pause()). */
(function () {
  'use strict';
  var bar = document.querySelector('[data-jd-tts]');
  var synth = window.speechSynthesis;
  if (!bar || !synth || !window.SpeechSynthesisUtterance) { if (bar) bar.hidden = true; return; }
  var root = bar.closest('article') || document;
  var kind = bar.getAttribute('data-kind') || 'artikel';
  var en = bar.getAttribute('data-ui') === 'en';
  var listen = en ? (kind === 'cerita' ? 'Listen to the story' : 'Listen to the article') : 'Dengarkan ' + kind;
  var playBtn = bar.querySelector('[data-tts-play]');
  var label = bar.querySelector('[data-tts-label]');
  var stopBtn = bar.querySelector('[data-tts-stop]');
  var prevBtn = bar.querySelector('[data-tts-prev]');
  var nextBtn = bar.querySelector('[data-tts-next]');
  var speedBtn = bar.querySelector('[data-tts-speed]');
  var statusEl = bar.querySelector('[data-tts-status]');
  var fill = bar.querySelector('[data-tts-bar]');
  var RATES = [0.5, 0.75, 1, 1.5, 2, 3];
  var RKEY = 'jd:tts-rate';
  var MAX = 230;

  var rate = 1;
  try { var saved = parseFloat(localStorage.getItem(RKEY)); if (RATES.indexOf(saved) >= 0) rate = saved; } catch (e) {}

  /* ---------- Content ---------- */
  var allItems = [];
  root.querySelectorAll('[data-tts-item], [data-tts-body] p, [data-tts-body] h2, [data-tts-body] h3, [data-tts-body] li').forEach(function (el) {
    if (el.closest('[data-jd-tts], script, style, button, nav, form, [aria-hidden="true"]')) return;
    var t = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (t) allItems.push({ el: el, text: t, kp: !!el.closest('.news-keypoints') });
  });
  if (!allItems.length) { bar.hidden = true; return; }
  /* Modes (news with "Poin penting"): full article without the key points, or the key points only. */
  var modeBtns = bar.querySelectorAll('[data-tts-mode]');
  var hasKp = allItems.some(function (it) { return it.kp; });
  var modesBox = bar.querySelector('[data-tts-modes]');
  if (modesBox && !hasKp) modesBox.hidden = true;
  var mode = 'full';
  var items = [];

  function splitLong(s) {
    var out = [];
    while (s.length > MAX) {
      var cut = Math.max(s.lastIndexOf(', ', MAX), s.lastIndexOf('; ', MAX), s.lastIndexOf(': ', MAX));
      if (cut < MAX * 0.4) cut = s.lastIndexOf(' ', MAX);
      if (cut < 1) cut = MAX;
      out.push(s.slice(0, cut + 1).trim());
      s = s.slice(cut + 1).trim();
    }
    if (s) out.push(s);
    return out;
  }
  function chunkText(text) {
    var sentences = text.match(/[^.!?…]+(?:[.!?…]+["'”’)\]]*|$)\s*/g) || [text];
    var chunks = [], cur = '';
    sentences.forEach(function (raw) {
      var s = raw.trim();
      if (!s) return;
      if (s.length > MAX) { if (cur) { chunks.push(cur); cur = ''; } chunks = chunks.concat(splitLong(s)); return; }
      if (cur && (cur.length + 1 + s.length) > MAX) { chunks.push(cur); cur = s; } else { cur = cur ? cur + ' ' + s : s; }
    });
    if (cur) chunks.push(cur);
    return chunks;
  }
  var queue = [];
  var totalChars = 0, idleText = '';
  function buildQueue() {
    items = allItems.filter(function (it) { return !hasKp || (mode === 'kp' ? it.kp : !it.kp); });
    if (!items.length) items = allItems.slice();
    queue = [];
    items.forEach(function (it, i) { chunkText(it.text).forEach(function (c) { queue.push({ item: i, text: c }); }); });
    totalChars = queue.reduce(function (n, q) { return n + q.text.length; }, 0);
    idleText = '± ' + Math.max(1, Math.round(totalChars / 14 / 60)) + (en ? ' min · device voice' : ' mnt · suara bawaan perangkat');
  }
  buildQueue();

  /* ---------- Language (from the actual text; the hint only breaks ties) ---------- */
  var ID_W = ' yang dan di ke dari ini itu dengan untuk tidak ada akan pada adalah mereka kami saya juga sudah karena dalam atau bisa oleh seorang sangat lalu ia dia ';
  var EN_W = ' the and of to a in is was that he she it with for his her they you not but had were on at as be this from said there one ';
  function detectLang() {
    var sample = allItems.map(function (it) { return it.text; }).join(' ').slice(0, 4000).toLowerCase();
    var words = sample.match(/[a-z]+/g) || [], id = 0, en = 0;
    words.forEach(function (w) { if (ID_W.indexOf(' ' + w + ' ') >= 0) id++; if (EN_W.indexOf(' ' + w + ' ') >= 0) en++; });
    var hint = (bar.getAttribute('data-lang') || document.documentElement.lang || 'id').toLowerCase();
    if (id === en) return hint.indexOf('en') === 0 ? 'en-US' : 'id-ID';
    return en > id ? 'en-US' : 'id-ID';
  }
  var lang = detectLang();

  var voice = null;
  function pickVoice() {
    var vs = [];
    try { vs = synth.getVoices() || []; } catch (e) {}
    var base = lang.slice(0, 2), best = null, bestScore = -1;
    vs.forEach(function (v) {
      var vl = (v.lang || '').replace('_', '-').toLowerCase();
      if (vl.indexOf(base) !== 0) return;
      var score = 1;
      if (vl === lang.toLowerCase()) score += 2;
      if (/natural|neural|google|premium|enhanced|siri/i.test(v.name)) score += 3;
      if (v.default) score += 1;
      if (score > bestScore) { bestScore = score; best = v; }
    });
    voice = best;
  }
  pickVoice();
  if ('onvoiceschanged' in synth) {
    if (synth.addEventListener) synth.addEventListener('voiceschanged', pickVoice);
    else synth.onvoiceschanged = pickVoice;
  }

  /* ---------- State + UI ---------- */
  var state = 'idle'; // idle | playing | paused
  var pos = 0;        // index into queue
  var token = 0;      // bumps on every cancel so stale onend/onerror callbacks are ignored
  var current = null, lastUserScroll = 0, restartTimer = 0;

  function fmtRate(r) { return String(r).replace('.', ',') + '×'; }
  function setStatus(t) { if (statusEl.textContent !== t) statusEl.textContent = t; }
  function render() {
    bar.setAttribute('data-state', state);
    playBtn.setAttribute('aria-pressed', state === 'playing' ? 'true' : 'false');
    label.textContent = state === 'playing' ? (en ? 'Pause' : 'Jeda') : state === 'paused' ? (en ? 'Resume' : 'Lanjutkan') : listen;
    stopBtn.hidden = prevBtn.hidden = nextBtn.hidden = state === 'idle';
    var curItem = queue[Math.min(pos, queue.length - 1)].item;
    prevBtn.disabled = state === 'idle' || curItem <= 0;
    nextBtn.disabled = state === 'idle' || curItem >= items.length - 1;
    if (parseFloat(speedBtn.value) !== rate) speedBtn.value = String(rate);
    modeBtns.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-tts-mode') === mode ? 'true' : 'false'); });
    if (state === 'idle') {
      setStatus(idleText);
      fill.style.width = '0%';
    } else {
      var it = queue[Math.min(pos, queue.length - 1)].item;
      setStatus((state === 'paused' ? (en ? 'Paused · ' : 'Dijeda · ') : '') + (en ? 'Part ' : 'Bagian ') + (it + 1) + '/' + items.length);
      fill.style.width = Math.round((pos / queue.length) * 100) + '%';
    }
  }
  function highlight(i) {
    var el = i == null ? null : items[i].el;
    if (current === el) return;
    if (current) { current.classList.remove('is-tts-current'); current.removeAttribute('aria-current'); }
    current = el;
    if (!el) return;
    el.classList.add('is-tts-current');
    el.setAttribute('aria-current', 'true');
    if (Date.now() - lastUserScroll < 4000) return;
    var r = el.getBoundingClientRect(), vh = window.innerHeight || 0;
    if (r.top < 80 || r.bottom > vh - 96) {
      var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
      el.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' });
    }
  }

  function cancelSpeech() {
    token++;
    clearTimeout(restartTimer);
    try { synth.cancel(); } catch (e) {}
  }
  function speakFrom(i) {
    if (i >= queue.length) { finish(); return; }
    pos = i;
    var my = token;
    var q = queue[i];
    var u = new SpeechSynthesisUtterance(q.text);
    u.lang = voice ? voice.lang : lang;
    if (voice) u.voice = voice;
    u.rate = rate;
    u.onend = function () { if (my === token && state === 'playing') speakFrom(pos + 1); };
    u.onerror = function (e) {
      if (my !== token) return;
      var err = e && e.error;
      if (err === 'interrupted' || err === 'canceled') return;
      cancelSpeech();
      state = 'idle'; pos = 0; highlight(null); render();
      setStatus(en ? 'No voice available on this device yet' : 'Suara belum tersedia di perangkat ini');
    };
    highlight(q.item);
    render();
    synth.speak(u);
  }
  function play() {
    var busy = synth.speaking || synth.pending;
    state = 'playing';
    cancelSpeech();
    render();
    if (!busy) { speakFrom(pos); return; } // stay inside the tap: iOS only allows speech started by a gesture
    // Chrome can drop an utterance queued in the same tick as cancel(); a short gap avoids that.
    var my = token;
    restartTimer = setTimeout(function () { if (my === token && state === 'playing') speakFrom(pos); }, 80);
  }
  // Jump to the first chunk of the previous/next section; keeps playing (or stays paused there).
  function skip(dir) {
    if (state === 'idle') return;
    var target = queue[Math.min(pos, queue.length - 1)].item + dir;
    if (target < 0 || target >= items.length) return;
    for (var i = 0; i < queue.length; i++) { if (queue[i].item === target) break; }
    pos = i;
    if (state === 'playing') { play(); highlight(target); }
    else { highlight(target); render(); }
  }
  function pause() { state = 'paused'; cancelSpeech(); render(); }
  function stop() { cancelSpeech(); state = 'idle'; pos = 0; highlight(null); render(); }
  function finish() { state = 'idle'; pos = 0; highlight(null); render(); setStatus(en ? 'Done · tap to listen again' : 'Selesai · ketuk untuk dengar lagi'); }

  function press(btn) {
    btn.classList.add('is-pressed');
    setTimeout(function () { btn.classList.remove('is-pressed'); }, 160);
  }
  [playBtn, stopBtn, prevBtn, nextBtn, speedBtn.closest('label') || speedBtn].forEach(function (b) {
    b.addEventListener('pointerdown', function () { b.classList.add('is-pressed'); });
    ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { b.addEventListener(ev, function () { b.classList.remove('is-pressed'); }); });
  });
  playBtn.addEventListener('click', function () {
    press(playBtn);
    if (state === 'playing') pause(); else play();
  });
  // Switching mode rebuilds the queue: playing restarts from the top of the new mode, paused waits there.
  modeBtns.forEach(function (b) {
    b.addEventListener('pointerdown', function () { b.classList.add('is-pressed'); });
    ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { b.addEventListener(ev, function () { b.classList.remove('is-pressed'); }); });
    b.addEventListener('click', function () {
      press(b);
      var m = b.getAttribute('data-tts-mode');
      if (m === mode) return;
      mode = m;
      var was = state;
      cancelSpeech();
      buildQueue();
      pos = 0; highlight(null);
      if (was === 'playing') play(); else render();
    });
  });
  stopBtn.addEventListener('click', function () { press(stopBtn); stop(); });
  prevBtn.addEventListener('click', function () { press(prevBtn); skip(-1); });
  nextBtn.addEventListener('click', function () { press(nextBtn); skip(1); });
  // Explicit choice from the menu; the new rate applies from the start of the current chunk.
  speedBtn.addEventListener('change', function () {
    var r = parseFloat(speedBtn.value);
    if (RATES.indexOf(r) < 0 || r === rate) return;
    rate = r;
    var wrap = speedBtn.closest('label');
    if (wrap) press(wrap);
    try { localStorage.setItem(RKEY, String(rate)); } catch (e) {}
    if (state === 'playing') play(); else render();
  });

  ['wheel', 'touchmove', 'keydown'].forEach(function (ev) {
    window.addEventListener(ev, function () { lastUserScroll = Date.now(); }, { passive: true });
  });
  // Stop audio when leaving the page (also covers bfcache), and never resume on its own.
  window.addEventListener('pagehide', function () { if (state !== 'idle') stop(); else try { synth.cancel(); } catch (e) {} });
  window.addEventListener('beforeunload', function () { try { synth.cancel(); } catch (e) {} });

  try { synth.cancel(); } catch (e) {} // a previous page may have left speech queued
  bar.setAttribute('data-lang-detected', lang);
  render();
})();
