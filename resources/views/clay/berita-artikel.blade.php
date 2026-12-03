@extends('layouts.clay')

@push('head')
    <meta property="article:published_time" content="{{ $publishedWita }}">
    <meta property="article:modified_time" content="{{ $modifiedWita }}">
    <meta property="article:section" content="{{ $topicName }}">
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @if (! empty($faqLd))
    <script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    <link rel="preload" as="image" href="{{ \App\Services\NewsImage::src($article['id'], 800, $article['img']['v']) }}" imagesrcset="{{ \App\Services\NewsImage::src($article['id'], 480, $article['img']['v']) }} 480w, {{ \App\Services\NewsImage::src($article['id'], 800, $article['img']['v']) }} 800w, {{ \App\Services\NewsImage::src($article['id'], 1200, $article['img']['v']) }} 1200w" imagesizes="(min-width: 800px) 760px, 100vw" fetchpriority="high">
@endpush

@section('content')
    <article class="clay-section news-article" data-jd-article data-jd-view="view_article" data-jd-params="{{ json_encode(['article_id' => (int) $article['id'], 'topic' => (string) $article['topic']]) }}">
        <a href="/berita/{{ $article['topic'] }}" class="news-back" data-news-back data-fallback="/berita/{{ $article['topic'] }}"><span aria-hidden="true">&larr;</span> Kembali ke daftar berita</a>


        <p class="news-kicker"><span class="topic-badge topic-badge--static topic-badge--{{ $article['topic'] }}">{{ $topicName }}</span></p>
        <h1 class="clay-section__title" data-tts-item>{{ $article['title'] }}</h1>
        <p class="news-meta news-meta-row"><a class="news-byline" href="/redaksi">Redaksi Jaring</a><span class="news-meta__sep" aria-hidden="true">·</span><time class="news-date" data-jd-time="wd" datetime="{{ $article['published_at'] }}"><svg class="news-date__icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg><span data-jd-t>{{ \Illuminate\Support\Carbon::parse($article['published_at'])->wita(true) }}</span></time></p>

        @php($im = $article['img'])
        <figure class="news-figure">
            <img class="news-hero" src="{{ \App\Services\NewsImage::src($article['id'], 800, $im['v']) }}"
                 srcset="{{ \App\Services\NewsImage::src($article['id'], 480, $im['v']) }} 480w, {{ \App\Services\NewsImage::src($article['id'], 800, $im['v']) }} 800w, {{ \App\Services\NewsImage::src($article['id'], 1200, $im['v']) }} 1200w"
                 sizes="(min-width: 800px) 760px, 100vw" width="1200" height="630" alt="{{ $im['alt'] }}" fetchpriority="high" decoding="async">
            @if ($im['photo'])
                <figcaption class="news-figure__credit">Foto: {{ $im['credit'] }} · {{ $im['license'] }} · <a href="{{ $im['source_url'] }}" rel="nofollow noopener noreferrer" target="_blank">Sumber foto</a></figcaption>
            @endif
        </figure>

        @php([$bodyHead, $bodyTail] = \App\Support\NewsBody::splitForAd($article['paragraphs']))
        @php($bodyHtml = $bodyHead.$bodyTail)
        @include('clay._tts', ['ttsKind' => 'artikel', 'ttsLang' => 'id', 'ttsModes' => str_contains($bodyHtml, 'class="news-keypoints"')])

        <p class="news-lead" data-tts-item>{{ $article['summary'] }}</p>

        <div class="news-body" data-tts-body>
            {!! $bodyHead !!}
            @if ($bodyTail !== '')
                @include('partials.ad-slot', ['adSlot' => 'article_mid'])
                {!! $bodyTail !!}
            @endif
        </div>

        @if (! empty($faq))
        <section class="clay-card clay-card--sky news-faq" id="faq" aria-labelledby="faq-h">
            <h2 id="faq-h">Tanya jawab singkat</h2>
            @foreach ($faq as $item)
                <div class="news-faq__item">
                    <h3 class="news-faq__q">{{ $item['q'] }}</h3>
                    <p class="news-faq__a">{{ $item['a'] }}</p>
                </div>
            @endforeach
        </section>
        @endif

        @include('clay._share', ['shareUrl' => 'https://'.config('singlepage.base_domain').'/berita/'.$article['topic'].'/'.$article['slug'], 'shareTitle' => $article['title'], 'shareType' => 'article', 'shareId' => $article['id']])
        @include('clay._push-prompt', ['pushContext' => 'berita'])
        @include('partials.ad-slot', ['adSlot' => 'article_after_body'])

        <section class="clay-card clay-card--mint news-sources" aria-labelledby="sumber-h">
            <h2 id="sumber-h">Sumber</h2>
            <ul>
                @foreach ($article['sources'] as $s)
                    <li><a href="{{ $s['url'] }}" rel="nofollow noopener noreferrer" target="_blank">{{ $s['title'] }}</a> <small>({{ $s['domain'] }})</small></li>
                @endforeach
            </ul>
        </section>

        <section class="clay-card clay-card--lavender news-comments" id="komentar"
            data-url="/berita/{{ $article['topic'] }}/{{ $article['slug'] }}/komentar"
            data-auth="{{ auth()->check() ? '1' : '0' }}"@can('access-admin-panel') data-mod-base="/admin/berita/komentar/"@endcan>
            <h2>Diskusi</h2>

            <div class="news-poll" id="diskusi" data-poll data-url="/api/poll/{{ $article['id'] }}" data-n="{{ count($article['poll']['options']) }}">
                <p class="news-poll__q" id="poll-q">{{ $article['poll']['q'] }}</p>
                <div class="news-poll__opts" role="group" aria-labelledby="poll-q">
                    @foreach ($article['poll']['options'] as $i => $opt)
                        <button type="button" class="news-poll__opt" data-opt="{{ $i }}" aria-pressed="false">
                            <span class="news-poll__bar" aria-hidden="true"></span>
                            <span class="news-poll__label">{{ $opt }}</span>
                            <span class="news-poll__pct" aria-hidden="true"></span>
                        </button>
                    @endforeach
                </div>
                <p class="news-poll__note" role="status" aria-live="polite">Pilih satu jawaban, hasilnya langsung terlihat.</p>
                <p class="news-poll__cta">Punya pendapat sendiri? <button type="button" class="news-poll__write" data-poll-write>Tulis komentar</button></p>
            </div>

            @if (! empty($article['social']))
            <div class="news-netizen" id="kata-netizen" aria-labelledby="netizen-h">
                <h3 id="netizen-h">Kata netizen</h3>
                <p class="news-netizen__label">Dari X · bukan komentar pembaca Jadidaring</p>
                <div class="news-netizen__list">
                    @foreach ($article['social'] as $p)
                        <article class="news-netizen__post">
                            <div class="news-netizen__who">
                                <span class="news-netizen__ava" aria-hidden="true">{{ $p['initials'] }}</span>
                                <div class="news-netizen__id">
                                    <strong>{{ $p['name'] }}</strong>
                                    <span class="news-netizen__meta">&#64;{{ $p['handle'] }}@if (! empty($p['posted'])) <span aria-hidden="true">·</span> {{ $p['posted'] }}@endif</span>
                                </div>
                            </div>
                            @if (! empty($p['excerpt']))
                                <p class="news-netizen__text">{{ $p['excerpt'] }}</p>
                            @endif
                            <a class="news-netizen__link" href="{{ $p['url'] }}" rel="nofollow noopener noreferrer" target="_blank">Lihat di X ↗</a>
                        </article>
                    @endforeach
                </div>
            </div>
            @endif

            <h3 class="news-comments__sub">Komentar</h3>
            <div class="news-comments__list" aria-live="polite"><p class="news-comments__hint">Komentar dimuat saat Anda menggulir ke sini…</p></div>
            @auth
                <form class="clay-form news-comments__form" hidden>
                    <label for="c-body">Tulis komentar</label>
                    <textarea class="clay-input" id="c-body" name="body" rows="3" maxlength="1000" required></textarea>
                    <button class="clay-btn clay-btn--primary" type="submit">Kirim</button>
                    <p class="news-comments__msg" role="status"></p>
                </form>
            @else
                <p><a href="/masuk">Masuk</a> atau <a href="/daftar">daftar</a> untuk berkomentar.</p>
            @endauth
        </section>
    </article>
    <script src="{{ \App\Support\AssetUrl::to('js/news-comments.js') }}" defer></script>
    <script src="{{ \App\Support\AssetUrl::to('js/news-poll.js') }}" defer></script>
    <script src="{{ \App\Support\AssetUrl::to('js/news-nav.js') }}" defer></script>
@endsection
