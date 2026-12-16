@extends('layouts.clay')

@push('head')
    <script type="application/ld+json">{!! json_encode($collectionLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <div class="clay-section">
        <div data-jd-slot="top">
            @include('clay._bedtime-head', ['headLang' => $lang ?? 'en'])
        </div>

        <div data-jd-slot="list" class="news-list-wrap">
            <div class="news-grid" data-jd-inf-list>
                @include('clay._bedtime-cards', ['stories' => $stories])
            </div>
            @include('clay._inf-more', ['inf' => $inf ?? null])
        </div>
    </div>
@endsection
