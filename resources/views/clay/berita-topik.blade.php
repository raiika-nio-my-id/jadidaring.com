@extends('layouts.clay')

@if (! empty($breadcrumbLd))
@push('head')
    <script type="application/ld+json">{!! \App\Support\Seo::json($breadcrumbLd) !!}</script>
@endpush
@endif

@section('content')
    <div class="clay-section">
        <div data-jd-slot="top">
        <div class="clay-section__header">
            <h1 class="clay-section__title">Berita: {{ $topicName }}</h1>
            @include('clay._push-bell', ['pushContext' => 'berita'])
        </div>
        @if (! empty($intro))
        <section class="clay-card clay-card--lavender topic-intro" aria-label="Tentang berita {{ strtolower($topicName) }}">
            <p class="topic-intro__text">{{ $intro }}</p>
            @if (! empty($featured))
                <p class="topic-intro__label" id="topic-featured-h">Berita {{ strtolower($topicName) }} pilihan</p>
                <ul class="topic-intro__links" aria-labelledby="topic-featured-h">
                    @foreach ($featured as $f)
                        <li><a href="{{ $f['url'] }}">{{ $f['title'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
        @endif
        </div>

        @include('clay._berita-controls')

        <div data-jd-slot="list">
        @if (! empty($emptyTopic))
        <div class="clay-card clay-card--sky clay-empty">
            <div class="clay-empty__icon" aria-hidden="true">&#128240;</div>
            <h2 class="clay-empty__title">Berita {{ strtolower($topicName) }} segera hadir</h2>
            <p class="clay-empty__text">Rubrik ini baru dibuka. Artikel pertamanya akan muncul di sini begitu terbit.</p>
        </div>
        @if (! empty($latestOther))
            <h2 class="topic-empty-more">Sambil menunggu, baca berita terbaru lainnya</h2>
            @include('clay._articles', ['articles' => $latestOther])
            <div class="news-more"><a href="/berita" class="clay-btn clay-btn--primary">Lihat semua berita &rarr;</a></div>
        @endif
        @else
        @include('clay._articles', ['adInfeed' => true, 'articles' => $articles, 'emptyText' => ! empty($q) ? 'Tidak ada berita '.strtolower($topicName).' yang cocok dengan pencarian Anda.' : 'Belum ada artikel untuk topik '.strtolower($topicName).'. Pantau terus pembaruan dari redaksi kami!'])
        @include('clay._inf-more', ['inf' => $inf ?? null])
        @endif
        </div>
    </div>
@endsection
