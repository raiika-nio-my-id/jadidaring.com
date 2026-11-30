{{-- Google AdSense. Meta = site verification, live whenever ADSENSE_PUB_ID is set. Script = ads, only when the /admin/iklan toggle is on. --}}
@if (\App\Support\AdSense::allowedOn(request(), ! empty($noindex)))
    @php($adsensePubId = \App\Support\AdSense::pubId())
    <meta name="google-adsense-account" content="{{ $adsensePubId }}">
    @if (\App\Support\AdSense::adsOn())
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsensePubId }}" crossorigin="anonymous"></script>
    @endif
@endif
