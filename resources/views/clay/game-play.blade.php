{{-- Git game page (docs/games-in-git.md): site layout with a slim main nav, game document in a same-origin frame below it. --}}
@extends('layouts.clay')

@section('bodyclass', 'is-game-page')

@php($guide = \App\Support\GameGuides::for($slug ?? ''))

@push('head')
    <script type="application/ld+json">{!! \App\Support\Seo::json([chr(64).'context' => 'https://schema.org', chr(64).'graph' => [
        array_filter(['@type' => 'VideoGame', '@id' => $canonicalUrl.'#game', 'name' => $game['shortTitle'], 'description' => $game['description'], 'url' => $canonicalUrl,
            'image' => ! empty($gameImage) ? ['@type' => 'ImageObject', 'url' => $gameImage, 'width' => 640, 'height' => 337, 'caption' => 'Cuplikan gameplay '.$game['shortTitle']] : null,
            'inLanguage' => 'id', 'genre' => 'Casual', 'gamePlatform' => 'Web browser', 'applicationCategory' => 'Game', 'operatingSystem' => 'Web Browser',
            'playMode' => $playMode ?? 'SinglePlayer', 'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR', 'availability' => 'https://schema.org/InStock', 'url' => $canonicalUrl],
            'publisher' => ['@id' => \App\Support\Seo::orgId()], 'isPartOf' => ['@id' => \App\Support\Seo::siteId()]], fn ($v) => $v !== null),
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => \App\Support\Seo::base().'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Game', 'item' => \App\Support\Seo::base().'/game'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $game['shortTitle'], 'item' => $canonicalUrl]]],
    ]]) !!}</script>
    <style>
        /* Android Chrome: the root must never scroll (that collapses/shifts the toolbar and 100dvh then overshoots the visible area, cutting off the game's bottom controls). Lock html+body to the screen; JS sets --jd-vh to the real visible height. */
        html:has(body.is-game-page) { height: 100%; overflow: hidden; overscroll-behavior: none; }
        body.is-game-page { position: fixed; top: 0; left: 0; right: 0; height: 100vh; height: 100dvh; height: var(--jd-vh, 100dvh); min-height: 0; overflow: hidden; overscroll-behavior: none; }
        .is-game-page .clay-footer, .is-game-page .clay-bottom-nav { display: none !important; }
        .is-game-page .clay-header { flex: none; position: relative; height: auto; padding: 8px 0; -webkit-backdrop-filter: none; backdrop-filter: none; }
        .is-game-page .clay-header .clay-shell { height: auto; }
        .is-game-page .clay-header__bar { display: flex; justify-content: space-between; height: auto; }
        .is-game-page .clay-header__bar > .clay-brand { margin-right: auto; }
        .is-game-page .clay-header .clay-shell, .is-game-page .clay-main > .clay-shell { max-width: none; padding: 0 10px; }
        .is-game-page .clay-header__bar { padding: 4px 6px 4px 14px; gap: 10px; }
        .is-game-page .clay-brand { gap: 8px; }
        .is-game-page .clay-brand__logo { width: 30px; height: 30px; }
        .is-game-page .clay-brand__name { font-size: 20px; }
        .is-game-page .clay-nav__link { min-height: 38px; padding: 6px 14px; }
        .is-game-page .clay-header__actions { gap: 8px; }
        .is-game-page .theme-toggle { min-height: 38px; min-width: 38px; width: 38px; height: 38px; }
        .is-game-page .clay-main { flex: 1 1 auto; min-height: 0; display: flex; padding: 0 0 10px; }
        .is-game-page .clay-main > .clay-shell { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; }
        .game-stage { position: relative; flex: 1 1 auto; min-height: 0; overflow: hidden; border-radius: var(--radius-md); background: {{ $game['themeColor'] !== '' ? $game['themeColor'] : '#2f7fd1' }}; box-shadow: var(--clay-out); }
        .game-frame { display: block; width: 100%; height: 100%; border: 0; }
        .game-stage:fullscreen { border-radius: 0; }
        .game-stage:-webkit-full-screen { border-radius: 0; }
        .game-fs .icon-shrink, .game-fs[aria-pressed="true"] .icon-grow { display: none; }
        .game-fs[aria-pressed="true"] .icon-shrink { display: block; }
        .game-stage__exit { position: absolute; z-index: 2; top: max(6px, env(safe-area-inset-top)); left: 50%; transform: translateX(-50%); border: 0; border-radius: var(--radius-pill); padding: 6px 14px; min-height: 36px; background: rgba(20, 16, 40, .62); color: #fff; font: 700 13px/1 var(--font-body); cursor: pointer; }
        .game-stage__exit[hidden] { display: none; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        /* Fallback "fullscreen" where the Fullscreen API is missing (iPhone Safari): hide the nav, frame covers the screen. */
        .is-game-full .clay-header { display: none; }
        .is-game-full .game-stage { position: fixed; inset: 0; z-index: 1000; border-radius: 0; }
        .is-game-full .clay-consent { z-index: 1001; }
        @media (max-width: 767px) {
            .is-game-page .clay-header .clay-shell, .is-game-page .clay-main > .clay-shell { padding: 0 6px; }
            .is-game-page .clay-header { padding: 6px 0; }
            .is-game-page .clay-main { padding-bottom: 6px; }
            .game-stage { border-radius: var(--radius-sm); }
            .is-game-page .clay-consent { bottom: 12px; }
        }
        /* Phones in landscape: thinnest nav so the game keeps its height. */
        @media (max-height: 500px) {
            .is-game-page .clay-header { padding: 4px 0; }
            .is-game-page .clay-header__bar { padding: 2px 4px 2px 10px; }
            .is-game-page .clay-brand__logo { width: 26px; height: 26px; }
            .is-game-page .clay-brand__name { font-size: 18px; }
            .is-game-page .clay-brand__sub { display: none; }
            .is-game-page .clay-nav__link { min-height: 32px; padding: 4px 12px; font-size: 14px; }
            .is-game-page .theme-toggle { min-height: 32px; min-width: 32px; width: 32px; height: 32px; padding: 6px; }
            .is-game-page .clay-main { padding-bottom: 4px; }
            .game-stage { border-radius: var(--radius-sm); }
            .is-game-page .clay-consent { bottom: 8px; }
        }
        /* Back to the game list (replaces the old floating Game Hub link). Press feedback is instant (pointerdown). */
        .game-back { flex: none; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; color: inherit; transition: transform .08s ease, filter .08s ease; -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
        .game-back svg { width: 20px; height: 20px; }
        .game-back:active, .game-back.is-pressed { transform: scale(.88); filter: brightness(.92); }
        .is-game-page .clay-header__bar { padding-left: 6px; }
        /* Guide sheet ("Cara main"): always in the HTML, opened from the header so it never takes space from the game. */
        .game-help { flex: none; transition: transform .08s ease, filter .08s ease; -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
        .game-help svg { width: 20px; height: 20px; }
        .game-help:active, .game-help.is-pressed { transform: scale(.88); filter: brightness(.92); }
        .game-guide { width: min(640px, calc(100vw - 16px)); max-height: min(82vh, 760px); margin: auto; padding: 0; border: 0; border-radius: var(--radius-md); background: var(--clay-surface, #fff); color: var(--clay-ink, #1d1b2e); box-shadow: 0 18px 60px rgba(0, 0, 0, .35); overflow: hidden; }
        .game-guide::backdrop { background: rgba(14, 12, 28, .55); }
        .game-guide[open] { display: flex; flex-direction: column; }
        .game-guide__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px 10px 20px; border-bottom: 1px solid rgba(127, 127, 127, .2); }
        .game-guide__head h2 { margin: 0; font: 800 20px/1.25 var(--font-display, inherit); }
        .game-guide__close { flex: none; min-width: 44px; min-height: 44px; border: 0; border-radius: var(--radius-pill); background: rgba(127, 127, 127, .16); color: inherit; font: 700 18px/1 var(--font-body); cursor: pointer; transition: transform .08s ease; touch-action: manipulation; }
        .game-guide__close:active, .game-guide__close.is-pressed { transform: scale(.9); }
        .game-guide__body { overflow-y: auto; overscroll-behavior: contain; padding: 12px 20px 22px; font-size: 16px; line-height: 1.6; }
        .game-guide__body h3 { margin: 18px 0 8px; font-size: 17px; }
        .game-guide__body p, .game-guide__body ol, .game-guide__body ul { margin: 0 0 10px; }
        .game-guide__body ol, .game-guide__body ul { padding-left: 24px; }
        .game-guide__body li + li { margin-top: 8px; }
        .game-guide__faq h4 { margin: 12px 0 4px; font-size: 16px; }
        @media (max-width: 767px) {
            .game-guide { width: 100vw; max-width: 100vw; max-height: 85vh; margin: auto 0 0; border-radius: var(--radius-md) var(--radius-md) 0 0; }
            .game-guide__body { padding: 10px 16px calc(20px + env(safe-area-inset-bottom)); }
        }
    </style>
@endpush

@section('headerStart')
    <a href="/game" class="theme-toggle game-back" data-game-back aria-label="Kembali ke daftar game" title="Kembali ke daftar game">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
    </a>
@endsection

@section('headerActions')
    @if (! empty($guide))
        <button type="button" class="theme-toggle game-help" data-game-help aria-haspopup="dialog" aria-controls="game-guide" aria-label="Cara main {{ $game['shortTitle'] }}" title="Cara main">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M9.3 9.2a2.8 2.8 0 0 1 5.4 1c0 1.9-2.7 2.5-2.7 4"/><path d="M12 17.6h.01"/></svg>
        </button>
    @endif
    <button type="button" class="theme-toggle game-fs" data-game-fs aria-pressed="false" aria-label="Layar penuh" title="Layar penuh">
        <svg class="icon-grow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/><path d="M8 21H5a2 2 0 0 1-2-2v-3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
        <svg class="icon-shrink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8h3a2 2 0 0 0 2-2V3"/><path d="M21 8h-3a2 2 0 0 1-2-2V3"/><path d="M3 16h3a2 2 0 0 1 2 2v3"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/></svg>
    </button>
@endsection

@section('content')
    <h1 class="sr-only">{{ $game['shortTitle'] }}</h1>
    <p class="sr-only">{{ $game['description'] }} <a href="{{ $termsUrl }}">Syarat &amp; Ketentuan</a></p>
    <div class="game-stage" data-game-stage>
        <iframe class="game-frame" data-game-frame data-src="{{ $playUrl }}" title="{{ $game['shortTitle'] }}" allow="fullscreen; autoplay; microphone" allowfullscreen></iframe>
        <button type="button" class="game-stage__exit" data-game-fs-exit hidden>&#x2715; Keluar layar penuh</button>
    </div>
    <noscript><p>Aktifkan JavaScript untuk bermain {{ $game['shortTitle'] }}.</p></noscript>
    @if (! empty($guide))
        <dialog class="game-guide" id="game-guide" data-game-guide aria-labelledby="game-guide-title">
            <div class="game-guide__head">
                <h2 id="game-guide-title">Cara main {{ $game['shortTitle'] }}</h2>
                <button type="button" class="game-guide__close" data-game-guide-close aria-label="Tutup panduan">&#x2715;</button>
            </div>
            <div class="game-guide__body">
                <p>{{ $guide['intro'] }}</p>
                <h3>Cara main</h3>
                <ol>
                    @foreach ($guide['how'] as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
                <h3>Kontrol</h3>
                <ul>
                    @foreach ($guide['controls'] as $control)
                        <li>{{ $control }}</li>
                    @endforeach
                </ul>
                @if (! empty($guide['tips']))
                    <h3>Tips</h3>
                    <ul>
                        @foreach ($guide['tips'] as $tip)
                            <li>{{ $tip }}</li>
                        @endforeach
                    </ul>
                @endif
                <h3>Pertanyaan umum</h3>
                <div class="game-guide__faq">
                    @foreach ($guide['faq'] as $item)
                        <h4>{{ $item['q'] }}</h4>
                        <p>{{ $item['a'] }}</p>
                    @endforeach
                </div>
            </div>
        </dialog>
    @endif
    <script>
        (function () {
            var d = document, stage = d.querySelector('[data-game-stage]'), frame = d.querySelector('[data-game-frame]');
            var btn = d.querySelector('[data-game-fs]'), exit = d.querySelector('[data-game-fs-exit]');
            /* #hash (e.g. #gamemaster) is not sent to the server, so hand it to the game here. */
            frame.src = frame.getAttribute('data-src') + (location.hash || '');
            /* Size the page to what is actually visible (toolbar, gesture bar), not 100dvh guesses. */
            var vv = window.visualViewport;
            function fit() {
                var h = Math.round(vv ? vv.height * (vv.scale || 1) : window.innerHeight) || window.innerHeight;
                if (window.innerHeight && h > window.innerHeight) { h = window.innerHeight; }
                d.documentElement.style.setProperty('--jd-vh', h + 'px');
                if (window.scrollY || window.scrollX) { window.scrollTo(0, 0); }
            }
            fit();
            window.addEventListener('resize', fit);
            window.addEventListener('orientationchange', function () { setTimeout(fit, 250); });
            window.addEventListener('pageshow', fit);
            if (vv) { vv.addEventListener('resize', fit); }
            frame.addEventListener('load', function () { try { frame.contentWindow.focus({ preventScroll: true }); } catch (e) {} });
            function nativeEl() { return d.fullscreenElement || d.webkitFullscreenElement || null; }
            function cssOn() { return d.body.classList.contains('is-game-full'); }
            function on() { return !!nativeEl() || cssOn(); }
            function sync() {
                var v = on();
                btn.setAttribute('aria-pressed', v ? 'true' : 'false');
                btn.setAttribute('aria-label', v ? 'Keluar layar penuh' : 'Layar penuh');
                btn.title = v ? 'Keluar layar penuh' : 'Layar penuh';
                exit.hidden = !v;
                stage.setAttribute('data-fs', nativeEl() ? 'native' : (cssOn() ? 'css' : 'off'));
            }
            function fallback() { d.body.classList.add('is-game-full'); sync(); }
            function enter() {
                var req = stage.requestFullscreen || stage.webkitRequestFullscreen;
                if (!req) { fallback(); return; }
                try { var p = req.call(stage); if (p && p.catch) { p.catch(fallback); } } catch (e) { fallback(); }
            }
            function leave() {
                if (nativeEl()) { try { var p = (d.exitFullscreen || d.webkitExitFullscreen).call(d); if (p && p.catch) { p.catch(function () {}); } } catch (e) {} }
                d.body.classList.remove('is-game-full');
                sync();
            }
            btn.addEventListener('click', function () { if (on()) { leave(); } else { enter(); } });
            exit.addEventListener('click', leave);
            d.addEventListener('fullscreenchange', sync);
            d.addEventListener('webkitfullscreenchange', sync);
            d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && cssOn()) { leave(); } });
            sync();

            /* Guide sheet: native <dialog> (Escape closes it), backdrop click closes, focus returns to the game. */
            var help = d.querySelector('[data-game-help]'), guide = d.querySelector('[data-game-guide]');
            if (help && guide) {
                var pressable = function (el) {
                    el.addEventListener('pointerdown', function () { el.classList.add('is-pressed'); });
                    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { el.addEventListener(t, function () { el.classList.remove('is-pressed'); }); });
                };
                var closeBtn = guide.querySelector('[data-game-guide-close]');
                pressable(help);
                pressable(closeBtn);
                help.addEventListener('click', function () {
                    if (guide.open) { return; }
                    if (typeof guide.showModal === 'function') { guide.showModal(); } else { guide.setAttribute('open', ''); }
                    help.setAttribute('aria-expanded', 'true');
                });
                var shut = function () { if (typeof guide.close === 'function') { guide.close(); } else { guide.removeAttribute('open'); } };
                closeBtn.addEventListener('click', shut);
                guide.addEventListener('click', function (e) { if (e.target === guide) { shut(); } });
                guide.addEventListener('close', function () {
                    help.setAttribute('aria-expanded', 'false');
                    try { frame.contentWindow.focus({ preventScroll: true }); } catch (x) {}
                });
                help.setAttribute('aria-expanded', 'false');
            }

            /* Back: history.back() only when the previous page is this site's game list, else open /game. */
            var back = d.querySelector('[data-game-back]');
            if (back) {
                var press = function () { back.classList.add('is-pressed'); };
                var release = function () { back.classList.remove('is-pressed'); };
                back.addEventListener('pointerdown', press);
                ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { back.addEventListener(t, release); });
                window.addEventListener('pageshow', release);
                back.addEventListener('click', function (e) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) { return; }
                    var fromList = false;
                    try { var r = new URL(d.referrer); fromList = r.origin === location.origin && /^\/game\/?$/.test(r.pathname); } catch (x) {}
                    if (fromList && history.length > 1) { e.preventDefault(); press(); history.back(); }
                });
            }
        })();
    </script>
@endsection
