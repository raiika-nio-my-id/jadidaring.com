/* Scroll-linked top header: it moves with the finger, no timed animation.
   Scrolling down pushes it up by the scrolled distance (clamped to its height); scrolling up pulls it back by the
   distance scrolled up, so one header-height of upward scroll shows it fully. Fully shown at the very top.
   Negative scrollTop (iOS top bounce) and scrollTop beyond the maximum (bottom bounce) are ignored. */
(function (root) {
  'use strict';

  /* Pure step: state {offset (-h..0), lastY}, current scrollTop y, header height h, max scrollTop maxY -> new state. */
  function step(state, y, h, maxY) {
    var cy = Math.max(0, Math.min(y, Math.max(0, maxY)));
    var offset = state.offset - (cy - state.lastY);
    if (offset < -h) offset = -h;
    if (offset > 0) offset = 0;
    /* near the top the header can never be hidden more than the page has scrolled, so it is whole at y = 0 */
    if (offset < -cy) offset = 0 - cy;
    return { offset: offset, lastY: cy };
  }

  if (typeof module !== 'undefined' && module.exports) { module.exports = { step: step }; }
  if (typeof document === 'undefined') return;

  var header = document.querySelector('[data-jd-header]');
  if (!header) return;
  var h = header.offsetHeight || 56;
  var state = { offset: 0, lastY: Math.max(0, window.pageYOffset || 0) };
  var written = 0, ticking = false;

  function maxScroll() {
    var de = document.documentElement;
    return Math.max(0, de.scrollHeight - window.innerHeight);
  }
  function write() {
    var v = Math.round(state.offset * 2) / 2;
    if (v === written) return;
    written = v;
    header.style.transform = v === 0 ? '' : 'translate3d(0,' + v + 'px,0)';
  }
  function frame() {
    ticking = false;
    var y = window.pageYOffset || document.documentElement.scrollTop || 0;
    state = step(state, y, h, maxScroll());
    write();
  }
  function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(frame);
  }
  function reveal() {
    state = { offset: 0, lastY: Math.max(0, Math.min(window.pageYOffset || 0, maxScroll())) };
    write();
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', function () { h = header.offsetHeight || h; onScroll(); }, { passive: true });
  window.addEventListener('pageshow', reveal);
  header.addEventListener('focusin', reveal);
  window.__jdHeader = { reveal: reveal, step: step };
})(typeof window !== 'undefined' ? window : this);
