{{-- Google AdSense account verification + loader. Renders nothing until ADSENSE_PUB_ID is a real ca-pub id (see App\Support\AdSense). --}}
@if (\App\Support\AdSense::allowedOn(request(), ! empty($noindex)))
    @php($adsensePubId = \App\Support\AdSense::pubId())
    <meta name="google-adsense-account" content="{{ $adsensePubId }}">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsensePubId }}" crossorigin="anonymous"></script>
@endif
