/* Web Push preferences: bell pill / article prompt / Akun row open one clay sheet. Never prompts on page load:
   the permission request only happens on "Simpan & Aktifkan". State is mirrored on html.jd-push-on. */
(function () {
  'use strict';
  if (window.__jdPush) return;
  window.__jdPush = true;

  var root = document.documentElement;
  var ua = navigator.userAgent || '';
  var isIOS = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var standalone = navigator.standalone === true || (!!window.matchMedia && window.matchMedia('(display-mode: standalone)').matches);
  var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  var cfgPromise = null;
  var state = { sub: null, prefs: null };
  var modal = null, lastTrigger = null, context = 'berita';

  function api(path, body) {
    var opts = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (body) { opts.method = 'POST'; opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    return fetch('/api/push/' + path, opts).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) throw new Error(j.message || ('Gagal (' + r.status + ')'));
        return j;
      });
    });
  }
  function loadConfig() {
    if (!cfgPromise) cfgPromise = api('config').catch(function (e) { cfgPromise = null; throw e; });
    return cfgPromise;
  }
  function setOn(on) {
    root.classList.toggle('jd-push-on', !!on);
    try { localStorage.setItem('jdPush', on ? '1' : '0'); } catch (e) {}
  }
  function registration() {
    return navigator.serviceWorker.getRegistration('/').then(function (reg) {
      return reg || navigator.serviceWorker.register('/sw.js?v=4', { scope: '/' });
    }).then(function () { return navigator.serviceWorker.ready; });
  }
  function currentSub() {
    if (!supported) return Promise.resolve(null);
    return navigator.serviceWorker.getRegistration('/').then(function (reg) { return reg ? reg.pushManager.getSubscription() : null; });
  }
  function refresh() {
    return currentSub().then(function (sub) {
      state.sub = sub;
      if (!sub) { state.prefs = null; setOn(false); return; }
      return api('status', { endpoint: sub.endpoint }).then(function (s) {
        state.prefs = s.subscribed ? s.preferences : null;
        setOn(!!s.subscribed);
      });
    }).catch(function () {});
  }
  function keyBytes(b64) {
    var pad = '='.repeat((4 - b64.length % 4) % 4);
    var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  function build(cfg) {
    var topics = (cfg.topics || []).map(function (t) {
      return '<label class="jd-push-chip"><input type="checkbox" name="topic" value="' + esc(t.slug) + '"><span>' + esc(t.name) + '</span></label>';
    }).join('');
    var el = document.createElement('div');
    el.className = 'jd-push-modal';
    el.hidden = true;
    el.innerHTML =
      '<div class="jd-push-backdrop" data-push-close></div>' +
      '<div class="jd-push-dialog" role="dialog" aria-modal="true" aria-labelledby="jd-push-title" aria-describedby="jd-push-lead" tabindex="-1">' +
        '<div class="jd-push-head"><h2 id="jd-push-title"><span aria-hidden="true">🔔</span> Notifikasi Jaring</h2>' +
        '<button type="button" class="clay-pill jd-push-x" data-push-close aria-label="Tutup">✕</button></div>' +
        '<p class="jd-push-lead" id="jd-push-lead">Pilih kabar yang mau kamu terima di perangkat ini. Bisa diubah kapan saja.</p>' +
        '<p class="jd-push-quiet">Notifikasi jam 21.00–07.00 (jam HP kamu) masuk tanpa suara.</p>' +
        '<div class="jd-push-note jd-push-note--ios" data-note="ios" hidden><strong>Pakai iPhone/iPad?</strong> Notifikasi hanya bisa diaktifkan dari aplikasi di Layar Utama:' +
          '<ol><li>Di Safari, ketuk ikon <strong>Bagikan (Share)</strong>, lalu pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.</li>' +
          '<li>Buka <strong>Jaring</strong> dari ikon tersebut, lalu aktifkan notifikasi di sini.</li></ol></div>' +
        '<div class="jd-push-note jd-push-note--warn" data-note="unsupported" hidden>Browser ini belum mendukung notifikasi push. Coba buka Jadidaring di Chrome, Edge, Firefox, atau Safari versi terbaru.</div>' +
        '<div class="jd-push-note jd-push-note--warn" data-note="denied" hidden>Notifikasi untuk situs ini sedang <strong>diblokir</strong> di browser. Izinkan lewat ikon gembok/pengaturan situs di bilah alamat, lalu coba lagi.</div>' +
        '<div class="jd-push-note jd-push-note--warn" data-note="disabled" hidden>Notifikasi sedang disiapkan. Coba lagi sebentar lagi, ya.</div>' +
        '<form class="jd-push-form" novalidate>' +
          '<fieldset><legend class="sr-only">Berita</legend>' +
            '<label class="jd-push-opt"><input type="checkbox" name="must_know"><span class="jd-push-box" aria-hidden="true"></span><span class="jd-push-opt__text"><strong>Berita penting saja (Must Know)</strong><small>Hanya berita utama &amp; paling penting</small></span></label>' +
            '<label class="jd-push-opt"><input type="checkbox" name="all_topics"><span class="jd-push-box" aria-hidden="true"></span><span class="jd-push-opt__text"><strong>Semua topik berita</strong><small>Setiap berita baru dari semua topik</small></span></label>' +
            (topics ? '<div class="jd-push-topics" role="group" aria-labelledby="jd-push-topics-l"><p class="jd-push-topics__label" id="jd-push-topics-l">Atau pilih per topik</p><div class="jd-push-topics__grid">' + topics + '</div></div>' : '') +
          '</fieldset>' +
          '<fieldset><legend class="sr-only">Dongeng</legend>' +
            '<label class="jd-push-opt jd-push-opt--bedtime"><input type="checkbox" name="bedtime_stories"><span class="jd-push-box" aria-hidden="true"></span><span class="jd-push-opt__text"><strong>Bed Time Stories</strong><small>Dongeng baru tiap malam jam 20.00 WITA</small></span></label>' +
          '</fieldset>' +
          '<p class="jd-push-msg" role="status" aria-live="polite"></p>' +
          '<div class="jd-push-actions">' +
            '<button type="submit" class="clay-btn clay-btn--primary jd-push-save">Simpan &amp; Aktifkan</button>' +
            '<button type="button" class="clay-btn jd-push-off" data-push-unsub hidden>Berhenti langganan</button>' +
          '</div>' +
        '</form>' +
      '</div>';
    document.body.appendChild(el);

    var form = el.querySelector('form');
    var all = form.elements.all_topics;
    var topicBoxes = Array.prototype.slice.call(form.querySelectorAll('input[name="topic"]'));
    all.addEventListener('change', function () { topicBoxes.forEach(function (b) { b.checked = all.checked; }); clearMsg(); });
    topicBoxes.forEach(function (b) {
      b.addEventListener('change', function () { all.checked = topicBoxes.length > 0 && topicBoxes.every(function (x) { return x.checked; }); clearMsg(); });
    });
    form.addEventListener('change', clearMsg);
    form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
    el.querySelector('[data-push-unsub]').addEventListener('click', unsubscribe);
    el.addEventListener('click', function (e) { if (e.target.closest('[data-push-close]')) close(); });
    el.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); close(); return; }
      if (e.key !== 'Tab') return;
      var f = Array.prototype.filter.call(el.querySelectorAll('button, input, a[href]'), function (n) { return !n.disabled && !n.hidden && n.offsetParent !== null; });
      if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    return el;
  }

  function msg(text, kind) {
    var m = modal && modal.querySelector('.jd-push-msg');
    if (!m) return;
    m.textContent = text || '';
    m.classList.toggle('is-error', kind === 'error');
    m.classList.toggle('is-ok', kind === 'ok');
  }
  function clearMsg() { msg(''); }

  function fill() {
    var form = modal.querySelector('form');
    var p = state.prefs;
    var topics = p ? p.topics || [] : [];
    form.elements.must_know.checked = p ? !!p.must_know : context === 'berita';
    form.elements.all_topics.checked = p ? !!p.all_topics : false;
    form.elements.bedtime_stories.checked = p ? !!p.bedtime_stories : context === 'bedtime';
    form.querySelectorAll('input[name="topic"]').forEach(function (b) { b.checked = (p && p.all_topics) || topics.indexOf(b.value) !== -1; });
    var on = !!p;
    form.querySelector('.jd-push-save').textContent = on ? 'Simpan pilihan' : 'Simpan & Aktifkan';
    form.querySelector('[data-push-unsub]').hidden = !on;
  }

  function availability(cfg) {
    var notes = { ios: false, unsupported: false, denied: false, disabled: false };
    if (isIOS && !standalone) notes.ios = true;
    else if (!supported) notes.unsupported = true;
    else if (!cfg.enabled || !cfg.publicKey) notes.disabled = true;
    else if (Notification.permission === 'denied') notes.denied = true;
    Object.keys(notes).forEach(function (k) { modal.querySelector('[data-note="' + k + '"]').hidden = !notes[k]; });
    var blocked = notes.ios || notes.unsupported || notes.disabled;
    modal.querySelector('.jd-push-save').disabled = blocked && !state.prefs;
    return !blocked;
  }

  function open(trigger) {
    lastTrigger = trigger || null;
    context = (trigger && trigger.getAttribute('data-push-context')) || 'berita';
    loadConfig().then(function (cfg) {
      if (!modal) modal = build(cfg);
      return refresh().then(function () {
        fill();
        availability(cfg);
        clearMsg();
        modal.hidden = false;
        root.classList.add('jd-push-lock');
        var first = modal.querySelector('.jd-push-x');
        (first || modal.querySelector('.jd-push-dialog')).focus();
      });
    }).catch(function () {
      if (trigger) { trigger.classList.add('is-error'); setTimeout(function () { trigger.classList.remove('is-error'); }, 1500); }
    });
  }
  function close() {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    root.classList.remove('jd-push-lock');
    if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
  }

  function prefsFromForm() {
    var form = modal.querySelector('form');
    var topics = Array.prototype.filter.call(form.querySelectorAll('input[name="topic"]'), function (b) { return b.checked; }).map(function (b) { return b.value; });
    var allTopics = form.elements.all_topics.checked;
    return { must_know: form.elements.must_know.checked, all_topics: allTopics, topics: allTopics ? [] : topics, bedtime_stories: form.elements.bedtime_stories.checked };
  }

  function subscribeBrowser(cfg) {
    return registration().then(function (reg) {
      var key = keyBytes(cfg.publicKey);
      return reg.pushManager.getSubscription().then(function (existing) {
        if (existing) {
          var cur = existing.options && existing.options.applicationServerKey ? new Uint8Array(existing.options.applicationServerKey) : null;
          var same = cur && cur.length === key.length && cur.every(function (v, i) { return v === key[i]; });
          if (same || !cur) return existing;
          return existing.unsubscribe().then(function () { return null; });
        }
        return null;
      }).then(function (sub) {
        return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
      });
    });
  }

  function save() {
    var btn = modal.querySelector('.jd-push-save');
    var prefs = prefsFromForm();
    if (!supported) { msg('Browser ini belum mendukung notifikasi push.', 'error'); return; }
    if (!prefs.must_know && !prefs.all_topics && !prefs.topics.length && !prefs.bedtime_stories) {
      msg('Pilih minimal satu jenis notifikasi, ya.', 'error');
      return;
    }
    btn.classList.add('is-busy');
    msg('Menyimpan…');
    // Permission must be asked inside the click: no awaits before this call.
    var perm = Notification.permission === 'granted' ? Promise.resolve('granted') : Promise.resolve(Notification.requestPermission());
    loadConfig().then(function (cfg) {
      return perm.then(function (p) {
        if (p !== 'granted') { availability(cfg); throw new Error(p === 'denied' ? 'Izin notifikasi ditolak di browser.' : 'Izin notifikasi belum diberikan.'); }
        return subscribeBrowser(cfg);
      });
    }).then(function (sub) {
      var json = sub.toJSON();
      var enc = (window.PushManager && PushManager.supportedContentEncodings || ['aes128gcm']).indexOf('aes128gcm') !== -1 ? 'aes128gcm' : 'aesgcm';
      return api('subscribe', Object.assign({ endpoint: json.endpoint, keys: json.keys, content_encoding: enc }, prefs)).then(function (r) {
        state.sub = sub; state.prefs = r.preferences; setOn(true);
        fill();
        msg('Tersimpan! Notifikasi aktif di perangkat ini.', 'ok');
        setTimeout(close, 900);
      });
    }).catch(function (e) {
      msg(friendly(e, 'Gagal menyimpan. Coba lagi.'), 'error');
    }).then(function () { btn.classList.remove('is-busy'); });
  }

  /* Browser DOMExceptions come in English; our own errors are already Indonesian. */
  function friendly(e, fallback) {
    if (!e) return fallback;
    if (e.name === 'NotAllowedError') return 'Izin notifikasi ditolak atau tidak tersedia di mode ini (misalnya mode penyamaran/incognito).';
    if (e.name === 'AbortError' || e.name === 'InvalidStateError' || e.name === 'NotSupportedError') return 'Browser gagal mendaftar ke layanan notifikasi. Coba lagi sebentar lagi.';
    if (e.name === 'TypeError') return 'Koneksi bermasalah. Periksa internet lalu coba lagi.';
    return e.message || fallback;
  }

  function unsubscribe() {
    var btn = modal.querySelector('[data-push-unsub]');
    btn.classList.add('is-busy');
    msg('Menghentikan…');
    currentSub().then(function (sub) {
      if (!sub) return null;
      return api('unsubscribe', { endpoint: sub.endpoint }).then(function () { return sub.unsubscribe(); });
    }).then(function () {
      state.sub = null; state.prefs = null; setOn(false);
      fill();
      msg('Langganan dihentikan. Kamu tidak akan menerima notifikasi lagi.', 'ok');
    }).catch(function (e) {
      msg(friendly(e, 'Gagal. Coba lagi.'), 'error');
    }).then(function () { btn.classList.remove('is-busy'); });
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('[data-push-open]');
    if (!t) return;
    e.preventDefault();
    open(t);
  });
  document.addEventListener('pointerdown', function (e) {
    var t = e.target.closest && e.target.closest('.jd-push-bell, .jd-push-cta__btn');
    if (!t) return;
    t.classList.add('is-pressed');
    var up = function () { t.classList.remove('is-pressed'); document.removeEventListener('pointerup', up); document.removeEventListener('pointercancel', up); };
    document.addEventListener('pointerup', up); document.addEventListener('pointercancel', up);
  });

  // Quiet background check (no permission prompt): keep the "Aktif" state honest.
  if (supported && Notification.permission === 'granted') { refresh(); }
  else if (root.classList.contains('jd-push-on')) { setOn(false); }

  window.jdPush = { open: open, close: close, refresh: refresh, isIOS: isIOS, standalone: standalone, supported: supported };

  // Open the settings sheet from a notification action (/notifikasi or ?notif=atur). Never requests permission here.
  var autoOpen = location.pathname === '/notifikasi' || /(?:^|[?&])notif=atur(?:&|$)/.test(location.search);
  if (autoOpen) {
    var start = function () { open(document.querySelector('[data-push-open]')); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
  }
})();
