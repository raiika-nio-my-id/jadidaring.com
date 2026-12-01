@extends('layouts.clay')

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
        @include('clay._articles', ['adInfeed' => true, 'articles' => $articles, 'emptyText' => ! empty($q) ? 'Tidak ada berita '.strtolower($topicName).' yang cocok dengan pencarian Anda.' : 'Belum ada artikel untuk topik '.strtolower($topicName).'. Pantau terus pembaruan dari redaksi kami!'])
        @include('clay._inf-more', ['inf' => $inf ?? null])
        </div>
    </div>
@endsection
