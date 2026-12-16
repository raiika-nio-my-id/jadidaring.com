{{-- Compact bell pill at the top of the Berita / Bed Time Stories listings. $pushContext: 'berita' | 'bedtime'. $pushLang: 'id' (default) | 'en'.
     Both labels sit in one grid cell (only one visible), so the pill keeps the same width before and after the push state loads. --}}
@php($pen = ($pushLang ?? 'id') === 'en')
<button type="button" class="clay-pill jd-push-bell" data-push-open data-push-context="{{ $pushContext ?? 'berita' }}" aria-haspopup="dialog">
    <span aria-hidden="true">🔔</span>
    <span class="jd-push-bell__labels">
        <span class="jd-push-when-off">{{ $pen ? 'Notify me' : 'Notifikasi' }}</span>
        <span class="jd-push-when-on">{{ $pen ? 'On' : 'Aktif' }}</span>
    </span>
</button>
@include('clay._push-assets')
