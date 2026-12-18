{{-- Slide-in site menu (opened by the top-left ≡ button on level-1 pages). Included only when that button is rendered.
     Install App: jd-menu.js uses the captured beforeinstallprompt, shows "installed" inside the installed PWA,
     or expands a short how-to (iOS Share / browser menu) so the tap is never dead. $uiEn = English UI. --}}
<div class="jd-menu" id="jd-menu" data-jd-menu hidden>
    <div class="jd-menu__backdrop" data-jd-menu-close aria-hidden="true"></div>
    <div class="jd-menu__panel" role="dialog" aria-modal="true" aria-labelledby="jd-menu-title" tabindex="-1">
        <div class="jd-menu__head">
            <div class="jd-menu__brand">
                <img class="clay-logo clay-logo--light" src="{{ \App\Support\AssetUrl::to('marketing/images/logo-mark-light.svg') }}" alt="" width="32" height="32">
                <img class="clay-logo clay-logo--dark" src="{{ \App\Support\AssetUrl::to('marketing/images/logo-mark-white.svg') }}" alt="" width="32" height="32" aria-hidden="true">
                <h2 class="jd-menu__title" id="jd-menu-title">Menu</h2>
            </div>
            <button type="button" class="jd-menu__close" data-jd-menu-close aria-label="{{ $uiEn ? 'Close menu' : 'Tutup menu' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div class="jd-menu__install" data-jd-install-box>
            <button type="button" class="jd-menu__install-btn" data-jd-install aria-expanded="false" aria-controls="jd-menu-install-guide">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                <span>{{ $uiEn ? 'Install App' : 'Install Aplikasi' }}</span>
            </button>
            <p class="jd-menu__installed" data-jd-installed hidden>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                <span>{{ $uiEn ? 'App installed' : 'Aplikasi sudah terpasang' }}</span>
            </p>
            <div class="jd-menu__guide" id="jd-menu-install-guide" data-jd-install-guide hidden>
                <p data-jd-guide="ios" hidden>{{ $uiEn ? 'On iPhone/iPad: tap the Share button in Safari, then choose “Add to Home Screen”.' : 'Di iPhone/iPad: ketuk tombol Bagikan (Share) di Safari, lalu pilih “Tambahkan ke Layar Utama”.' }}</p>
                <p data-jd-guide="other" hidden>{{ $uiEn ? 'Open your browser menu (⋮), then choose “Install app” or “Add to Home screen”.' : 'Buka menu browser (⋮), lalu pilih “Install aplikasi” atau “Tambahkan ke layar utama”.' }}</p>
            </div>
            <noscript><p class="jd-menu__guide-ns">{{ $uiEn ? 'To install: open your browser menu and choose “Install app” or “Add to Home Screen”.' : 'Untuk memasang: buka menu browser lalu pilih “Install aplikasi” atau “Tambahkan ke Layar Utama”.' }}</p></noscript>
        </div>

        <nav class="jd-menu__links" aria-label="{{ $uiEn ? 'Site menu' : 'Menu situs' }}">
            <a href="/notifikasi" class="jd-menu__link" data-jd-menu-notif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                <span>{{ $uiEn ? 'Notifications' : 'Notifikasi' }}</span>
                <span class="jd-menu__status jd-push-when-on">{{ $uiEn ? 'On' : 'Aktif' }}</span>
            </a>
            <a href="/tentang" class="jd-menu__link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 11v5.5"/><path d="M12 7.6h.01"/></svg>
                <span>{{ $uiEn ? 'About' : 'Tentang' }}</span>
            </a>
            <a href="/kontak" class="jd-menu__link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3.5 7l8.5 6 8.5-6"/></svg>
                <span>{{ $uiEn ? 'Contact' : 'Kontak' }}</span>
            </a>
            <a href="/kebijakan-privasi" class="jd-menu__link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7.5 3v5.5c0 4.6-3.1 8.3-7.5 9.5-4.4-1.2-7.5-4.9-7.5-9.5V6L12 3z"/></svg>
                <span>{{ $uiEn ? 'Privacy policy' : 'Kebijakan Privasi' }}</span>
            </a>
            <a href="/kebijakan-koreksi" class="jd-menu__link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <span>{{ $uiEn ? 'Corrections policy' : 'Kebijakan Koreksi' }}</span>
            </a>
        </nav>
    </div>
</div>
