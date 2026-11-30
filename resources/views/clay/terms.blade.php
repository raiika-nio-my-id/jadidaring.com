@extends('layouts.clay')

@section('content')
<div class="clay-section">
    <article class="clay-card page-doc">
        <h1 class="clay-section__title">Syarat &amp; Ketentuan</h1>
        <p>Selamat datang di <strong>Jadidaring</strong> (jadidaring.com). Dengan mengakses atau memakai situs ini, Anda menyetujui syarat dan ketentuan berikut. Jika tidak setuju, mohon tidak menggunakan layanan kami.</p>

        <h2>1. Layanan</h2>
        <p>Jadidaring menyediakan game yang bisa dimainkan langsung di peramban tanpa mengunduh aplikasi, ringkasan berita dari berbagai topik, Bed Time Stories (dongeng klasik pengantar tidur), dan ruang komunitas tempat anggota membuat halaman profil. Layanan diberikan secara gratis dan didukung oleh iklan. Kami dapat menambah, mengubah, atau menghentikan fitur kapan saja.</p>

        <h2>2. Akun</h2>
        <p>Sebagian besar konten bisa dinikmati tanpa akun. Jika membuat akun, Anda bertanggung jawab menjaga kerahasiaan kata sandi dan atas aktivitas yang terjadi di akun Anda. Berikan informasi yang benar dan jangan menyamar sebagai orang lain. Anda dapat menghapus akun sendiri kapan saja dari halaman akun.</p>

        <h2>3. Konten dari pengguna</h2>
        <p>Komentar, halaman profil, dan tulisan lain yang Anda unggah tetap menjadi milik Anda. Dengan menerbitkannya di Jadidaring, Anda memberi kami izin untuk menampilkan konten itu di situs. Anda bertanggung jawab atas konten tersebut dan menjamin tidak melanggar hak pihak lain.</p>

        <h2>4. Hal yang dilarang</h2>
        <ul>
            <li>Kecurangan dalam game, peretasan, penyalahgunaan API, atau upaya mengganggu server.</li>
            <li>Konten yang melanggar hukum, pornografi, ujaran kebencian, pelecehan, ancaman, atau yang membahayakan anak.</li>
            <li>Spam, penipuan, tautan berbahaya, atau iklan tanpa izin.</li>
            <li>Mengklik iklan secara sengaja berulang-ulang, mengajak orang lain mengklik iklan, atau memakai bot untuk menghasilkan kunjungan atau klik palsu.</li>
            <li>Menyalin dan menerbitkan ulang konten Jadidaring secara massal tanpa izin.</li>
        </ul>
        <p>Kami dapat menghapus konten atau menangguhkan akun yang melanggar ketentuan ini.</p>

        <h2>5. Hak kekayaan intelektual</h2>
        <p>Merek, logo, tata letak, dan tulisan asli Jadidaring dilindungi undang-undang hak cipta. Konten game dan materi kreatif dari pembuatnya tetap menjadi milik masing-masing pembuat. Bed Time Stories menceritakan ulang dongeng klasik dari karya domain publik dan selalu menyebut penulis aslinya. Foto berita memakai gambar berlisensi bebas dengan kredit yang dicantumkan.</p>

        <h2>6. Berita dan informasi</h2>
        <p>Berita di Jadidaring adalah ringkasan dari laporan media lain yang disusun dengan bantuan AI, dengan sumber yang selalu dicantumkan (lihat <a href="/kebijakan-redaksi">Kebijakan Redaksi</a>). Kami berusaha akurat, tetapi informasi bisa berubah atau mengandung kesalahan; laporkan lewat <a href="/kebijakan-koreksi">Kebijakan Koreksi</a>. Konten tentang saham, harga emas, kurs, kesehatan, atau hukum hanya bersifat informasi umum dan <strong>bukan nasihat profesional atau saran investasi</strong>.</p>

        <h2>7. Iklan dan tautan pihak ketiga</h2>
        <p>Situs ini dapat menampilkan iklan dari pihak ketiga seperti Google AdSense dan berisi tautan ke situs lain. Kami tidak mengendalikan dan tidak bertanggung jawab atas isi, produk, atau kebijakan pihak ketiga tersebut. Cara iklan memakai cookie dijelaskan di <a href="/kebijakan-privasi">Kebijakan Privasi</a>.</p>

        <h2>8. Penafian</h2>
        <p>Layanan diberikan "sebagaimana adanya" tanpa jaminan apa pun, termasuk jaminan bahwa situs selalu tersedia, bebas kesalahan, atau bebas gangguan. Skor, progres game, dan data lain dapat hilang karena perbaikan atau gangguan teknis.</p>

        <h2>9. Batasan tanggung jawab</h2>
        <p>Sejauh diizinkan hukum, Jadidaring tidak bertanggung jawab atas kerugian langsung maupun tidak langsung yang timbul dari penggunaan situs, keputusan yang diambil berdasarkan konten di situs, atau konten pihak ketiga dan pengguna lain.</p>

        <h2>10. Privasi</h2>
        <p>Penggunaan data pribadi diatur dalam <a href="/kebijakan-privasi">Kebijakan Privasi</a>.</p>

        <h2>11. Perubahan ketentuan</h2>
        <p>Ketentuan ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir tercantum di bawah; dengan terus memakai situs setelah perubahan, Anda dianggap menyetujui versi terbaru.</p>

        <h2>12. Hukum yang berlaku</h2>
        <p>Ketentuan ini tunduk pada hukum Republik Indonesia.</p>

        <h2>13. Kontak</h2>
        <p>Pertanyaan tentang ketentuan ini dapat dikirim lewat <a href="/kontak">formulir kontak</a> atau ke <a href="mailto:admin@jadidaring.com">admin@jadidaring.com</a>.</p>

        <p class="page-doc__date">Pembaruan terakhir: {{ \Carbon\Carbon::parse((string) config('singlepage.terms_updated_on'))->locale('id')->translatedFormat('d F Y') }}</p>
    </article>
</div>
@endsection
