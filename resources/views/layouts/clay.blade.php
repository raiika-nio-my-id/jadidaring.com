<!DOCTYPE html>
<html lang="{{ $htmlLang ?? 'id' }}">
@php $uiEn = ($uiLang ?? 'id') === 'en'; @endphp
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\Seo::title($metaTitle ?? null) }}</title>
    <meta name="description" content="{{ \App\Support\Seo::description($metaDescription ?? 'Platform game web, berita, dan komunitas digital Indonesia yang seru dan ringan.') }}">
    @if(!empty($noindex))
    <meta name="robots" content="{{ ! empty($noindexFollow) ? 'noindex, follow' : 'noindex,nofollow' }}">
    @else
    <meta name="robots" content="max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    @endif
    @if(!empty($relPrev))<link rel="prev" href="https://{{ config('singlepage.base_domain') }}{{ $relPrev }}">@endif
    @if(!empty($relNext))<link rel="next" href="https://{{ config('singlepage.base_domain') }}{{ $relNext }}">@endif
    <link rel="canonical" href="{{ $canonicalUrl ?? (request()->getScheme() . '://' . config('singlepage.base_domain') . request()->getRequestUri()) }}">

    <meta property="og:title" content="{{ $metaTitle ?? 'Jadidaring' }}">
    <meta property="og:description" content="{{ $metaDescription ?? 'Platform game web, berita, dan komunitas digital Indonesia yang seru dan ringan.' }}">
    <meta property="og:url" content="{{ $canonicalUrl ?? (request()->getScheme() . '://' . config('singlepage.base_domain') . request()->getRequestUri()) }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    @isset($ogImage)
        @if($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="{{ $ogImageWidth ?? 1200 }}">
    <meta property="og:image:height" content="{{ $ogImageHeight ?? 630 }}">
    @if(!empty($ogImageType))<meta property="og:image:type" content="{{ $ogImageType }}">@endif
    @if(!empty($ogImageAlt))<meta property="og:image:alt" content="{{ $ogImageAlt }}">
    <meta name="twitter:image:alt" content="{{ $ogImageAlt }}">@endif
    <meta name="twitter:image" content="{{ $ogImage }}">
        @endif
    @endisset
    <meta property="og:site_name" content="Jadidaring">
    <meta name="twitter:card" content="{{ ! empty($ogImage) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle ?? 'Jadidaring' }}">
    <meta name="twitter:description" content="{{ $metaDescription ?? 'Platform game web, berita, dan komunitas digital Indonesia yang seru dan ringan.' }}">

    @if (! empty($hreflangs) && is_array($hreflangs))
        @foreach ($hreflangs as $__hl => $__href)
    <link rel="alternate" hreflang="{{ $__hl }}" href="{{ $__href }}">
        @endforeach
    @else
    <link rel="alternate" hreflang="id" href="{{ $canonicalUrl ?? (request()->getScheme() . '://' . config('singlepage.base_domain') . request()->getRequestUri()) }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl ?? (request()->getScheme() . '://' . config('singlepage.base_domain') . request()->getRequestUri()) }}">
    @endif
    @if (! empty($ogLocale))<meta property="og:locale" content="{{ $ogLocale }}">@endif
    @php
        $__pfColor = str_contains($__env->yieldContent('bodyclass'), 'is-profile') && isset($config['theme']['bg']['color']) && is_string($config['theme']['bg']['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $config['theme']['bg']['color'])
            ? $config['theme']['bg']['color'] : null;
    @endphp
    <meta name="theme-color" content="{{ $__pfColor ?? '#F7F2EC' }}"@if ($__pfColor) data-fixed="1"@endif>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Jadidaring">
    <link rel="alternate" type="application/rss+xml" title="Berita Jadidaring" href="/berita/rss.xml">
    <script type="application/ld+json">{!! \App\Support\Seo::json([chr(64).'context' => 'https://schema.org', chr(64).'graph' => [\App\Support\Seo::website(), \App\Support\Seo::organization()]]) !!}</script>
    @include('partials.favicons')

    <link rel="preload" as="font" type="font/woff2" href="{{ \App\Support\AssetUrl::to('fonts/nunito-latin.woff2') }}" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="{{ \App\Support\AssetUrl::to('fonts/baloo2-latin.woff2') }}" crossorigin>

    <style>{!! \App\Support\InlineCss::fonts() !!}{!! \App\Support\InlineCss::clay() !!}</style>
    @include('partials.theme-boot')
    @php $__bcHead = $__env->yieldContent('bodyclass'); @endphp
    @unless (str_contains($__bcHead, 'is-game-page') || str_contains($__bcHead, 'is-embed') || str_contains($__bcHead, 'is-live-edit'))
    <script>window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();window.__jdInstall=e;window.dispatchEvent(new Event('jd-install-ready'));});window.addEventListener('appinstalled',function(){window.__jdInstall=null;});</script>
    @endunless
    @unless (str_contains($__env->yieldContent('bodyclass'), 'is-game-page') || str_contains($__env->yieldContent('bodyclass'), 'is-embed'))
    {{-- Full-screen game canvases and embeds stay ad-free (no ads next to game controls). --}}
    @include('partials.adsense-head')
    @endunless
    @stack('head')
    @unless (str_contains($__env->yieldContent('bodyclass'), 'is-game-page') || str_contains($__env->yieldContent('bodyclass'), 'is-embed'))
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::to('css/jd-vt.css') }}">
    @endunless
    @can('access-admin-panel')
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::to('css/jd-mod.css') }}">
    @endcan
    @if (str_contains($__env->yieldContent('bodyclass'), 'is-game-page'))
        {{-- Game pages keep no skeleton/nav JS, but must still opt in: a page that opts out makes the opted-in /game list abort its transition with an uncaught "ViewTransition opt-in disabled". --}}
        <style>@media (prefers-reduced-motion: no-preference){@view-transition{navigation:auto}::view-transition-group(root){animation-duration:.18s}::view-transition-old(root),::view-transition-new(root){animation-duration:.18s;animation-timing-function:ease-in-out}}</style>
    @endif
</head>
<body class="{{ trim($__env->yieldContent('bodyclass')) }}">
    @php $__up = isset($navUp) ? $navUp : \App\Support\NavParent::forRequest(request(), $uiEn); @endphp
    @php
        $__bc = $__env->yieldContent('bodyclass');
        $__menuOff = str_contains($__bc, 'is-game-page') || str_contains($__bc, 'is-embed') || str_contains($__bc, 'is-live-edit');
        $__menu = ! $__up && ! $__menuOff && ! $__env->hasSection('headerStart');
    @endphp
    <header class="clay-header" data-jd-header>
        <div class="clay-shell">
            <div class="clay-header__bar">
                @hasSection('headerStart')
                    @yield('headerStart')
                @elseif ($__up)
                    <a href="{{ $__up['url'] }}" class="clay-header__back" data-nav-up aria-label="{{ ($uiEn ? 'Back to ' : 'Kembali ke ') . $__up['label'] }}" title="{{ ($uiEn ? 'Back to ' : 'Kembali ke ') . $__up['label'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    </a>
                @elseif (! $__menuOff)
                    {{-- Level-1 pages have no up-link: top-left ≡ opens the site menu (Install App + links). Mobile only. --}}
                    <button type="button" class="clay-header__menu" data-jd-menu-open aria-haspopup="dialog" aria-controls="jd-menu" aria-expanded="false" aria-label="Menu" title="Menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                @endif
                <a href="/" class="clay-brand" aria-label="Jaring Jadi Daring, beranda">
                    <span class="clay-brand__logo">
                        <img class="clay-logo clay-logo--light" src="{{ \App\Support\AssetUrl::to('marketing/images/logo-mark-light.svg') }}" alt="Jadi Daring" width="36" height="36">
                        <img class="clay-logo clay-logo--dark" src="{{ \App\Support\AssetUrl::to('marketing/images/logo-mark-white.svg') }}" alt="" width="36" height="36" aria-hidden="true">
                    </span>
                    <span class="clay-brand__text"><span class="clay-brand__name">Jaring</span><span class="clay-brand__sub" aria-hidden="true">Jadi Daring</span></span>
                </a>

                <nav class="clay-nav" aria-label="{{ $uiEn ? 'Main navigation' : 'Navigasi Utama' }}">
                    <a href="/berita" class="clay-nav__link" @if(request()->is('berita*')) aria-current="page" @endif>{{ $uiEn ? 'News' : 'Berita' }}</a>
                    <a href="/bed-time-stories" class="clay-nav__link" @if(request()->is('bed-time-stories*', 'id/dongeng*')) aria-current="page" @endif>Bed Time Stories</a>
                    <a href="/game" class="clay-nav__link" @if(request()->is('game*')) aria-current="page" @endif>Game</a>
                    <a href="/komunitas" class="clay-nav__link" @if(request()->is('komunitas*')) aria-current="page" @endif>{{ $uiEn ? 'Community' : 'Komunitas' }}</a>
                    @if (auth()->check() && ! auth()->user()->username)
                        <a href="{{ auth()->user()->isAdmin() ? '/admin' : '/akun' }}" class="clay-nav__link clay-nav__me" @if(request()->is('admin*', 'akun*')) aria-current="page" @endif><span class="clay-me__av" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?: 'A', 0, 1)) }}</span><span class="clay-me__name">{{ auth()->user()->isAdmin() ? 'Admin' : (auth()->user()->name ?: ($uiEn ? 'Account' : 'Akun')) }}</span></a>
                    @elseauth
                        <a href="/u/{{ auth()->user()->username }}" class="clay-nav__link clay-nav__me" title="{{ $uiEn ? 'Signed in as' : 'Masuk sebagai' }} {{ '@'.auth()->user()->username }}" @if(request()->is('akun*') || request()->is('u/'.auth()->user()->username)) aria-current="page" @endif><span class="clay-me__av" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?: auth()->user()->username, 0, 1)) }}</span><span class="clay-me__name">{{ auth()->user()->name ?: auth()->user()->username }}</span></a>
                    @else
                        <a href="/masuk" class="clay-nav__link" @if(request()->is('masuk', 'daftar')) aria-current="page" @endif>{{ $uiEn ? 'Sign in' : 'Masuk' }}</a>
                    @endauth
                </nav>

                <div class="clay-header__actions">
                    @yield('headerActions')
                    @include('partials.theme-toggle')
                </div>
            </div>
        </div>
    </header>

    @if ($__menu)
    @include('partials.menu-drawer')
    @endif

    <main class="clay-main">
        <div class="clay-shell">
            @yield('content')
        </div>
    </main>

    <footer class="clay-footer">
        <div class="clay-shell">
            <div class="clay-footer__links">
                <a href="/tentang">{!! $uiEn ? 'About' : 'Tentang' !!}</a>
                <a href="/redaksi">{!! $uiEn ? 'Editorial team' : 'Redaksi' !!}</a>
                <a href="/kebijakan-redaksi">{!! $uiEn ? 'Editorial policy' : 'Kebijakan Redaksi' !!}</a>
                <a href="/kebijakan-koreksi">{!! $uiEn ? 'Corrections policy' : 'Kebijakan Koreksi' !!}</a>
                <a href="/kebijakan-privasi">{!! $uiEn ? 'Privacy policy' : 'Kebijakan Privasi' !!}</a>
                <a href="/kontak">{!! $uiEn ? 'Contact' : 'Kontak' !!}</a>
                <a href="/syarat-ketentuan">{!! $uiEn ? 'Terms &amp; conditions' : 'Syarat &amp; Ketentuan' !!}</a>
                <a href="/berita/rss.xml">RSS</a>
                <a href="/berita">{!! $uiEn ? 'News' : 'Berita' !!}</a>
                <a href="/bed-time-stories">Bed Time Stories</a>
                <a href="/game">Game</a>
                <a href="/komunitas">{!! $uiEn ? 'Community' : 'Komunitas' !!}</a>
            </div>
            <div class="clay-footer__social">
                <a href="https://www.instagram.com/jadidaringnews/" target="_blank" rel="noopener" aria-label="Instagram Jadidaring News" class="clay-footer__ig">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"></rect><circle cx="12" cy="12" r="4"></circle><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"></circle></svg>
                </a>
            </div>
            <p>&copy; {{ date('Y') }} Jadidaring. {{ $uiEn ? 'All rights reserved.' : 'Hak cipta dilindungi undang-undang.' }}</p>
        </div>
    </footer>

    <nav class="clay-bottom-nav" aria-label="{{ $uiEn ? 'Mobile navigation' : 'Navigasi Seluler' }}">
        <a href="/berita" class="clay-bottom-nav__item" @if(request()->is('berita*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                <path d="M18 14h-8"></path>
                <path d="M15 18h-5"></path>
                <path d="M10 6h8v4h-8V6Z"></path>
            </svg>
            <span>{{ $uiEn ? 'News' : 'Berita' }}</span>
        </a>
        <a href="/game" class="clay-bottom-nav__item" @if(request()->is('game*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="6" y1="12" x2="10" y2="12"></line>
                <line x1="8" y1="10" x2="8" y2="14"></line>
                <line x1="15" y1="13" x2="15.01" y2="13"></line>
                <line x1="18" y1="11" x2="18.01" y2="11"></line>
                <rect x="2" y="6" width="20" height="12" rx="4"></rect>
            </svg>
            <span>Game</span>
        </a>
        <a href="/komunitas" class="clay-bottom-nav__item" @if(request()->is('komunitas*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span>{{ $uiEn ? 'Community' : 'Komunitas' }}</span>
        </a>
        <a href="/bed-time-stories" class="clay-bottom-nav__item" @if(request()->is('bed-time-stories*', 'id/dongeng*')) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"></path>
            </svg>
            <span>Bed Time</span>
        </a>
        <a href="{{ auth()->check() && auth()->user()->username ? '/u/'.auth()->user()->username : (auth()->check() ? (auth()->user()->isAdmin() ? '/admin' : '/akun') : '/masuk') }}" class="clay-bottom-nav__item" @if(auth()->check() && (request()->is('akun*') || request()->is('u/'.auth()->user()->username))) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>@auth<span class="clay-me__tab">{{ \Illuminate\Support\Str::limit(auth()->user()->name ?: auth()->user()->username, 9, '…') }}</span>@else {{ $uiEn ? 'Account' : 'Akun' }} @endauth</span>
        </a>
    </nav>

    @unless (str_contains($__env->yieldContent('bodyclass'), 'is-game-page') || str_contains($__env->yieldContent('bodyclass'), 'is-embed'))
    {{-- Static parts of the nav targets, rendered from the same partials as the real pages; jd-vt.js clones one into the skeleton overlay so only the listing is skeleton. --}}
    <template id="jd-sk-berita"><div class="clay-section"><div><div class="clay-section__header"><div class="clay-section__title">Berita Terkini</div></div></div>@include('clay._berita-controls', ['q' => '', 'popular' => false, 'currentTopic' => null, 'topics' => \App\Http\Controllers\ClayController::TOPICS])<div class="news-grid" data-sk></div></div></template>
    <template id="jd-sk-bedtime"><div class="clay-section"><div>@include('clay._bedtime-head', ['headLang' => 'en', 'headSkeleton' => true])</div><div class="news-grid" data-sk></div></div></template>
    <template id="jd-sk-game"><div class="clay-section">@include('clay._game-head', ['sort' => 'views', 'headingTag' => 'div'])<div class="game-grid" data-sk></div></div></template>
    <template id="jd-sk-komunitas"><div class="clay-section ch-page">@include('clay._komunitas-feed-head', ['headingTag' => 'div'])@include('clay._komunitas-tabs', ['tab' => 'terbaru'])@auth<a class="ch-cta" href="#" tabindex="-1"><span aria-hidden="true">✏️</span> Lagi mikirin apa? Tulis di profilmu</a>@endauth<div class="ch-list ch-list--feed" data-sk></div></div></template>
    @auth<template id="jd-sk-profil"><div class="member-page">@include('clay._profile-bar', ['isOwner' => true])<div data-sk></div></div></template>@endauth
    @endunless
    @include('partials.ga4-consent')
    @unless (str_starts_with(request()->getHost(), 'admin.'))
        <script>if('serviceWorker' in navigator){window.addEventListener('load',function(){navigator.serviceWorker.register('/sw.js?v=6',{scope:'/'}).catch(function(){});});}</script>
    @endunless
    <script src="{{ \App\Support\AssetUrl::to('js/theme.js') }}" defer></script>
    <script src="{{ \App\Support\AssetUrl::to('js/local-time.js') }}" defer></script>
    <script src="{{ \App\Support\AssetUrl::to('js/jd-filters.js') }}" defer></script>
    <script src="{{ \App\Support\AssetUrl::to('js/jd-jiggle.js') }}" defer></script>
    @if ($__menu)
    {{-- Capture the install prompt early (it can fire before deferred scripts run). --}}
    <script src="{{ \App\Support\AssetUrl::to('js/jd-menu.js') }}" defer></script>
    @endif
    @unless (str_contains($__env->yieldContent('bodyclass'), 'is-game-page') || str_contains($__env->yieldContent('bodyclass'), 'is-embed') || str_contains($__env->yieldContent('bodyclass'), 'is-live-edit'))
    <script src="{{ \App\Support\AssetUrl::to('js/jd-header.js') }}" defer></script>
    @endunless
    @unless (str_contains($__env->yieldContent('bodyclass'), 'is-game-page') || str_contains($__env->yieldContent('bodyclass'), 'is-embed'))
    <script src="{{ \App\Support\AssetUrl::to('js/jd-vt.js') }}" defer></script>
    @endunless
    @can('access-admin-panel')
    <script src="{{ \App\Support\AssetUrl::to('js/jd-mod.js') }}" defer></script>
    @endcan
</body>
</html>
