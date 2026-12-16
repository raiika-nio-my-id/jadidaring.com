@php($ga4 = (string) config('services.ga4.measurement_id'))
@php($ga4 = preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4) === 1 ? $ga4 : '')
@php($cen = ($uiLang ?? 'id') === 'en')
@if ($ga4 !== '')
    <div id="consent-banner" class="clay-consent" role="dialog" aria-label="{{ $cen ? 'Analytics consent' : 'Persetujuan analitik' }}" hidden>
        @if ($cen)
            <p>We use Google Analytics to understand how the site is used{{ \App\Support\AdSense::showsAds() ? ' and Google ad cookies for more relevant ads' : '' }}. Data is only collected if you agree. <a href="/kebijakan-privasi#cookie">Privacy policy</a></p>
        @else
            <p>Kami memakai Google Analytics untuk memahami penggunaan situs{{ \App\Support\AdSense::showsAds() ? ' dan cookie iklan Google untuk iklan yang lebih relevan' : '' }}. Data hanya dikumpulkan jika Anda setuju. <a href="/kebijakan-privasi#cookie">Kebijakan Privasi</a></p>
        @endif
        <div>
            <button type="button" class="clay-btn clay-btn--mint" data-consent="granted">{{ $cen ? 'Agree' : 'Setuju' }}</button>
            <button type="button" class="clay-btn clay-btn--peach" data-consent="denied">{{ $cen ? 'Decline' : 'Tolak' }}</button>
        </div>
    </div>
@endif
@include('partials.ga4-core', ['ga4' => $ga4, 'banner' => true])
@if ($ga4 !== '')
    @php($flashed = \App\Support\Ga4::pull())
    @if ($flashed !== [])
        <script>(function(){var q=@json($flashed, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);function go(){q.forEach(function(e){window.jdTrack(e[0],e[1]);});}if(window.__gaLoaded){go();}else{document.addEventListener('jd:ga-ready',go,{once:true});}})();</script>
    @endif
    <script src="{{ \App\Support\AssetUrl::to('js/jd-track.js') }}" defer></script>
@endif
