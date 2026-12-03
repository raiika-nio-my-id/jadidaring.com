@extends('panel.layout')
@php $panelTitle = 'Pengaturan'; @endphp

@section('panel')
    <form class="adm-card adm-form" method="POST" action="{{ route('panel.settings.update') }}">
        @csrf
        @method('PUT')
        <h2 style="margin:0">Artikel</h2>
        <label class="clay-check"><input type="checkbox" name="poll_enabled" value="1" @checked($pollOn)> Tampilkan polling pembaca di artikel</label>
        <p class="adm-muted">Kalau dimatikan, kartu voting disembunyikan dari semua artikel. Pertanyaan, pilihan, dan data suara tetap tersimpan, dan isian di editor artikel tidak berubah. Nyalakan lagi kapan saja. Perubahan terlihat di halaman publik dalam beberapa menit (cache halaman).</p>
        <p class="adm-muted">Status sekarang: <strong>{{ $pollOn ? 'Polling tampil ke pembaca' : 'Polling disembunyikan' }}</strong>.</p>
        <div><button class="adm-btn adm-btn--primary" type="submit">Simpan</button></div>
    </form>
@endsection
