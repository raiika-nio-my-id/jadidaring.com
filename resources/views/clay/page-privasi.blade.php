@extends('layouts.clay')
@section('content')
<div class="clay-section">
    <article class="clay-card page-doc">
        <h1 class="clay-section__title">Kebijakan Privasi</h1>
        <p>Kebijakan ini menjelaskan data apa yang dikumpulkan <strong>Jadidaring</strong> (jadidaring.com), untuk apa data itu dipakai, cookie apa yang dipasang, pihak ketiga mana yang terlibat (termasuk Google untuk analitik dan iklan), dan pilihan apa yang Anda miliki. Dengan memakai situs ini, Anda memahami praktik yang dijelaskan di bawah.</p>

        <h2>Ringkasan singkat</h2>
        <ul>
            <li>Anda bisa membaca berita, Bed Time Stories, dan bermain sebagian besar game <strong>tanpa membuat akun</strong>.</li>
            <li>Kami tidak menjual data pribadi Anda.</li>
            <li>Google Analytics hanya berjalan setelah Anda menekan "Setuju" pada banner persetujuan.</li>
            <li>Situs ini dapat menampilkan iklan dari Google (Google AdSense). Google dan mitranya dapat memakai cookie untuk menayangkan iklan; cara menolak iklan yang dipersonalisasi dijelaskan di bagian <a href="#iklan">Iklan</a>.</li>
        </ul>

        <h2>Data yang kami simpan</h2>
        <ul>
            <li><strong>Akun anggota (opsional):</strong> nama pengguna, nama tampilan, kata sandi (disimpan dalam bentuk hash, tidak pernah dalam bentuk asli), dan email jika Anda mengisinya. Jika Anda masuk lewat Google, GitHub, atau Telegram, kami menerima pengenal akun dan data profil dasar yang Anda izinkan.</li>
            <li><strong>Aktivitas:</strong> skor dan nama pemain di game, komentar berita, komentar dan pengikut di halaman komunitas, serta isi halaman profil yang Anda terbitkan sendiri.</li>
            <li><strong>Formulir kontak:</strong> nama, email (opsional), subjek, dan pesan. Alamat IP tidak disimpan utuh, hanya sidik hash untuk mencegah spam.</li>
            <li><strong>Kunjungan:</strong> penghitung kunjungan memakai penanda pengunjung unik berbentuk hash, bukan identitas Anda.</li>
            <li><strong>Notifikasi (Web Push, opsional):</strong> jika Anda mengaktifkan notifikasi, peramban Anda memberi kami alamat langganan teknis (endpoint dan kunci enkripsi) beserta pilihan topik Anda (Berita penting, semua atau sebagian topik berita, Bed Time Stories). Data ini tidak berisi nama atau email dan hanya dipakai untuk mengirim notifikasi yang Anda pilih.</li>
            <li><strong>Log server:</strong> seperti situs lain, server mencatat data teknis permintaan (misalnya waktu, halaman yang diminta, jenis peramban) untuk keamanan dan perbaikan masalah. Log ini disimpan sementara.</li>
        </ul>

        <h2>Untuk apa data dipakai</h2>
        <ul>
            <li>Menjalankan fitur situs: login, menyimpan skor, komentar, halaman profil, dan notifikasi.</li>
            <li>Menjaga keamanan: mencegah spam, penyalahgunaan, dan serangan.</li>
            <li>Memahami penggunaan situs secara agregat (dengan persetujuan Anda) agar konten dan tampilan bisa diperbaiki.</li>
            <li>Menayangkan iklan yang membantu membiayai situs agar tetap gratis.</li>
        </ul>

        <h2 id="cookie">Cookie dan penyimpanan peramban</h2>
        <p>Cookie adalah berkas kecil yang disimpan peramban Anda. Jadidaring dan pihak ketiga memakai jenis berikut:</p>
        <ul>
            <li><strong>Cookie penting:</strong> cookie sesi dan token keamanan (CSRF) agar login dan formulir berfungsi. Pengunjung yang belum masuk tidak diberi cookie sesi di halaman berita dan halaman publik lain.</li>
            <li><strong>Preferensi:</strong> penyimpanan lokal peramban (localStorage) untuk pilihan tema terang/gelap, pilihan persetujuan analitik, dan pengaturan seperti kecepatan pembacaan suara.</li>
            <li><strong>Analitik:</strong> cookie Google Analytics, hanya setelah Anda menekan "Setuju" pada banner persetujuan. Pilihan "Tolak" menjaga analitik tetap mati.</li>
            <li><strong>Iklan:</strong> cookie dari Google dan mitra iklannya untuk menayangkan iklan, membatasi seberapa sering iklan yang sama muncul, mengukur kinerja iklan, dan mencegah penipuan klik.</li>
        </ul>
        <p>Anda bisa menghapus atau memblokir cookie lewat pengaturan peramban. Memblokir cookie penting dapat membuat login dan formulir tidak berfungsi.</p>

        <h2 id="iklan">Iklan (Google AdSense)</h2>
        <p>Jadidaring dapat menampilkan iklan yang disediakan Google melalui Google AdSense. Terkait iklan tersebut:</p>
        <ul>
            <li>Vendor pihak ketiga, termasuk Google, menggunakan cookie untuk menayangkan iklan berdasarkan kunjungan Anda sebelumnya ke situs ini atau ke situs lain.</li>
            <li>Penggunaan cookie iklan oleh Google memungkinkan Google dan mitranya menayangkan iklan kepada Anda berdasarkan kunjungan Anda ke situs ini dan/atau situs lain di Internet.</li>
            <li>Anda dapat menolak iklan yang dipersonalisasi melalui <a href="https://www.google.com/settings/ads" target="_blank" rel="noopener">Setelan Iklan Google</a>. Anda juga dapat menolak penggunaan cookie vendor pihak ketiga untuk iklan yang dipersonalisasi melalui <a href="https://www.aboutads.info/choices/" target="_blank" rel="noopener">www.aboutads.info/choices</a>.</li>
            <li>Penjelasan lengkap tentang cara Google memakai data dari situs yang menggunakan layanannya ada di <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">Cara Google menggunakan informasi dari situs atau aplikasi yang menggunakan layanan kami</a>, dan kebijakan privasi Google ada di <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">policies.google.com/privacy</a>.</li>
        </ul>
        <p>Iklan tidak ditampilkan di halaman akun, login, dan panel admin, maupun di layar permainan game. Kami tidak mengirim nama, email, atau isi akun Anda ke jaringan iklan.</p>

        <h2>Google Analytics</h2>
        <p>Jika Anda menyetujui, kami memakai Google Analytics 4 untuk melihat statistik agregat seperti halaman yang paling sering dibuka dan jenis perangkat. Alamat IP dianonimkan dan kami tidak mengirim nama pengguna, email, atau isi tulisan Anda ke Google Analytics. Anda dapat mengubah pilihan dengan menghapus data situs di peramban (banner akan muncul lagi), atau memasang <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">pengaya penolakan Google Analytics</a>.</p>

        <h2>Notifikasi Web Push</h2>
        <p>Notifikasi sepenuhnya opsional dan hanya aktif jika Anda menekan tombol <strong>Notifikasi</strong> lalu mengizinkannya di peramban. Anda bisa mengubah topik atau menekan <strong>Berhenti langganan</strong> kapan saja dari tombol yang sama, atau mencabut izin notifikasi di pengaturan peramban/ponsel. Langganan yang sudah tidak aktif kami hapus otomatis.</p>

        <h2>Pihak ketiga lain</h2>
        <p>Halaman berita menautkan ke situs sumber di luar Jadidaring, dan halaman game atau komunitas dapat memuat pustaka dari CDN atau konten yang disematkan pengguna. Login dengan Google, GitHub, atau Telegram diproses oleh layanan tersebut. Kebijakan privasi situs dan layanan itu berlaku di sana.</p>

        <h2>Anak-anak</h2>
        <p>Bed Time Stories ditujukan untuk dibacakan atau didengarkan bersama orang tua. Kami tidak dengan sengaja mengumpulkan data pribadi anak, dan pembuatan akun ditujukan untuk pengguna yang sudah cukup umur atau dengan pendampingan orang tua/wali. Jika Anda yakin seorang anak telah memberi kami data pribadi, hubungi kami agar data itu dihapus.</p>

        <h2>Penyimpanan dan keamanan</h2>
        <p>Data disimpan di server yang kami kelola dengan koneksi terenkripsi (HTTPS). Kata sandi disimpan dalam bentuk hash. Data akun disimpan selama akun aktif; pesan kontak dan log disimpan selama diperlukan untuk menindaklanjuti dan menjaga keamanan.</p>

        <h2>Hak Anda</h2>
        <p>Anggota dapat mengubah data profil dan menghapus akunnya sendiri di halaman akun; data akun, halaman, dan pengikutnya ikut terhapus. Untuk permintaan lain (akses, koreksi, atau penghapusan data), gunakan <a href="/kontak">formulir kontak</a> atau email <a href="mailto:admin@jadidaring.com">admin@jadidaring.com</a>.</p>

        <h2>Perubahan kebijakan</h2>
        <p>Kebijakan ini dapat diperbarui, misalnya saat ada fitur atau mitra baru. Tanggal pembaruan terakhir selalu tercantum di bawah. Lihat juga <a href="/syarat-ketentuan">Syarat &amp; Ketentuan</a>.</p>

        <h2>Kontak</h2>
        <p>Pertanyaan tentang privasi dapat dikirim lewat <a href="/kontak">formulir kontak</a> atau ke <a href="mailto:admin@jadidaring.com">admin@jadidaring.com</a>.</p>
        <p class="page-doc__date">Diperbarui: {{ \Carbon\Carbon::parse($updated)->locale('id')->translatedFormat('d F Y') }}</p>
    </article>
</div>
@endsection
