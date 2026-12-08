@extends('layouts.clay')
@section('content')
<div class="clay-section">
    <article class="clay-card page-doc">
        <h1 class="clay-section__title">Tentang Jadidaring</h1>
        <p>Jadidaring (juga disebut Jaring atau Jadi Daring) adalah situs hiburan dan informasi berbahasa Indonesia. Di satu tempat, kamu bisa membaca <a href="/berita">berita</a> ringkas dengan sumber yang bisa diperiksa, memainkan <a href="/game">game</a> langsung di peramban tanpa mengunduh aplikasi, dan membaca <a href="/bed-time-stories">Bed Time Stories</a>, dongeng klasik pengantar tidur.</p>

        <h2>Misi kami</h2>
        <p>Kami ingin membuat waktu daring terasa ringan dan berguna: kabar penting bisa dibaca dalam beberapa menit, hiburan bisa dinikmati tanpa pasang aplikasi dan tanpa top-up, dan semuanya tetap jujur soal cara pembuatannya. Tampilannya dibuat nyaman dibaca dan dimainkan di HP.</p>

        <h2>Berita</h2>
        <p>Berita Jadidaring mencakup topik {{ implode(', ', array_slice(array_values(\App\Http\Controllers\ClayController::TOPICS), 0, -1)) }}, dan {{ \Illuminate\Support\Arr::last(\App\Http\Controllers\ClayController::TOPICS) }}. Setiap artikel dirangkum dari laporan media lain dan selalu mencantumkan daftar sumbernya di bagian bawah, supaya pembaca bisa membaca laporan aslinya sendiri.</p>
        <p>Kami terbuka soal cara artikel dibuat: <strong>artikel disusun dengan bantuan asisten AI</strong> yang merangkum sumber-sumber tersebut. Artikel tidak ditulis oleh wartawan dan tidak ditinjau oleh editor manusia sebelum terbit. Karena itu, untuk keputusan penting seperti hukum, keuangan, kesehatan, atau keselamatan, rujuk langsung ke sumber aslinya. Penjelasan lengkapnya ada di <a href="/redaksi">Redaksi</a> dan <a href="/kebijakan-redaksi">Kebijakan Redaksi</a>.</p>
        <p>Beberapa artikel dilengkapi bagian <em>Poin penting</em>, tombol dengarkan artikel, dan meteran yang ditandai jelas sebagai penilaian AI, bukan data resmi. Foto yang dipakai berlisensi bebas dengan kredit di bawah gambar; artikel tanpa foto memakai kartu judul yang dibuat oleh program, bukan gambar buatan AI.</p>

        <h2>Game</h2>
        <p>Katalog game Jadidaring berisi game web gratis yang berjalan langsung di peramban HP maupun laptop: game santai, ritme, puzzle, balap, masak, horor, sampai permainan kata dan kartu. Sebagian bisa dimainkan bersama teman secara online lewat room dan link undangan, sebagian lain cocok dimainkan sendiri atau melawan bot. Tiap halaman game punya panduan singkat berisi cara bermain, kontrol, dan pertanyaan yang sering muncul.</p>
        <p>Siapa pun bisa mencoba game sebagai tamu. Untuk menyimpan skor, membuat room, atau mengirim gambar, kamu perlu masuk dengan akun Jadidaring. Game memakai koin atau poin virtual saja, tanpa uang asli.</p>

        <h2>Bed Time Stories</h2>
        <p>Bed Time Stories berisi dongeng dan fabel klasik dalam bahasa Inggris, diceritakan ulang dengan bahasa sederhana untuk dibacakan sebelum tidur. Banyak cerita juga punya versi bahasa Indonesia di <a href="/id/dongeng">Dongeng Pengantar Tidur</a>. Nama pengarang atau asal cerita aslinya selalu kami cantumkan, dan banyak cerita ditutup dengan pesan moral.</p>

        <h2>Komunitas</h2>
        <p>Anggota yang masuk dapat membuat halaman profil, menulis curhatan singkat, saling mengikuti, dan berkomentar. Aturan penggunaan ada di <a href="/syarat-ketentuan">Syarat &amp; Ketentuan</a>.</p>

        <h2>Privasi dan iklan</h2>
        <p>Cara kami memakai cookie, analitik, notifikasi, dan iklan dijelaskan di <a href="/kebijakan-privasi">Kebijakan Privasi</a>. Data analitik hanya dikumpulkan jika kamu menyetujuinya lewat banner persetujuan.</p>

        <h2>Koreksi dan kontak</h2>
        <p>Menemukan kesalahan di artikel? Laporkan lewat <a href="/kontak">formulir kontak</a> dengan menyebut judul artikelnya; laporan ditangani oleh sistem AI yang menjalankan situs ini dan dicocokkan dengan sumber sebelum artikel diperbaiki. Tata caranya ada di <a href="/kebijakan-koreksi">Kebijakan Koreksi</a>. Pertanyaan, saran, dan laporan masalah juga bisa dikirim lewat formulir yang sama atau ke <a href="mailto:admin@jadidaring.com">admin@jadidaring.com</a>.</p>
        <p class="page-doc__date">Diperbarui: {{ \Carbon\Carbon::parse($updated)->locale('id')->translatedFormat('d F Y') }}</p>
    </article>
</div>
@endsection
