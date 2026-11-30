@foreach($games as $game)
    <a href="/game/{{ $game['subdomain'] }}" class="game-card{{ !empty($game['pinned']) ? ' game-card--pinned' : '' }}" data-jd-click="select_content" data-jd-params='{"content_type":"game","item_id":"{{ $game['subdomain'] }}"}'>
        <div class="game-card__media">
            @if(!empty($game['pinned']))<span class="game-card__pin">📌 Disematkan</span>@endif
            @if(!empty($game['image']))
                <img src="{{ $game['image'] }}" alt="Cuplikan gameplay {{ $game['title'] }}" width="640" height="337" decoding="async" @if(!empty($game['pinned'])) loading="eager" fetchpriority="high" @else loading="lazy" @endif>
            @else
                <div class="game-card__avatar">
                    {{ $game['avatar'] ?? '🎮' }}
                </div>
            @endif
        </div>
        <h2 class="game-card__title">{{ $game['title'] }}</h2>
        <p class="game-card__desc">{{ $game['description'] ?: 'Game web santai dan seru untuk dimainkan bersama kawan.' }}</p>
        <div class="game-card__footer">
            <span class="game-card__badge">
                @if($sort === 'new')
                    Baru
                @else
                    Mainkan
                @endif
            </span>
            <span class="game-card__play">Buka Game &rarr;</span>
        </div>
    </a>
    @if (! empty($adInfeed) && $loop->iteration === 6 && ! $loop->last)
        @include('partials.ad-slot', ['adSlot' => 'game_catalog_infeed', 'adInGrid' => true])
    @endif
@endforeach
