/* Chip click feedback (trial): clicked chip jiggles while settling into the pressed state (capture phase: runs before the optimistic press). Own file/commit so it can be reverted alone. */
(function () {
  'use strict';
  if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function play(el, cls) {
    el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls);
    el.addEventListener('animationend', function h() { el.classList.remove(cls); el.removeEventListener('animationend', h); });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-jd-chips] a');
    if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.getAttribute('aria-current') === 'page') return;
    play(a, 'jd-jig');
  }, true);
  /* Same jiggle on the header back button, logo, theme toggle and bottom-nav items (tap = :active squish, release = jiggle). */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.clay-bottom-nav__item, .clay-brand, .clay-header__back, .clay-header__menu, .clay-header .theme-toggle, .jd-menu__close, .jd-menu__install-btn, .jd-menu__link');
    if (!b || e.button || e.metaKey || e.ctrlKey || e.shiftKey) return;
    play(b, 'jd-jig');
  }, true);
})();
