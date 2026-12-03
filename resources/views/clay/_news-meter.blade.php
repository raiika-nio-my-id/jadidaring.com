@php($m = $meter)
<section class="clay-card clay-card--sky news-meter" data-tone="{{ $m['tone'] }}" style="--meter-value: {{ (int) $m['value'] }}" aria-labelledby="meter-h">
    <div class="news-meter__head">
        <h2 id="meter-h" class="news-meter__label">{{ $m['label'] }}</h2>
        <p class="news-meter__verdict"><span class="news-meter__band">{{ $m['band'] }}</span><span class="news-meter__num" aria-hidden="true">{{ (int) $m['value'] }}</span></p>
    </div>
    <div class="news-meter__gauge" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) $m['value'] }}" aria-valuetext="{{ $m['band'] }} ({{ (int) $m['value'] }} dari 100), dari {{ $m['min'] }} sampai {{ $m['max'] }}">
        <div class="news-meter__rail">
            <div class="news-meter__track"></div>
            <span class="news-meter__marker"></span>
        </div>
        <div class="news-meter__ends">
            <span>{{ $m['min'] }}</span>
            <span>{{ $m['max'] }}</span>
        </div>
    </div>
    <div class="news-meter__foot">
        <p class="news-meter__tag">Penilaian AI, bukan data resmi</p>
        <details class="news-meter__why">
            <summary>Kenapa?</summary>
            <p>{{ $m['reason'] }}</p>
        </details>
    </div>
</section>
