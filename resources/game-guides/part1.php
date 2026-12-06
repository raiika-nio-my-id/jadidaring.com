<?php

// Panduan bermain per game (slug => intro, how, controls, faq). Ditulis dari kode tiap game di resources/games/{slug}.
return [
    'anomaliminimarket' => [
        'intro' => 'Anomali Mini Market adalah game horor kasir 2D. Kamu jaga meja kasir minimarket selama lima malam, Senin sampai Jumat Kliwon, dan harus membedakan pelanggan manusia dari hantu yang menyamar.',
        'how' => [
            'Pelanggan maju ke kasir satu per satu. Dengarkan sapaannya, lalu cocokkan dengan KTP: nama, tanggal lahir, jenis kelamin, status, dan foto.',
            'Tiap malam manajer menaruh alat baru: kaca kulkas dan lampu sorot, senter UV dan mesin EDC, jam dinding dan termometer, sampai dupa di malam Jumat Kliwon.',
            'Ketuk bagian yang janggal untuk menandainya (bonus skor), lalu pilih stempel LAYANI untuk manusia atau TOLAK untuk hantu.',
            'Hantu yang lolos menaikkan meter Takut; kalau sampai 100, kamu kabur. Menolak manusia menurunkan Reputasi; kalau habis, kamu dipecat.',
        ],
        'controls' => [
            'HP dan laptop: ketuk atau klik dokumen, alat, dan bagian yang mencurigakan.',
            'Ketuk stempel LAYANI atau TOLAK untuk memutuskan, dan jangan biarkan antrean menunggu terlalu lama.',
        ],
        'faq' => [
            ['q' => 'Ada berapa malam?', 'a' => 'Lima malam, dari Senin sampai Jumat Kliwon. Malam terakhir ditutup dengan bos bernama Penunggu 03.33.'],
            ['q' => 'Apakah malam pertama ada latihannya?', 'a' => 'Ya. Malam Senin dimulai dengan tutorial singkat pemeriksaan KTP sebelum alat-alat lain muncul di malam berikutnya.'],
        ],
    ],
    'bajajdrift' => [
        'intro' => 'Bajaj Drift adalah game balap drift: bajaj oranye ngebut keliling Monas dan gang sempit Jakarta. Kejar waktu putaran terbaik dan pecahkan rekor di papan juara.',
        'how' => [
            'Bajaj ngegas sendiri, jadi tugasmu hanya membelok dan mengatur drift.',
            'Tahan DRIFT sambil belok di tikungan. Bajaj menyamping dan mengisi turbo; percikan berubah dari biru ke oranye lalu ungu.',
            'Lepas tombol drift untuk BOOST. Makin lama drift ditahan, makin kencang boost-nya.',
            'Jangan menabrak pagar atau masuk rumput: drift putus dan bajaj melambat. Kejar ghost biru sang juara untuk mempertajam lintasanmu.',
        ],
        'controls' => [
            'HP: tombol kiri dan kanan untuk belok, tombol DRIFT untuk drift.',
            'Keyboard: panah kiri/kanan atau A/D untuk belok, Spasi atau Shift untuk drift, P jeda, R ulang, M suara.',
        ],
        'faq' => [
            ['q' => 'Bagaimana waktu saya masuk papan juara?', 'a' => 'Waktu Putaran Monas terbaikmu dikirim ke papan juara online. Untuk menyimpannya kamu perlu masuk dengan akun Jadidaring.'],
            ['q' => 'Apa itu ghost biru?', 'a' => 'Bayangan lintasan pemain terbaik yang bisa kamu kejar untuk belajar jalur drift yang lebih cepat.'],
        ],
    ],
    'benteng' => [
        'intro' => 'Benteng Kampung adalah tower defense gotong royong untuk 1–4 pemain. Hantu kampung datang dari hutan dan berbaris menuju benteng, dan tim harus menahannya selama 15 gelombang.',
        'how' => [
            'Pilih hero dengan skill khas, misalnya Dukun (Mantra Beku), Jawara (Amukan), Juragan (Rezeki Nomplok), atau Pendekar (Tendangan Maut).',
            'Bangun menara seperti ketapel, meriam bambu, dan tungku sate di petak mana saja, lalu upgrade supaya makin kuat.',
            'Semua pemain berbagi 20 nyawa benteng, tapi koin dipegang masing-masing. Koin dari hantu yang tumbang dan bonus gelombang dibagi rata.',
            'Tekan Skill Gabungan bareng teman dan pilih kartu berkah lewat voting setiap kali gelombang selesai.',
        ],
        'controls' => [
            'Seret menara ke petak yang diinginkan, atau ketuk menara lalu ketuk petaknya.',
            'Ketuk di dekat hantu untuk memakai skill hero. Chat cepat tersedia saat main bersama.',
        ],
        'faq' => [
            ['q' => 'Bisa main sendiri?', 'a' => 'Bisa. Ada mode latihan sendiri dengan tutorial singkat, dan mode main bareng teman lewat room online.'],
            ['q' => 'Kapan permainan selesai?', 'a' => 'Tim menang setelah bertahan 15 gelombang. Kalau nyawa benteng habis karena terlalu banyak hantu yang tembus, permainan berakhir.'],
        ],
    ],
    'boxing' => [
        'intro' => 'Pocket Ring adalah game tinju sudut pandang orang pertama. Ponselmu menjadi sarung tinju: putar HP untuk memukul dan turunkan untuk menghindar. Lawan sepuluh petinju, dari pemula sampai juara.',
        'how' => [
            'Pegang HP dalam posisi landscape di depan tubuh, diam sebentar, lalu lakukan kalibrasi.',
            'Putar HP ke depan atau belakang untuk melempar pukulan kanan atau kiri, lalu kembali ke posisi netral sebelum memukul lagi.',
            'Saat lawan bersiap dan muncul tulisan DODGE, gerakkan HP ke bawah dengan cepat. Hindaran yang berhasil membuka kesempatan serangan balik.',
            'Selang-seling tangan kiri dan kanan untuk combo, dan biarkan stamina terisi di antara serangan.',
        ],
        'controls' => [
            'Mode gerak: sensor gerak HP (putar untuk memukul, turunkan untuk menghindar).',
            'Mode sentuh atau keyboard: A atau panah kiri = pukulan kiri, D atau panah kanan = pukulan kanan, S, panah bawah, atau Spasi = menghindar.',
        ],
        'faq' => [
            ['q' => 'Tidak punya sensor gerak?', 'a' => 'Pilih Touch / Keyboard untuk bermain dengan tombol di layar atau keyboard laptop.'],
            ['q' => 'Ada berapa lawan?', 'a' => 'Sepuluh lawan. Kalahkan satu per satu untuk naik dari level pemula sampai juara.'],
        ],
    ],
    'bumerangsakti' => [
        'intro' => 'Bumerang Sakti adalah game arcade lempar bumerang. Kamu menggambar jalur bumerang dari dirimu, menabrak monster di sepanjang jalan, lalu menangkapnya kembali.',
        'how' => [
            'Tarik garis yang menembus monster dan kembali kepadamu. Garis harus benar-benar menyentuh monster, bukan sekadar melingkarinya dari jauh.',
            'Monster biasa tumbang sekali tabrak, monster besar dua kali. Setiap lima gelombang muncul boss yang perlu ditabrak berkali-kali.',
            'Tabrak TNT untuk meledakkan monster di dekatnya, ambil jam untuk tambahan 10 detik, dan perisai untuk menahan satu bom. Jangan menabrak bom, karena nyawamu berkurang.',
            'Combo tinggi melipatgandakan skor. Permainan berakhir saat waktu atau nyawa habis.',
        ],
        'controls' => [
            'HP: seret jari untuk menggambar jalur bumerang.',
            'Laptop: tahan dan seret mouse untuk menggambar jalur.',
        ],
        'faq' => [
            ['q' => 'Untuk apa koin?', 'a' => 'Koin dari permainan bisa dipakai di toko untuk membeli tampilan bumerang dan jejak.'],
            ['q' => 'Apakah skor saya tercatat?', 'a' => 'Ada papan skor dunia online dan papan skor di perangkatmu. Untuk masuk papan skor online, kamu perlu masuk dengan akun Jadidaring.'],
        ],
    ],
    'clubgame' => [
        'intro' => 'Nightclub City adalah game simulasi mengelola klub malam. Mulai dari klub kecil berukuran 10 × 10 petak, dekorasi ruangannya, pilih musik DJ, dan buat tamu betah supaya pendapatan terus mengalir.',
        'how' => [
            'Pilih barang dari katalog, seperti furnitur, lampu, lantai, serta staf dan upgrade, lalu taruh di petak klubmu.',
            'Pilih genre musik di booth DJ dan jaga suasana (vibe) tetap tinggi supaya tamu senang.',
            'Isi ulang stok bar agar minuman terus tersedia. Setiap minuman menghasilkan uang ditambah tip dari tamu.',
            'Ketuk koin emas yang muncul untuk mengumpulkan pendapatan, lalu pakai uangnya untuk memperbesar dan mempercantik klub.',
        ],
        'controls' => [
            'HP dan laptop: ketuk atau klik barang, lalu ketuk petak tujuan.',
            'Keyboard: pilih barang, fokus ke klub, gunakan tombol panah untuk memilih petak, Enter untuk menaruh, Escape untuk batal.',
        ],
        'faq' => [
            ['q' => 'Apakah progres tersimpan?', 'a' => 'Ya, progres tersimpan di perangkat yang kamu pakai, jadi kamu bisa melanjutkan saat membuka game lagi di perangkat yang sama.'],
            ['q' => 'Bisa memindah atau menjual barang?', 'a' => 'Bisa. Ada mode pindah dan jual, keduanya juga bisa dipakai dengan tombol panah dan Enter.'],
        ],
    ],
    'coratcoret' => [
        'intro' => 'Corat-Coret adalah permainan gambar dan tebak kata. Satu orang menggambar kata rahasia, yang lain menebak secepat mungkin. Gambar yang asal-asalan justru sering bikin seru.',
        'how' => [
            'Penggambar memilih satu dari tiga kata. Hanya penggambar yang tahu katanya.',
            'Gambar dengan kuas, warna, penghapus, dan ember cat. Dilarang menulis huruf.',
            'Pemain lain mengetik tebakan. Tebakan yang benar disembunyikan dari pemain lain, dan petunjuk huruf terbuka perlahan, paling banyak separuh kata.',
            'Makin cepat menebak benar, makin besar poinnya. Penggambar mendapat rata-rata poin penebak, dan bonus jika semua menebak benar.',
        ],
        'controls' => [
            'HP: gambar dengan jari di kanvas dan ketik tebakan di kolom chat.',
            'Laptop: gambar dengan mouse, ketik tebakan, lalu tekan Enter.',
        ],
        'faq' => [
            ['q' => 'Bisa main tanpa internet bareng teman?', 'a' => 'Bisa. Selain main online, ada mode satu HP untuk main rame-rame bergantian dan mode latihan sendiri.'],
            ['q' => 'Apa yang terjadi kalau penggambar tidak menggambar?', 'a' => 'Kalau kanvas dibiarkan kosong terlalu lama, giliran dilewati dan penggambar mendapat 0 poin.'],
        ],
    ],
    'cukurkekinian' => [
        'intro' => 'Cukur Kekinian adalah game barbershop solo. Pelanggan datang membawa foto gaya rambut, dan kamu harus memotong rambutnya semirip mungkin dengan foto itu.',
        'how' => [
            'Lihat foto pesanan. Garis kapur putus-putus menunjukkan panjang rambut yang diminta.',
            'Pakai gunting untuk memotong rambut atas yang melewati garis kapur, dan clipper untuk memangkas samping kepala rata sependek sisirnya (#0 sampai #3).',
            'Pantau meter MIRIP, rapikan sisa rambut, lalu tekan Selesai. Makin mirip foto, makin banyak bintang dan tip yang didapat.',
            'Satu shift berisi lima pelanggan dengan gaya acak seperti two-block, cepak rapi, mullet, curtain, undercut fade, mohawk, atau botak licin. Tiap pelanggan punya kesabaran 75 detik.',
        ],
        'controls' => [
            'HP: usap melintang rambut untuk menggunting, gosok bagian samping untuk memakai clipper.',
            'Laptop: lakukan gerakan yang sama dengan menahan dan menyeret mouse.',
        ],
        'faq' => [
            ['q' => 'Bagaimana bintang dihitung?', 'a' => 'Dari persentase kemiripan dengan foto pesanan. Makin tinggi persentase MIRIP saat kamu menekan Selesai, makin banyak bintang.'],
            ['q' => 'Ada tutorial?', 'a' => 'Ada. Tutorial singkat mengajarkan cara membaca foto, memakai gunting, mengganti clipper, dan menyelesaikan potongan.'],
        ],
    ],
    'dapurpadang' => [
        'intro' => 'Dapur Padang Panik adalah game masak co-op untuk 1–4 koki di dapur rumah makan Padang. Masak rendang, gulai, dan sambal ijo bersama-sama, lalu antar ke pelanggan sebelum mereka marah.',
        'how' => [
            'Ambil bahan dari peti, taruh di talenan, lalu tekan Proses untuk memotong.',
            'Masukkan bahan ke kuali. Contohnya gulai: ikan potong dan santan dimasak di kuali sampai matang.',
            'Sambil menunggu, siapkan piring dan isi nasi dari magic com, lalu ambil masakan yang sudah matang.',
            'Antar piring ke loket untuk menyajikan. Satu dapur berarti satu skor tim, jadi bagi tugas dengan teman.',
        ],
        'controls' => [
            'HP: joystick untuk bergerak, tombol tangan untuk ambil/taruh, tombol Proses untuk memotong.',
            'Keyboard: WASD atau panah untuk bergerak, Spasi atau E untuk ambil/taruh, F atau J untuk proses, Enter untuk chat, angka 1–6 untuk teriakan cepat.',
        ],
        'faq' => [
            ['q' => 'Bisa main sendiri?', 'a' => 'Bisa. Ada tutorial dan mode latihan, selain room online untuk 1–4 koki.'],
            ['q' => 'Bagaimana cara mengajak teman?', 'a' => 'Buat room publik atau privat, lalu bagikan kode atau link undangan. Room publik juga bisa ditemukan lewat Cari room cepat.'],
        ],
    ],
    'dapurpadang3d' => [
        'intro' => 'Dapur Padang Panik 3D adalah versi tiga dimensi dari game masak co-op Dapur Padang, dengan kamera orang ketiga di belakang koki. Masak rendang, gulai, dan sambal ijo bersama 1–4 koki.',
        'how' => [
            'Ambil bahan dari peti, taruh di talenan, lalu tekan Proses untuk memotong.',
            'Masukkan bahan ke kuali dan tunggu sampai matang, misalnya ikan potong dan santan untuk gulai.',
            'Siapkan piring berisi nasi dari magic com, ambil masakan yang sudah matang, lalu antar ke loket.',
            'Pelanggan yang menunggu terlalu lama akan marah, jadi bagi tugas memotong, memasak, dan mengantar.',
        ],
        'controls' => [
            'Keyboard: W/S maju-mundur, A/D atau Q/E belok, Spasi ambil/taruh, F atau J proses, Enter chat, 1–6 teriakan cepat.',
            'Kamera selalu di belakang koki; geser layar atau mouse untuk melihat sekeliling, roda mouse untuk zoom. Di HP tersedia tombol sentuh.',
        ],
        'faq' => [
            ['q' => 'Apa bedanya dengan Dapur Padang biasa?', 'a' => 'Resep dan aturannya sama, tetapi dapurnya 3D dengan kamera orang ketiga, jadi kamu menggerakkan koki maju, mundur, dan berbelok.'],
            ['q' => 'Bisa main bareng teman?', 'a' => 'Bisa. Buat room publik atau privat untuk 1–4 koki, atau coba mode latihan dulu.'],
        ],
    ],
    'drag201' => [
        'intro' => 'Drag 201 adalah game drag motor jarak 201 meter di sirkuit resmi. Raih waktu reaksi terbaik saat start, oper gigi tepat waktu, dan modifikasi motormu di garasi.',
        'how' => [
            'Tahan GAS saat lampu kuning dan jaga jarum di zona hijau.',
            'Saat lampu HIJAU, tekan OPER untuk melepas kopling. Kecepatan reaksimu dicatat sebagai RT. Start sebelum hijau berarti diskualifikasi.',
            'Setiap jarum masuk zona hijau, tekan OPER lagi untuk naik gigi. Oper yang pas dinilai PERFECT. NOS bisa dipakai sekali per balapan.',
            'Di garasi, modif mesin, knalpot, gir, dan ban, serta cat dan striping. Pemula bisa memilih motor matic CVT tanpa oper gigi.',
        ],
        'controls' => [
            'HP: tombol GAS, OPER, dan NOS di layar.',
            'Keyboard: tahan Spasi untuk gas sebelum start, K atau Enter untuk start dan oper gigi, N untuk NOS. Duel pemain kedua: A gas, S oper, D NOS.',
        ],
        'faq' => [
            ['q' => 'Ada mode apa saja?', 'a' => 'Ada mode karir melawan 10 lawan, Time Attack dengan papan rekor, duel dua pemain, dan balapan online 2–4 pemain.'],
            ['q' => 'Kenapa saya didiskualifikasi?', 'a' => 'Karena melepas kopling sebelum lampu hijau. Tunggu lampu hijau, lalu tekan OPER secepat mungkin.'],
        ],
    ],
    'drawquarium' => [
        'intro' => 'Drawquarium adalah akuarium gambar bersama. Gambar ikan atau ubur-ubur buatanmu sendiri, lalu lepaskan ke akuarium online tempat ciptaan pengunjung lain ikut berenang.',
        'how' => [
            'Masuk ke akuarium bersama semua pengunjung yang sedang online.',
            'Pilih Buat ikan sendiri, tentukan ikan atau ubur-ubur, lalu gambar di atas cetakan yang disediakan.',
            'Kirim gambarmu, dan ciptaanmu berenang bersama ikan buatan orang lain. Akuarium menampung maksimal 24 penghuni sekaligus.',
            'Klik atau ketuk ikan mana saja untuk melihat siapa pembuatnya, kapan dibuat, dan umurnya, lalu ngobrol lewat chat sambil menonton pengunjung lain.',
        ],
        'controls' => [
            'HP: gambar dengan jari di atas cetakan.',
            'Laptop: gambar dengan mouse, dan klik ikan mana saja untuk melihat info pembuatnya.',
        ],
        'faq' => [
            ['q' => 'Apakah gambar saya disimpan?', 'a' => 'Ya, ciptaan yang dikirim tersimpan di akuarium online. Untuk mengirim gambar kamu perlu masuk dengan akun Jadidaring; tamu tetap bisa melihat.'],
            ['q' => 'Apa yang terjadi kalau akuarium penuh?', 'a' => 'Akuarium menampung 24 penghuni. Kalau penuh, penghuni tertua pindah ke laut lepas untuk memberi tempat bagi ciptaan baru.'],
        ],
    ],
    'duelular' => [
        'intro' => 'Duel Ular adalah game ular kotak santai untuk 2–8 pemain. Ular bergerak kotak demi kotak; makan buah untuk memanjang dan bertahanlah paling lama di arena.',
        'how' => [
            'Ular maju satu kotak secara berkala. Arahkan supaya tidak menabrak tembok, batu, badan sendiri, atau badan ular lain.',
            'Sebelum menabrak, ular berhenti sebentar sambil berkedip. Belok ke arah aman dalam waktu itu dan kamu selamat; kalau tidak, kamu tersingkir.',
            'Adu kepala, yaitu dua kepala masuk kotak yang sama, membuat keduanya tersingkir.',
            'Wajik kecil menambah 1 ruas dan berlian besar 3 ruas. Power-up kura-kura memperlambat ularmu sendiri, dan magnet memakan makanan dalam jarak dua kotak.',
        ],
        'controls' => [
            'HP: tombol arah di kiri bawah atau geser layar; tahan tombol sprint di kanan bawah untuk lebih cepat.',
            'Keyboard: WASD atau panah untuk arah, tahan Spasi atau Shift untuk sprint.',
        ],
        'faq' => [
            ['q' => 'Apakah sprint tidak terbatas?', 'a' => 'Tidak. Tenaga sprint terbatas dan baru terisi lagi setelah tombol dilepas. Menekan berkali-kali tidak membuat ular lebih cepat.'],
            ['q' => 'Bisa latihan sendiri?', 'a' => 'Bisa, kamu bisa latihan melawan bot sebelum main online bersama teman.'],
        ],
    ],
    'explodingkitten' => [
        'intro' => 'Exploding Kitten adalah permainan kartu untuk 2–5 pemain. Tujuannya sederhana: jangan sampai mengambil kartu Kucing Meledak tanpa punya kartu Jinakkan.',
        'how' => [
            'Di giliranmu, mainkan kartu aksi sebanyak yang kamu mau, atau tidak sama sekali.',
            'Kartu aksi antara lain Serang, Lewat, Intip Masa Depan, Kocok, Bantuan, dan Nggak! untuk membatalkan aksi pemain lain.',
            'Giliranmu selesai saat kamu mengambil satu kartu dari tumpukan.',
            'Ambil Kucing Meledak tanpa Jinakkan dan kamu keluar. Pemain terakhir yang bertahan menang.',
        ],
        'controls' => [
            'HP dan laptop: ketuk atau klik kartu di tanganmu untuk memainkannya, lalu ketuk tumpukan untuk mengambil kartu.',
            'Panduan Cara Main tiga langkah bisa dibuka lagi kapan saja dari tombol di layar.',
        ],
        'faq' => [
            ['q' => 'Perlu akun untuk mencoba?', 'a' => 'Mode latihan langsung jalan tanpa akun. Untuk main online bersama orang lain, masuk dengan akun Jadidaring.'],
            ['q' => 'Bagaimana cara main bareng teman?', 'a' => 'Undang teman ke meja privat, atau pakai Cari meja online untuk bergabung ke meja yang sedang menunggu pemain.'],
        ],
    ],
    'gambletogether' => [
        'intro' => 'Duit Bersama adalah game co-op untuk 1–4 pemain dengan koin virtual tanpa nilai uang. Semua pemain berbagi satu kas dan bersama-sama mengejar target harian di warung malam bergaya kartun.',
        'how' => [
            'Semua pemain bermain dari satu kas bersama. Hasil setiap pemain mengubah kas tim, dan daftar pemain menunjukkan siapa yang sedang beruntung.',
            'Setiap Hari berlangsung 3 menit. Capai target kas, lalu vote pulang, atau terus bermain. Kalau waktu habis sebelum target tercapai, tim mulai lagi dari Hari 1.',
            'Meja terbuka bertahap: Hari 1 Koprok dan Dadu Bali, Hari 2 ditambah Sabung Ayam kartun dan Kiu-Kiu, Hari 3 ke atas bisa muncul Karapan Sapi dan Balap Merpati.',
            'Tiap Hari tim mendapat stok power-up terbatas yang bisa dipakai langsung dari meja.',
        ],
        'controls' => [
            'Ketuk meja di warung; karaktermu berjalan sendiri ke sana dan meja terbuka.',
            'Ketuk avatar teman untuk melihat meja yang sedang ia mainkan.',
        ],
        'faq' => [
            ['q' => 'Apakah memakai uang asli?', 'a' => 'Tidak. Duit Bersama hanya memakai koin virtual tanpa nilai uang. Tidak ada top-up, penarikan, atau hadiah uang asli.'],
            ['q' => 'Apa yang terjadi kalau target tercapai?', 'a' => 'Tim bisa pulang ke Hari berikutnya. Kelebihan kas di atas target ditukar menjadi stok power-up untuk hari berikutnya.'],
        ],
    ],
];
