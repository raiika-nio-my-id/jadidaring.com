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
        <p class="adm-muted">Auto ads di dashboard AdSense tetap <strong>mati</strong>: iklan hanya tampil di posisi manual di bawah ini, tidak pernah di atas judul, di layar pertama artikel, melayang (sticky/anchor/vignette), di halaman main game, admin, akun, maupun login.</p>

        <h3 style="margin:8px 0 0">Posisi iklan manual</h3>
        <p class="adm-muted">Buat satu unit iklan <em>Display</em> per posisi di AdSense → Iklan → <em>Menurut unit iklan</em>, lalu tempel angka <code>data-ad-slot</code>-nya di sini. Kosongkan untuk mematikan posisi itu. Posisi hanya tampil jika toggle di atas aktif <strong>dan</strong> ID-nya terisi.</p>
        @foreach ($slots as $slot => $where)
            <div class="adm-field">
                <label for="slot-{{ $slot }}"><code>{{ $slot }}</code> — {{ $where }}</label>
                <input class="clay-input @error('slots.'.$slot) is-invalid @enderror" id="slot-{{ $slot }}" name="slots[{{ $slot }}]" type="text" inputmode="numeric" pattern="\d{8,20}" maxlength="20" autocomplete="off" placeholder="mis. 1234567890" value="{{ old('slots.'.$slot, $slotIds[$slot] ?? '') }}" @disabled($pubId === '')>
                @error('slots.'.$slot)<p class="adm-error" style="color:#c0392b;margin:2px 0 0">{{ $message }}</p>@enderror
                <p class="adm-muted" style="margin:2px 0 0">{{ ($slotIds[$slot] ?? '') !== '' ? 'Terisi' : 'Kosong (tidak tampil)' }}</p>
            </div>
        @endforeach
        <div><button class="adm-btn adm-btn--primary" type="submit" @disabled($pubId === '')>Simpan</button></div>
    </form>
@endsection
