/* Share row on news articles + Bed Time Stories: native share sheet and copy link with instant feedback. */
(function () {
  'use strict';
  document.querySelectorAll('[data-jd-share]').forEach(function (box) {
    var url = box.getAttribute('data-url') || location.href;
    var title = box.getAttribute('data-title') || document.title;
    var nativeBtn = box.querySelector('[data-share-native]');
    var copyBtn = box.querySelector('[data-share-copy]');
    var copyLabel = box.querySelector('[data-share-copy-label]');
    var msg = box.querySelector('.jd-share__msg');
    var resetT = 0;
    var en = box.getAttribute('data-ui') === 'en';
    var T = en
      ? { copied: 'Copied!', fail: 'Copy failed', ok: 'Link copied to clipboard.', manual: 'Copy manually: ', copy: 'Copy link' }
      : { copied: 'Tersalin!', fail: 'Gagal menyalin', ok: 'Tautan disalin ke papan klip.', manual: 'Salin manual: ', copy: 'Salin tautan' };

    box.querySelectorAll('.jd-share__btn').forEach(function (b) {
      b.addEventListener('pointerdown', function () { b.classList.add('is-pressed'); });
      ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { b.addEventListener(ev, function () { b.classList.remove('is-pressed'); }); });
    });

    if (nativeBtn) {
      if (typeof navigator.share !== 'function') nativeBtn.hidden = true;
      nativeBtn.addEventListener('click', function () {
        if (typeof navigator.share !== 'function') return;
        nativeBtn.classList.add('is-busy');
        navigator.share({ title: title, url: url }).catch(function () {}).then(function () { nativeBtn.classList.remove('is-busy'); });
      });
    }

    function fallbackCopy() {
      var ta = document.createElement('textarea');
      ta.value = url; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.top = '-1000px'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select(); ta.setSelectionRange(0, url.length);
      var ok = false; try { ok = document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
      return ok;
    }
    function done(ok) {
      clearTimeout(resetT);
      copyBtn.classList.toggle('is-copied', ok);
      copyLabel.textContent = ok ? T.copied : T.fail;
      msg.textContent = ok ? T.ok : T.manual + url;
      resetT = setTimeout(function () { copyBtn.classList.remove('is-copied'); copyLabel.textContent = T.copy; if (ok) msg.textContent = ''; }, 2200);
    }
    if (copyBtn) copyBtn.addEventListener('click', function () {
      copyBtn.classList.add('is-copied'); copyLabel.textContent = T.copied; // instant feedback; corrected below if it fails
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(fallbackCopy()); });
      } else { done(fallbackCopy()); }
    });
  });
})();
