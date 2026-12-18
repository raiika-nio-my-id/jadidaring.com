/* Top-left Menu (≡) on level-1 pages: slide-in drawer + PWA "Install App".
   beforeinstallprompt is captured by a tiny inline script in the layout head (window.__jdInstall), because it can
   fire before deferred scripts run. Install button states: installed | prompt | guide (inline how-to, never a dead tap). */
(function (root) {
  'use strict';

  function isStandalone(win) {
    try {
      if (win.navigator && win.navigator.standalone === true) return true;
      var mm = win.matchMedia;
      return !!mm && (mm.call(win, '(display-mode: standalone)').matches || mm.call(win, '(display-mode: fullscreen)').matches || mm.call(win, '(display-mode: minimal-ui)').matches);
    } catch (e) { return false; }
  }
  /* 'installed' | 'prompt' | 'guide' */
  function installState(o) {
    if (o.standalone || o.installed) return 'installed';
    if (o.hasPrompt) return 'prompt';
    return 'guide';
  }
  function isIOS(nav) {
    var ua = (nav && nav.userAgent) || '';
    return /iPhone|iPad|iPod/.test(ua) || (nav && nav.platform === 'MacIntel' && nav.maxTouchPoints > 1);
  }

  var api = { isStandalone: isStandalone, installState: installState, isIOS: isIOS };
  if (typeof module !== 'undefined' && module.exports) { module.exports = api; }
  if (typeof document === 'undefined') return;

  var menu = document.querySelector('[data-jd-menu]');
  var opener = document.querySelector('[data-jd-menu-open]');
  if (!menu || !opener) return;

  var panel = menu.querySelector('.jd-menu__panel');
  var html = document.documentElement;
  var installed = false;
  var open = false;
  var closeTimer = 0;

  function state() {
    return installState({ standalone: isStandalone(window), installed: installed, hasPrompt: !!window.__jdInstall });
  }

  var installBtn = menu.querySelector('[data-jd-install]');
  var installedEl = menu.querySelector('[data-jd-installed]');
  var guide = menu.querySelector('[data-jd-install-guide]');

  function renderInstall() {
    var s = state();
    if (installBtn) installBtn.hidden = s === 'installed';
    if (installedEl) installedEl.hidden = s !== 'installed';
    if (s === 'installed' && guide) { guide.hidden = true; if (installBtn) installBtn.setAttribute('aria-expanded', 'false'); }
  }
  function showGuide() {
    if (!guide) return;
    var ios = isIOS(navigator);
    guide.querySelectorAll('[data-jd-guide]').forEach(function (p) { p.hidden = p.getAttribute('data-jd-guide') !== (ios ? 'ios' : 'other'); });
    guide.hidden = false;
    if (installBtn) installBtn.setAttribute('aria-expanded', 'true');
  }
  if (installBtn) {
    installBtn.addEventListener('click', function () {
      var s = state();
      if (s === 'installed') { renderInstall(); return; }
      var ev = window.__jdInstall;
      if (s === 'prompt' && ev && typeof ev.prompt === 'function') {
        window.__jdInstall = null; /* a beforeinstallprompt event can only be prompted once */
        try {
          ev.prompt();
          var choice = ev.userChoice;
          if (choice && typeof choice.then === 'function') {
            choice.then(function (c) {
              if (c && c.outcome === 'accepted') { installed = true; }
              renderInstall();
            }).catch(function () { renderInstall(); });
          }
        } catch (e) { showGuide(); }
        renderInstall();
        return;
      }
      if (guide && !guide.hidden) { guide.hidden = true; installBtn.setAttribute('aria-expanded', 'false'); return; }
      showGuide();
    });
  }
  window.addEventListener('jd-install-ready', renderInstall);
  window.addEventListener('appinstalled', function () { installed = true; window.__jdInstall = null; renderInstall(); });
  renderInstall();

  function focusables() {
    return Array.prototype.filter.call(panel.querySelectorAll('a[href], button:not([disabled])'), function (el) {
      return !el.hidden && el.offsetParent !== null;
    });
  }
  function openMenu() {
    if (open) return;
    open = true;
    clearTimeout(closeTimer);
    renderInstall();
    menu.hidden = false;
    void menu.offsetWidth; /* start the slide from the closed position */
    menu.classList.add('is-open');
    html.classList.add('jd-menu-lock');
    opener.setAttribute('aria-expanded', 'true');
    var c = panel.querySelector('.jd-menu__close');
    (c || panel).focus({ preventScroll: true });
  }
  function closeMenu(restoreFocus) {
    if (!open) return;
    open = false;
    menu.classList.remove('is-open');
    html.classList.remove('jd-menu-lock');
    opener.setAttribute('aria-expanded', 'false');
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    clearTimeout(closeTimer);
    closeTimer = setTimeout(function () { if (!open) menu.hidden = true; }, reduce ? 0 : 240);
    if (restoreFocus !== false) opener.focus({ preventScroll: true });
  }

  opener.addEventListener('click', function () { open ? closeMenu() : openMenu(); });
  menu.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[data-jd-menu-close]')) closeMenu();
  });
  document.addEventListener('keydown', function (e) {
    if (!open) return;
    if (e.key === 'Escape') { e.preventDefault(); closeMenu(); return; }
    if (e.key !== 'Tab') return;
    var f = focusables();
    if (!f.length) { e.preventDefault(); panel.focus(); return; }
    var first = f[0], last = f[f.length - 1], a = document.activeElement;
    if (e.shiftKey && (a === first || a === panel || !panel.contains(a))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && (a === last || !panel.contains(a))) { e.preventDefault(); first.focus(); }
  });

  /* Notifications: open the existing push settings sheet when this page has it, otherwise follow /notifikasi. */
  var notif = menu.querySelector('[data-jd-menu-notif]');
  if (notif) {
    notif.addEventListener('click', function (e) {
      var bell = document.querySelector('[data-push-open]');
      if (!bell || !window.jdPush || typeof window.jdPush.open !== 'function') return;
      e.preventDefault();
      closeMenu(false);
      window.jdPush.open(opener);
    });
  }

  /* Following a menu link closes the drawer (also fine for bfcache restores). */
  menu.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (a && !e.defaultPrevented) closeMenu(false);
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) closeMenu(false); });
  if (window.matchMedia) {
    var desk = matchMedia('(min-width: 768px)');
    var onDesk = function () { if (desk.matches) closeMenu(false); };
    if (desk.addEventListener) desk.addEventListener('change', onDesk);
  }
})(typeof window !== 'undefined' ? window : this);
