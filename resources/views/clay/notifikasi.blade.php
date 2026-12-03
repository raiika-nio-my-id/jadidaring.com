@extends('layouts.clay')

@section('content')
<div class="clay-section">
    <div class="clay-card jd-push-page">
        <h1 class="clay-section__title">Atur notifikasi</h1>
        <p>Pilih kabar yang mau kamu terima di perangkat ini. Bisa diubah kapan saja.</p>
        <p class="news-meta">Notifikasi jam 21.00–07.00 (jam HP kamu) masuk tanpa suara.</p>
        <button type="button" class="clay-btn clay-btn--primary" data-push-open data-push-context="berita" aria-haspopup="dialog">
            <span aria-hidden="true">🔔</span> <span class="jd-push-when-off">Atur Notifikasi</span><span class="jd-push-when-on">Kelola</span>
        </button>
    </div>
</div>
@include('clay._push-assets')
@endsection
