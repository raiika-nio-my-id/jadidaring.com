{{-- Compact bell pill at the top of the Berita / Bed Time Stories listings. $pushContext: 'berita' | 'bedtime'. --}}
<button type="button" class="clay-pill jd-push-bell" data-push-open data-push-context="{{ $pushContext ?? 'berita' }}" aria-haspopup="dialog">
    <span aria-hidden="true">🔔</span>
    <span class="jd-push-when-off">Notifikasi</span>
    <span class="jd-push-when-on">Aktif</span>
</button>
@include('clay._push-assets')
