@php
    $q = $q ?? '';
    $sortHref = fn (string $s): string => '/game?sort='.$s.($q !== '' ? '&q='.urlencode($q) : '');
@endphp
        <div class="clay-section__header">
            <div>
                <{{ $headingTag ?? 'h1' }} class="clay-section__title">Katalog Game Daring</{{ $headingTag ?? 'h1' }}>
                <p style="color: var(--clay-ink-2); font-size: 15px; margin-top: 4px;">Mainkan aneka permainan peramban langsung tanpa instalasi.</p>
            </div>

            <div class="pills-bar" data-jd-chips style="margin-bottom: 0;" aria-label="Urutkan Game">
                <a href="{{ $sortHref('views') }}"
                   class="clay-pill clay-pill--peach @if($sort === 'views') is-active @endif"
                   @if($sort === 'views') aria-current="page" @endif>
                   Populer
                </a>
                <a href="{{ $sortHref('new') }}"
                   class="clay-pill clay-pill--peach @if($sort === 'new') is-active @endif"
                   @if($sort === 'new') aria-current="page" @endif>
                   Terbaru
                </a>
                <a href="{{ $sortHref('az') }}"
                   class="clay-pill clay-pill--peach @if($sort === 'az') is-active @endif"
                   @if($sort === 'az') aria-current="page" @endif>
                   A–Z
                </a>
            </div>
        </div>

        <form class="news-search game-search" id="game-search" data-jd-form data-jd-live role="search" method="get" action="/game"@if ($q !== '') data-jd-view="search" data-jd-params="{{ json_encode(['search_term' => mb_substr($q, 0, 60), 'search_scope' => 'game']) }}"@endif>
            <label class="sr-only" for="game-q">Cari game</label>
            <span class="game-search__field">
                <svg class="game-search__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="M20 20l-4.2-4.2" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                <input class="clay-input" id="game-q" type="search" name="q" value="{{ $q }}" placeholder="Cari game…" maxlength="60" autocomplete="off" enterkeyhint="search">
            </span>
            @if ($sort !== 'views')<input type="hidden" name="sort" value="{{ $sort }}">@endif
            <button class="clay-btn clay-btn--primary" type="submit">Cari</button>
        </form>
