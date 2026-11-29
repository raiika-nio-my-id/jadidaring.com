@extends('layouts.clay')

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
                @include('clay._game-cards', ['games' => $games, 'sort' => $sort])
            </div>
        @endif
        @include('clay._inf-more', ['inf' => $inf ?? null])
        </div>
    </div>
@endsection
