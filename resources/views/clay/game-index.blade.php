@extends('layouts.clay')

@if(($q ?? '') === '')
@push('head')
    @php($__base = \App\Support\Seo::base())
    <script type="application/ld+json">{!! \App\Support\Seo::json([chr(64).'context' => 'https://schema.org', chr(64).'graph' => [
        ['@type' => 'CollectionPage', '@id' => $__base.'/game#page', 'name' => 'Katalog Game Daring', 'description' => $metaDescription, 'url' => $canonicalUrl, 'inLanguage' => 'id-ID',
            'isPartOf' => ['@id' => \App\Support\Seo::siteId()], 'publisher' => ['@id' => \App\Support\Seo::orgId()],
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => (int) ($total ?? $games->count()), 'itemListElement' => $games->values()->map(fn (array $g, int $i): array => [
                '@type' => 'ListItem', 'position' => ($inf['page'] ?? 1) > 1 ? (($inf['page'] - 1) * \App\Http\Controllers\ClayController::GAMES_PER_PAGE) + $i + 1 : $i + 1,
                'url' => $__base.'/game/'.$g['subdomain'], 'name' => $g['title'],
            ])->all()]],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $__base.'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Game', 'item' => $__base.'/game']]],
    ]]) !!}</script>
@endpush
@endif

@section('content')
    <div class="clay-section">
        @include('clay._game-head', ['sort' => $sort, 'q' => $q ?? ''])

        <div data-jd-slot="list">
        @if(($q ?? '') !== '')
            <p class="game-search__meta" aria-live="polite">
                @if($games->isEmpty())
                    Tidak ada game untuk “{{ $q }}”.
                @else
                    {{ $total }} game cocok dengan “{{ $q }}”.
                @endif
                <a class="clay-pill clay-pill--peach game-search__clear" href="/game{{ $sort !== 'views' ? '?sort='.$sort : '' }}">Hapus pencarian</a>
            </p>
        @endif
        @if($games->isEmpty())
            <div class="clay-card clay-card--peach clay-empty">
                <div class="clay-empty__icon" aria-hidden="true">&#127918;</div>
                @if(($q ?? '') !== '')
                    <h2 class="clay-empty__title">Game belum ketemu</h2>
                    <p class="clay-empty__text">Coba kata lain, misalnya judul game atau jenis permainannya.</p>
                @else
                    <h2 class="clay-empty__title">Belum ada game tersedia</h2>
                    <p class="clay-empty__text">Saat ini belum ada game yang dipublikasikan. Silakan cek kembali nanti.</p>
                @endif
            </div>
        @else
            <div class="game-grid" data-jd-inf-list>
                @include('clay._game-cards', ['games' => $games, 'sort' => $sort, 'adInfeed' => true])
            </div>
        @endif
        @include('clay._inf-more', ['inf' => $inf ?? null])
        </div>
    </div>
@endsection
