{{-- EN / ID switch between a story (or listing) and its paired language page. Rendered only when the pair exists. --}}
@if (! empty($langSwitch))
    <nav class="bt-lang" data-current="{{ $langSwitch['current'] }}" aria-label="Bahasa cerita / Story language">
        <a href="{{ $langSwitch['en'] }}" class="bt-lang__opt" hreflang="en" lang="en" title="English" @if ($langSwitch['current'] === 'en') aria-current="true" @endif>EN</a>
        <a href="{{ $langSwitch['id'] }}" class="bt-lang__opt" hreflang="id" lang="id" title="Bahasa Indonesia" @if ($langSwitch['current'] === 'id') aria-current="true" @endif>ID</a>
    </nav>
@endif
