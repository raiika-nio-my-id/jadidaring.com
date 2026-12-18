@extends('layouts.clay')

@push('head')
    <meta property="article:published_time" content="{{ $publishedWita }}">
    <meta property="article:modified_time" content="{{ $modifiedWita }}">
    <meta property="article:section" content="Bed Time Stories">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <link rel="preload" as="image" href="{{ \App\Services\BedtimeImage::src($story['id'], 800, $story['img']['v']) }}" imagesrcset="{{ \App\Services\BedtimeImage::src($story['id'], 480, $story['img']['v']) }} 480w, {{ \App\Services\BedtimeImage::src($story['id'], 800, $story['img']['v']) }} 800w, {{ \App\Services\BedtimeImage::src($story['id'], 1200, $story['img']['v']) }} 1200w" imagesizes="(min-width: 800px) 760px, 100vw" fetchpriority="high">
@endpush

@section('content')
    @php($en = ! $isId)
    <article class="clay-section news-article bedtime-article">
        <a href="{{ $listPath }}" class="news-back"><span aria-hidden="true">&larr;</span> {{ $isId ? 'Kembali ke Dongeng Pengantar Tidur' : 'Back to Bed Time Stories' }}</a>

        <div class="bt-topline">
            <p class="news-kicker"><span class="topic-badge topic-badge--static bedtime-badge">Bed Time Stories</span></p>
            @include('clay._bedtime-lang')
        </div>
        {{-- One title only, in the page's own language (Andika, 18 Dec): EN shows the English title, ID the Indonesian one. --}}
        @php($h1 = $en ? $story['title_en'] : (trim((string) ($story['title_id'] ?? '')) !== '' ? $story['title_id'] : $story['title_en']))
        <h1 class="clay-section__title" lang="{{ $en || trim((string) ($story['title_id'] ?? '')) === '' ? 'en' : 'id' }}" data-tts-item>{{ $h1 }}</h1>

        <div class="bedtime-credit-block">
            <p>
                <strong>{{ $en ? 'Author:' : 'Penulis:' }}</strong> {{ $story['author'] }}@if(!empty($story['author_origin'])) ({{ $story['author_origin'] }})@endif
            </p>
            @if (!empty($story['adapter']))
                <p class="bedtime-credit-block__adapter">
                    <strong>{{ $en ? 'Retold by:' : 'Diceritakan ulang oleh:' }}</strong> {{ $story['adapter'] }}
                </p>
            @endif
        </div>

        @php($im = $story['img'])
        <figure class="news-figure">
            <img class="news-hero" src="{{ \App\Services\BedtimeImage::src($story['id'], 800, $im['v']) }}"
                 srcset="{{ \App\Services\BedtimeImage::src($story['id'], 480, $im['v']) }} 480w, {{ \App\Services\BedtimeImage::src($story['id'], 800, $im['v']) }} 800w, {{ \App\Services\BedtimeImage::src($story['id'], 1200, $im['v']) }} 1200w"
                 sizes="(min-width: 800px) 760px, 100vw" width="1200" height="630" alt="{{ $im['alt'] }}" fetchpriority="high" decoding="async">
            @if ($im['photo'] && $im['credit'])
                <figcaption class="news-figure__credit">
                    {{ $en ? 'Photo' : 'Foto' }}: {{ $im['credit'] }}@if($im['license']) · {{ $im['license'] }}@endif
                    @if($im['source_url']) · <a href="{{ $im['source_url'] }}" rel="nofollow noopener noreferrer" target="_blank">{{ $en ? 'Photo source' : 'Sumber foto' }}</a>@endif
                </figcaption>
            @endif
        </figure>

        @include('clay._tts', ['ttsKind' => 'cerita', 'ttsUi' => $en ? 'en' : 'id', 'ttsLang' => substr($storyLang ?? ($story['language'] ?? 'id'), 0, 2)])

        <div class="news-body bedtime-body" data-tts-body>
            @foreach ($story['paragraphs'] as $p)
                <p lang="{{ $storyLang ?? $story['language'] }}">{{ $p }}</p>
            @endforeach
        </div>

        @if (!empty($story['moral']))
            <aside class="bedtime-moral" aria-label="{{ $en ? 'Moral of the story' : 'Pesan moral' }}">
                <h2>{{ $en ? 'Moral of the story' : 'Pesan moral' }}</h2>
                <p data-tts-item>&ldquo;{{ $story['moral'] }}&rdquo;</p>
            </aside>
        @endif

        @include('clay._share', ['shareUrl' => $canonicalUrl, 'shareTitle' => $en ? $story['title_en'] : $story['title'], 'shareType' => 'bedtime_story', 'shareId' => $story['id'], 'shareUi' => $en ? 'en' : 'id'])
        @include('clay._push-prompt', ['pushContext' => 'bedtime', 'pushLang' => $en ? 'en' : 'id'])
        @include('partials.ad-slot', ['adSlot' => 'bedtime_after_story'])

        @if ($prev || $next)
            <nav class="bedtime-nav" aria-label="{{ $en ? 'Previous and next story' : 'Cerita sebelum dan sesudahnya' }}" style="display: flex; justify-content: space-between; gap: 1rem; margin-top: 2rem; flex-wrap: wrap;">
                @if ($prev)
                    <a href="{{ $prev['url'] }}" class="clay-btn clay-btn--secondary" style="flex: 1; min-width: 200px; text-align: left;">
                        &larr; {{ $en ? $prev['title_en'] : $prev['title'] }}
                    </a>
                @else
                    <div style="flex: 1;"></div>
                @endif
                @if ($next)
                    <a href="{{ $next['url'] }}" class="clay-btn clay-btn--secondary" style="flex: 1; min-width: 200px; text-align: right;">
                        {{ $en ? $next['title_en'] : $next['title'] }} &rarr;
                    </a>
                @endif
            </nav>
        @endif

        @if (!empty($others))
            <section class="bedtime-others" style="margin-top: 3rem;">
                <h2 class="clay-section__title" style="font-size: 1.35rem; margin-bottom: 1rem;">{{ $en ? 'More stories' : 'Cerita lainnya' }}</h2>
                <div class="news-grid">
                    @include('clay._bedtime-cards', ['stories' => $others])
                </div>
            </section>
        @endif
    </article>
@endsection
