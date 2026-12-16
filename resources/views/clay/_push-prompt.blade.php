{{-- One-row prompt under the share row of a news article / Bed Time Story. $pushContext: 'berita' | 'bedtime'. $pushLang: 'id' (default) | 'en'. --}}
@php($pen = ($pushLang ?? 'id') === 'en')
<section class="clay-card jd-push-cta" data-push-cta aria-label="{{ $pen ? 'Notifications' : 'Notifikasi' }}">
    <p class="jd-push-cta__text">
        <span class="jd-push-when-off">{{ $pen ? 'Enjoyed this story? Turn on notifications for news or the nightly bedtime story.' : 'Suka bacaan ini? Aktifkan notifikasi berita atau dongeng malam.' }}</span>
        <span class="jd-push-when-on"><span aria-hidden="true">🔔</span> {{ $pen ? 'Notifications on' : 'Notifikasi aktif' }}</span>
    </p>
    <button type="button" class="clay-pill jd-push-cta__btn" data-push-open data-push-context="{{ $pushContext ?? 'berita' }}" aria-haspopup="dialog">
        <span class="jd-push-when-off"><span aria-hidden="true">🔔</span> {{ $pen ? 'Set up notifications' : 'Atur Notifikasi' }}</span>
        <span class="jd-push-when-on">{{ $pen ? 'Manage' : 'Kelola' }}</span>
    </button>
</section>
@include('clay._push-assets')
