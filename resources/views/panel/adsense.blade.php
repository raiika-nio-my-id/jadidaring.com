@extends('panel.layout')
@php $panelTitle = 'Iklan'; @endphp

@section('panel')
    <form class="adm-card adm-form" method="POST" action="{{ route('panel.ads.update') }}">
        @csrf
        @method('PUT')
        <h2 style="margin:0">Google AdSense</h2>
        <p class="adm-muted">
            ID publisher:
            @if ($pubId !== '')
                <code>{{ $pubId }}</code> <span class="adm-badge adm-badge--info">ads.txt &amp; meta verifikasi aktif</span>
            @else
                <span class="adm-badge">belum diatur</span> (diatur lewat server ops <code>set-adsense</code>)
            @endif
        </p>
        <label class="clay-check"><input type="checkbox" name="ads_enabled" value="1" @checked($adsOn) @disabled($pubId === '')> Tampilkan iklan Google AdSense</label>
        <p class="adm-muted">Verifikasi <code>ads.txt</code> dan meta tag tetap aktif; matikan toggle ini supaya iklan tidak muncul ke pembaca. Iklan tidak pernah dimuat di halaman admin, akun, login, maupun layar game.</p>
        <p class="adm-muted">Status sekarang: <strong>{{ $adsOn && $pubId !== '' ? 'Iklan tampil ke pembaca' : 'Iklan mati' }}</strong>. Perubahan terlihat di halaman publik dalam beberapa menit (cache halaman).</p>
        <p class="adm-muted">Saat menyalakan iklan, di dashboard AdSense → Iklan → Auto ads, matikan format <em>Vignette</em> (layar penuh) dan <em>Anchor/Side rail</em>, lalu pilih jumlah iklan rendah supaya iklan tidak menghalangi pembaca.</p>
        <div><button class="adm-btn adm-btn--primary" type="submit" @disabled($pubId === '')>Simpan</button></div>
    </form>
@endsection
