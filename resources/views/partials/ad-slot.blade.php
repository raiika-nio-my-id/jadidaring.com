{{-- Manual AdSense slot. Renders nothing unless ADSENSE_PUB_ID is set, the /admin/iklan toggle is on, this page allows ads and the slot has an ad unit id. Needs $adSlot (a key of App\Support\AdSense::SLOTS). --}}
@php($__adUnit = \App\Support\AdSense::slotFor($adSlot, request(), ! empty($noindex)))
@if ($__adUnit !== '')
    <aside class="jd-ad{{ ! empty($adInGrid) ? ' jd-ad--grid' : '' }}" data-ad-pos="{{ $adSlot }}" aria-label="Iklan">
        <span class="jd-ad__label">Iklan</span>
        <ins class="adsbygoogle jd-ad__unit" style="display:block" data-ad-client="{{ \App\Support\AdSense::pubId() }}" data-ad-slot="{{ $__adUnit }}" data-ad-format="auto" data-full-width-responsive="true"></ins>
        <script>(window.adsbygoogle = window.adsbygoogle || []).push({});</script>
    </aside>
@endif
