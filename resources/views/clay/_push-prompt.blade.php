{{-- One-row prompt under the share row of a news article / Bed Time Story. $pushContext: 'berita' | 'bedtime'. --}}
<section class="clay-card jd-push-cta" data-push-cta aria-label="Notifikasi">
    <p class="jd-push-cta__text">
        <span class="jd-push-when-off">Suka bacaan ini? Aktifkan notifikasi berita atau dongeng malam.</span>
        <span class="jd-push-when-on"><span aria-hidden="true">🔔</span> Notifikasi aktif</span>
    </p>
    <button type="button" class="clay-pill jd-push-cta__btn" data-push-open data-push-context="{{ $pushContext ?? 'berita' }}" aria-haspopup="dialog">
        <span class="jd-push-when-off"><span aria-hidden="true">🔔</span> Atur Notifikasi</span>
        <span class="jd-push-when-on">Kelola</span>
    </button>
</section>
@include('clay._push-assets')
