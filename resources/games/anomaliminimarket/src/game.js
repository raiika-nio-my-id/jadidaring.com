/* Anomali Mini Market v2 — pure 2D desk simulation & rules. window.AM */
(function (root) {
'use strict';

var NAMES_M = [
  'Budi Santoso', 'Agus Wijaya', 'Rudi Hartono', 'Dedi Kurniawan',
  'Andi Pratama', 'Fajar Nugroho', 'Hendra Saputra', 'Yusuf Maulana',
  'Rizki Firmansyah', 'Bagus Setiawan', 'Eko Prasetyo', 'Tono Rahayu'
];
var NAMES_F = [
  'Siti Aminah', 'Dewi Lestari', 'Rina Marlina', 'Ayu Puspita',
  'Fitri Handayani', 'Nurul Aulia', 'Maya Sari', 'Lina Wulandari',
  'Putri Anggraini', 'Anisa Rahma', 'Kartika Dewi', 'Yuli Astuti'
];
var GHOST_NAMES = [
  'Pocong Kawin', 'Kuntilanak Pasar', 'Genderuwo Kasir', 'Tuyul Member',
  'Sundel Bolong', 'Wewe Gombel', 'Leak Minimarket', 'Penunggu Kulkas'
];

var PRODUCTS = [
  { id: 'indomie', icon: '🍜', name: 'Indomie', price: 3500 },
  { id: 'tehbotol', icon: '🧋', name: 'Teh Botol', price: 5000 },
  { id: 'chitato', icon: '🥔', name: 'Chitato', price: 10000 },
  { id: 'beras', icon: '🍚', name: 'Beras 1kg', price: 15000 },
  { id: 'sabun', icon: '🧼', name: 'Sabun', price: 8000 },
  { id: 'rokok', icon: '🚬', name: 'Rokok', price: 25000 },
  { id: 'susu', icon: '🥛', name: 'Susu UHT', price: 12000 },
  { id: 'air', icon: '💧', name: 'Air mineral', price: 3000 }
];
var WEIRD = [
  { id: 'tanah', icon: '🪦', name: 'Tanah kuburan', price: 0, weird: true },
  { id: 'kepala', icon: '🐔', name: 'Kepala ayam hidup', price: 0, weird: true },
  { id: 'dupa', icon: '🕯️', name: 'Dupa hitam', price: 0, weird: true },
  { id: 'kuku', icon: '💅', name: 'Kuku panjang', price: 0, weird: true }
];

var VALID_STATUS = ['BELUM KAWIN', 'KAWIN', 'CERAI HIDUP'];
var BILLS = [20000, 50000, 100000];
var WEIRD_TAGS = [666, 13, 4444, 1];

var TANYA_QA = [
  { q: 'Mau ke mana malam-malam?', h: 'Pulang kerja, Mas.', g: 'Pulang... ke kuburan.' },
  { q: 'Tahun berapa sekarang?', h: '2026 lah.', g: '1965... eh, sekarang ya?' },
  { q: 'Rumahnya di mana?', h: 'Gang sebelah.', g: 'Di bawah beringin belakang toko.' }
];

var TOOLS_BY_NIGHT = {
  1: ['ktp'],
  2: ['ktp', 'kulkas'],
  3: ['ktp', 'kulkas', 'uv'],
  4: ['ktp', 'kulkas', 'uv', 'jam'],
  5: ['ktp', 'kulkas', 'uv', 'jam', 'dupa']
};

var ANOMALIES = [
  /* Night 1: KTP */
  { id: 'nama_ktp', night: 1, label: 'Nama KTP aneh', tip: 'Nama di KTP beda dengan nama yang dia sebut atau nama hantu.', look: 'Bandingkan ucapan "Saya Pak/Bu ..." dengan kolom Nama di KTP.' },
  { id: 'tgl_lahir', night: 1, label: 'Tgl lahir mustahil', tip: 'Tanggal lahir tidak masuk akal (mis. 31 Februari atau tahun 1899 / 3025).', look: 'Kolom Tgl lahir di KTP.' },
  { id: 'gender_ktp', night: 1, label: 'JK KTP salah', tip: 'Sapaan Pak/Bu tidak cocok dengan jenis kelamin di KTP.', look: 'Sapaan ucapan vs kolom JK di KTP.' },
  { id: 'status_ktp', night: 1, label: 'Status KTP aneh', tip: 'Status bukan BELUM KAWIN / KAWIN / CERAI HIDUP (mis. MENINGGAL, HANTU).', look: 'Kolom Status di KTP.' },
  { id: 'foto_wajah', night: 1, label: 'Foto ≠ wajah', tip: 'Foto KTP berbeda rambut, warna kulit, atau baju dari orangnya.', look: 'Pas-foto KTP vs wajah pelanggan di konter.' },

  /* Night 2: Kulkas + Sorot */
  { id: 'pantulan_hilang', night: 2, label: 'Tanpa pantulan', tip: 'Kaca kulkas di kanan tidak memantulkan sosoknya.', look: 'Kaca kulkas sebelah kanan di layar.' },
  { id: 'kaki_melayang', night: 2, label: 'Kaki melayang', tip: 'Kaki pelanggan mengambang tidak menyentuh lantai.', look: 'Area kaki di bawah sorotan lampu.' },
  { id: 'bayangan_hilang', night: 2, label: 'Tanpa bayangan', tip: 'Tidak ada bayangan di lantai meski lampu sorot menyala.', look: 'Lantai tepat di bawah kaki pelanggan.' },
  { id: 'mata_merah', night: 2, label: 'Mata merah', tip: 'Kedua matanya menyala merah.', look: 'Wajah pelanggan di layar.' },

  /* Night 3: UV + EDC + Struk */
  { id: 'uang_palsu', night: 3, label: 'Uang palsu', tip: 'Disinari senter UV, tidak ada benang pengaman dan gambar luntur.', look: 'Nyalakan 🔦 Senter UV pada uang kertas.' },
  { id: 'uang_basah', night: 3, label: 'Uang basah (000000)', tip: 'Uang meneteskan air; di bawah UV nomor serinya 000000.', look: 'Tetesan air di uang + nomor seri UV.' },
  { id: 'qris_ghost', night: 3, label: 'QRIS hantu', tip: 'Lampu LED EDC berkedip merah dan nominal diterima beda dari total.', look: 'Mesin EDC: lampu LED merah & angka Diterima.' },
  { id: 'harga_aneh', night: 3, label: 'Harga coret aneh', tip: 'Label harga di struk dicoret jadi angka janggal (Rp666, Rp13...).', look: 'Daftar belanja di Struk (coretan harga).' },
  { id: 'keranjang_aneh', night: 3, label: 'Barang terlarang', tip: 'Ada barang yang tidak dijual di toko (tanah kuburan, dupa, kuku).', look: 'Daftar item pada Struk.' },
  { id: 'sku_salah_harga', night: 3, label: 'Total diucap salah', tip: 'Total belanja yang dia sebut tidak sama dengan total di struk.', look: 'Baris "Dia sebut" di bawah Total struk.' },

  /* Night 4: Jam + Termometer + Tanya */
  { id: 'jam_mundur', night: 4, label: 'Jam mundur', tip: 'Jarum detik jam dinding berputar mundur dengan semu merah.', look: 'Jam dinding di latar belakang.' },
  { id: 'suhu_dingin', night: 4, label: 'Suhu beku (4-9°C)', tip: 'Termometer turun drastis ke 4-9°C disertai embun biru dingin.', look: 'Termometer dinding di sebelah kulkas.' },
  { id: 'jawab_aneh', night: 4, label: 'Jawaban janggal', tip: 'Saat ditanya lewat 💬 Tanya, jawabannya mengerikan / tidak wajar.', look: 'Tekan 💬 Tanya lalu baca balon ucapannya.' },

  /* Night 5: Dupa + Folklore */
  { id: 'pocong_wrap', night: 5, folk: 1, lk: 'pocong', label: 'Pocong', tip: 'Badan terbalut kain kafan pucat dengan ikatan di kepala.', look: 'Sosok terbungkus kain putih di konter.' },
  { id: 'kunti_hair', night: 5, folk: 1, lk: 'kunti', label: 'Kuntilanak', tip: 'Rambut panjang menjuntai menutupi wajah dan sering terkikik.', look: 'Wajah tertutup tirai rambut.' },
  { id: 'genderuwo_bulk', night: 5, folk: 1, lk: 'besar', label: 'Genderuwo', tip: 'Tubuh raksasa gelap memenuhi konter dengan sapaan menggeram.', look: 'Postur raksasa pelanggan.' },
  { id: 'tuyul_coin', night: 5, folk: 1, lk: 'tuyul', label: 'Tuyul', tip: 'Sosok seukuran anak kecil berkepala plontos dengan koin lengket.', look: 'Ukuran tubuh kerdil dan kepala plontos.' },
  { id: 'ktp_foto_glitch', night: 5, folk: 1, label: 'Foto KTP glitch', tip: 'Pas-foto KTP berkedip dan bergaris rusak seperti sinyal terganggu.', look: 'Pas-foto di kartu KTP.' },
  { id: 'pocong_malam', night: 5, folk: 1, lk: 'pocong', label: 'Pocong (Bau Melati)', tip: 'Sosok berkafan disertai bau melati busuk dan tanah kubur saat dupa nyala.', look: 'Sosok berkafan + nyalakan 🪔 Dupa.' },
  { id: 'kunti_malam', night: 5, folk: 1, lk: 'kunti', label: 'Kuntilanak (Bau Kamboja)', tip: 'Rambut menutupi wajah disertai bau bunga kamboja menyengat saat dupa nyala.', look: 'Tirai rambut + nyalakan 🪔 Dupa.' },
  { id: 'genderuwo_malam', night: 5, folk: 1, lk: 'besar', label: 'Genderuwo (Bau Kemenyan)', tip: 'Tubuh raksasa disertai bau kemenyan pekat saat dupa nyala.', look: 'Postur raksasa + nyalakan 🪔 Dupa.' },
  { id: 'tuyul_malam', night: 5, folk: 1, lk: 'tuyul', label: 'Tuyul (Bau Koin Basi)', tip: 'Sosok seukuran anak disertai bau koin basi & lumpur saat dupa nyala.', look: 'Postur kecil + nyalakan 🪔 Dupa.' }
];

var CASHY = ['uang_palsu', 'uang_basah'];

var NIGHTS = [
  {
    n: 1, key: 'senin', day: 'Senin', title: 'Meja KTP', tool: 'ktp',
    newTools: 'Cek KTP & Foto', customers: 8, ghostRate: 0.4, patience: 45,
    script: [
      { ghost: false, sig: 'bu_sri', gender: 'P', pay: 'cash', basket: ['beras', 'indomie'] },
      { ghost: false, gender: 'L', pay: 'cash', basket: ['tehbotol', 'chitato'] },
      { ghost: true, anomalies: ['status_ktp'], forceStatus: 'MENINGGAL', gender: 'L' }
    ],
    memo: {
      title: 'Catatan · Malam Senin',
      body: [
        'Selamat datang, kasir baru. Cukup cek KTP: nama = yang dia sebut, tgl lahir masuk akal, JK cocok sapaan Pak/Bu, status wajar, foto = orangnya.',
        'Kasir lama, Mas Yudi, ... sudah tidak masuk sejak Jumat Kliwon kemarin.'
      ],
      tool: { icon: '🪪', name: 'Pemeriksa KTP', how: 'Bandingkan ucapan pelanggan, wajahnya, dan data di kartu KTP. Ketuk bagian janggal untuk menandai.' }
    },
    news: 'KORAN PAGI: Warga sekitar masih membicarakan Mas Yudi, kasir shift malam yang belum juga ditemukan sejak pekan lalu.'
  },
  {
    n: 2, key: 'selasa', day: 'Selasa', title: 'Kulkas & Sorot', tool: 'kulkas',
    newTools: 'Kaca Kulkas & Lampu Sorot', customers: 9, ghostRate: 0.45, patience: 40,
    script: [
      { ghost: false, sig: 'mas_joko', gender: 'L', pay: 'cash', basket: ['air', 'rokok'] },
      { ghost: true, anomalies: ['pantulan_hilang'], gender: 'P' }
    ],
    memo: {
      title: 'Catatan · Malam Selasa',
      body: [
        'Aku taruh kulkas kaca di sini, dan lampu sorot baru.',
        'Lihat pantulannya, kakinya, bayangannya, matanya. KTP bisa dipalsukan, kaca dan lampu tidak.'
      ],
      tool: { icon: '🧊', name: 'Kulkas Kaca & Lampu Sorot', how: 'Cek pantulan di kaca kulkas (kanan), kaki dan bayangan di bawah sorotan lampu, serta warna mata.' }
    },
    news: 'KORAN PAGI: Teknisi kulkas mengaku menggigil saat memasang pintu kaca minimarket 24 jam semalam.'
  },
  {
    n: 3, key: 'rabu', day: 'Rabu', title: 'UV & Pembayaran', tool: 'uv',
    newTools: 'Senter UV & Mesin EDC', customers: 10, ghostRate: 0.5, patience: 38,
    script: [
      { ghost: false, sig: 'bu_sri', gender: 'P', pay: 'cash', basket: ['susu', 'sabun'] },
      { ghost: true, anomalies: ['uang_palsu'], pay: 'cash', gender: 'L' }
    ],
    memo: {
      title: 'Catatan · Malam Rabu',
      body: [
        'Mulai malam ini cek juga uang tunai dan mesin EDC QRIS. Banyak yang bayar pakai uang palsu atau nominal aneh.',
        'Pakai senter UV untuk cek benang pengaman dan nomor seri uang. Cocokkan juga struk dengan total yang dia sebut.'
      ],
      tool: { icon: '🔦', name: 'Senter UV & Mesin EDC', how: 'Nyalakan 🔦 Senter UV untuk memeriksa uang. Cek LED EDC, tag harga coret, barang aneh, dan total ucapan.' }
    },
    news: 'KORAN PAGI: Pedagang warung pagi heboh menemukan uang kertas yang berubah menjadi daun pisang kering.'
  },
  {
    n: 4, key: 'kamis', day: 'Kamis', title: 'Jam, Suhu & Tanya', tool: 'jam',
    newTools: 'Jam, Termometer & Tanya', customers: 10, ghostRate: 0.5, patience: 36,
    script: [
      { ghost: true, anomalies: ['jam_mundur'], gender: 'L' },
      { ghost: false, sig: 'mas_joko', gender: 'L', pay: 'qris', basket: ['indomie', 'tehbotol'] },
      { ghost: true, anomalies: ['jawab_aneh'], gender: 'P' }
    ],
    memo: {
      title: 'Catatan · Malam Kamis',
      body: [
        'Jam dinding dan termometer sudah terpasang. Kalau jarum jam mundur atau suhu turun di bawah 10°C, langsung tolak.',
        'Kalau ragu, tekan Tanya sekali per pelanggan — dengarkan jawabannya baik-baik.'
      ],
      tool: { icon: '🕰️', name: 'Jam, Termometer & Tanya', how: 'Amati putaran jarum jam & suhu ruangan. Tekan 💬 Tanya (sekali/pelanggan, -3 dtk sabar) untuk menguji mereka.' }
    },
    news: 'KORAN PAGI: Warga mengeluh suhu di depan minimarket sempat sedingin lemari es pada pukul dua dini hari.'
  },
  {
    n: 5, key: 'jumat', day: 'Jumat Kliwon', title: 'Penunggu 03.33', tool: 'dupa',
    newTools: 'Dupa Kemenyan', customers: 8, ghostRate: 0.6, patience: 34, hasBoss: true,
    script: [
      { ghost: true, anomalies: ['pocong_malam'], gender: 'L' },
      { ghost: false, sig: 'bu_sri', gender: 'P', pay: 'cash', basket: ['beras', 'susu'] },
      { ghost: true, anomalies: ['kunti_hair'], gender: 'P' }
    ],
    memo: {
      title: 'Catatan Sobek · Jumat Kliwon',
      torn: true,
      body: [
        '...JANGAN LAYANI YANG MENYAMAR JADI AKU. Tutup toko jam 03.33...',
        'Nyalakan dupa di meja kalau merasa ada bau melati, kamboja, kemenyan, atau koin basi.'
      ],
      tool: { icon: '🪔', name: 'Dupa Kemenyan', how: 'Ketuk 🪔 Dupa untuk mencium aroma ghaib pelanggan. Bertahan sampai pukul 03.33!' }
    },
    news: 'KORAN PAGI: Minimarket ujung jalan akhirnya kembali buka saat matahari terbit setelah malam Jumat Kliwon yang mencekam.'
  }
];

var ENDINGS = [
  { id: 'sejati', icon: '🌅', name: 'Subuh Sejati', flavor: 'Mentari pagi menyinari kulkas kaca — di rak dalam ditemukan tanda pengenal Mas Yudi. Pak Darto yang asli datang: "Kamu kasir pertama yang bertahan sampai subuh."' },
  { id: 'subuh', icon: '🌤️', name: 'Subuh Datang', flavor: 'Fajar akhirnya tiba. Ada beberapa yang lolos di malam mencekam, tapi minimarket selamat melewati 03.33.' },
  { id: 'disegel', icon: '🚧', name: 'Toko Disegel', flavor: 'Terlalu banyak yang aneh terlanjur dilayani. Pagi ini garis kuning melingkari pintu minimarket.' },
  { id: 'dipanggil', icon: '🕯️', name: 'Kasir Baru', flavor: 'Besok malam, kamu yang berdiri di balik kaca kulkas.' }
];

var SIGNATURES = {
  pak_darto: {
    name: 'Pak Darto', sapaan: 'Pak', gender: 'L', age: 49, dob: '14-08-1977', status: 'KAWIN',
    skin: '#c68a5a', hair: '#1a1210', shirt: '#6a4828',
    face: {
      band: 'tua', head: 'oval', hair: 'lurus', cut: 'cepak', top: 'kemeja', bottom: 'jeans', foot: 'boots',
      glasses: 'none', mask: 'off', acc: 'peci', eye: 'bulat', brow: 2.5, nose: 'lebar', mouth: 'senyum',
      stache: true, hijabCol: '#5a3a5a', tall: 1.0, wide: 1.04, blush: false
    }
  },
  bu_sri: {
    name: 'Sri Rahayu', sapaan: 'Bu', gender: 'P', age: 42, dob: '07-04-1984', status: 'KAWIN',
    skin: '#d49a6a', hair: '#1a1210', shirt: '#2e8b57',
    face: {
      band: 'dewasa', head: 'round', hair: 'hijab', cut: 'hijab', top: 'kemeja', bottom: 'rok', foot: 'sandal',
      glasses: 'none', mask: 'off', acc: 'none', eye: 'bulat', brow: 1.8, nose: 'kecil', mouth: 'senyum',
      stache: false, hijabCol: '#7a3a5a', skirt: 0, tall: 0.96, wide: 1.02, blush: true
    }
  },
  mas_joko: {
    name: 'Joko Susilo', sapaan: 'Pak', gender: 'L', age: 29, dob: '21-11-1997', status: 'BELUM KAWIN',
    skin: '#c68a5a', hair: '#1a1210', shirt: '#2d8a4e',
    face: {
      band: 'muda', head: 'square', hair: 'lurus', cut: 'cepak', top: 'ojol', bottom: 'jeans', foot: 'sneaker',
      glasses: 'none', mask: 'off', acc: 'ojol_helmet', eye: 'lebar', brow: 2.2, nose: 'mancung', mouth: 'senyum',
      stache: false, hijabCol: '#2f4f7a', tall: 1.02, wide: 1.0, blush: false
    }
  }
};

var WARD = {
  head: ['round', 'oval', 'square', 'long'],
  foot: ['sneaker', 'sandal', 'boots'],
  bottom: ['rok', 'jeans', 'pendek', 'olahraga'],
  top: ['olahraga', 'kemeja', 'polisi', 'ojol'],
  hair: ['panjang', 'lurus', 'keriting', 'botak', 'hijab'],
  glasses: ['none', 'hitam', 'kotak', 'bulat'],
  mask: ['off', 'on'],
  acc: ['none', 'none', 'none', 'peci', 'cap', 'ojol_helmet']
};
var HIJAB = ['#7a3a5a', '#2f4f7a', '#5a6a3a', '#c9a27a', '#3a2a40', '#a04a3a'];

var EVID_MAP = {
  'ktp.name': ['nama_ktp'],
  'ktp.dob': ['tgl_lahir'],
  'ktp.jk': ['gender_ktp'],
  'ktp.status': ['status_ktp'],
  'ktp.photo': ['foto_wajah', 'ktp_foto_glitch'],
  'scene.reflect': ['pantulan_hilang'],
  'scene.feet': ['kaki_melayang'],
  'scene.shadow': ['bayangan_hilang'],
  'scene.eyes': ['mata_merah'],
  'scene.clock': ['jam_mundur'],
  'scene.temp': ['suhu_dingin'],
  'scene.look': ['pocong_wrap', 'pocong_malam', 'kunti_hair', 'kunti_malam', 'genderuwo_bulk', 'genderuwo_malam', 'tuyul_coin', 'tuyul_malam'],
  'pay.cash': ['uang_palsu', 'uang_basah'],
  'pay.qris': ['qris_ghost'],
  'basket': ['keranjang_aneh', 'harga_aneh'],
  'claim': ['sku_salah_harga'],
  'answer': ['jawab_aneh'],
  'aroma': ['pocong_malam', 'kunti_malam', 'genderuwo_malam', 'tuyul_malam']
};

function clamp(v, a, b) { return v < a ? a : v > b ? b : v; }
function mul(seed) {
  var a = (seed >>> 0) || 1;
  return function () {
    a = (a + 0x6D2B79F5) >>> 0;
    var t = a;
    t = Math.imul(t ^ (t >>> 15), t | 1);
    t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}
function pick(r, arr) { return arr[(r() * arr.length) | 0]; }
function money(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
function strHash(str) {
  var h = 2166136261;
  for (var i = 0; i < str.length; i++) {
    h ^= str.charCodeAt(i);
    h = Math.imul(h, 16777619);
  }
  return h >>> 0;
}
function AN(id) {
  for (var i = 0; i < ANOMALIES.length; i++) if (ANOMALIES[i].id === id) return ANOMALIES[i];
  return {};
}
function prod(id) {
  for (var i = 0; i < PRODUCTS.length; i++) if (PRODUCTS[i].id === id) return PRODUCTS[i];
  return PRODUCTS[0];
}
function nightCfg(n) {
  var idx = clamp((n | 0) - 1, 0, NIGHTS.length - 1);
  return NIGHTS[idx];
}
function cloneObj(o) {
  var out = {};
  for (var k in o) if (Object.prototype.hasOwnProperty.call(o, k)) out[k] = o[k];
  return out;
}

function wpick(f, list) { return list[(f() * list.length) | 0]; }
function faceTraits(r, gender) {
  return {
    skin: pick(r, ['#c68a5a', '#a86c43', '#d49a6a', '#8c5634', '#e0b090']),
    hair: pick(r, ['#1a1210', '#3a2418', '#5a3a20', '#0d0d0d', '#6a4a30']),
    shirt: pick(r, ['#2f6fb8', '#c0392b', '#2e8b57', '#e67e22', '#6d3fa0', '#1f2a44', '#e8e4dc', '#e8b84a']),
    gender: gender,
    hat: false
  };
}

function faceOf(key, gender, age) {
  var f = mul(strHash(key)), P = gender === 'P';
  var band = age < 30 ? 'muda' : age < 45 ? 'dewasa' : 'tua';
  var head = wpick(f, WARD.head);
  var q = f();
  var hair = P ? (q < 0.32 ? 'hijab' : q < 0.58 ? 'panjang' : q < 0.82 ? 'lurus' : 'keriting')
    : (q < (band === 'tua' ? 0.32 : 0.14) ? 'botak' : q < 0.56 ? 'lurus' : q < 0.84 ? 'keriting' : 'panjang');
  var cut = hair === 'lurus' ? (P ? 'bob' : wpick(f, ['cepak', 'belah', 'jabrik']))
    : hair === 'panjang' ? (P ? wpick(f, ['panjang', 'kuncir']) : 'gondrong')
    : hair === 'keriting' ? 'ikal' : hair;
  var top = wpick(f, P ? ['olahraga', 'kemeja', 'kemeja', 'polisi', 'ojol'] : ['olahraga', 'kemeja', 'kemeja', 'polisi', 'ojol']);
  var bottom = top === 'olahraga' && f() < 0.6 ? 'olahraga' : P ? wpick(f, WARD.bottom) : wpick(f, ['jeans', 'pendek', 'olahraga']);
  var foot = top === 'polisi' && f() < 0.6 ? 'boots' : wpick(f, WARD.foot);
  var g = f(), glasses = g < (band === 'tua' ? 0.45 : 0.65) ? 'none' : wpick(f, ['hitam', 'kotak', 'bulat']);
  var acc = 'none';
  if (top === 'ojol' && hair !== 'hijab' && f() < 0.65) acc = 'ojol_helmet';
  else if (!P && hair !== 'hijab' && band !== 'muda' && f() < 0.25) acc = 'peci';
  else if (hair !== 'hijab' && f() < 0.18) acc = 'cap';
  return {
    band: band, head: head, hair: hair, cut: cut, top: top, bottom: bottom, foot: foot,
    glasses: glasses, mask: f() < 0.18 ? 'on' : 'off', acc: acc,
    eye: ['bulat', 'sipit', 'lebar'][(f() * 3) | 0],
    brow: f() < 0.5 ? 1.7 : 2.5,
    nose: ['kecil', 'mancung', 'lebar'][(f() * 3) | 0],
    mouth: ['senyum', 'datar', 'tebal'][(f() * 3) | 0],
    stache: !P && band !== 'muda' && f() < 0.45,
    skirt: (f() * 4) | 0,
    hijabCol: HIJAB[(f() * HIJAB.length) | 0],
    tall: 0.94 + f() * 0.13,
    wide: 0.92 + f() * 0.18,
    blush: P && f() < 0.45
  };
}

function isValidDobStr(dob) {
  var m = /^(\d\d)-(\d\d)-(\d{4})$/.exec(dob);
  if (!m) return false;
  var d = +m[1], mo = +m[2], y = +m[3];
  if (y < 1900 || y > 2026 || mo < 1 || mo > 12 || d < 1) return false;
  var leap = (y % 4 === 0 && (y % 100 !== 0 || y % 400 === 0));
  var dim = [31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][mo - 1];
  return d <= dim;
}

function pickGhostAnomalies(r, night) {
  var nAno = (night >= 3 && r() < 0.35) ? 2 : 1;
  var unlocked = ANOMALIES.filter(function (a) { return a.night <= night; });
  var curNew = unlocked.filter(function (a) { return a.night === night; });
  var out = [];

  function canAdd(id) {
    if (out.indexOf(id) >= 0) return false;
    var a = AN(id);
    if (a.lk && out.some(function (x) { return !!AN(x).lk; })) return false;
    var hasQris = out.indexOf('qris_ghost') >= 0 || id === 'qris_ghost';
    var hasCashy = CASHY.indexOf(id) >= 0 || out.some(function (x) { return CASHY.indexOf(x) >= 0; });
    if (hasQris && hasCashy) return false;
    return true;
  }

  if (curNew.length && r() < 0.55) {
    out.push(pick(r, curNew).id);
  }
  var pool = unlocked.map(function (a) { return a.id; });
  for (var i = pool.length - 1; i > 0; i--) {
    var j = (r() * (i + 1)) | 0;
    var tmp = pool[i]; pool[i] = pool[j]; pool[j] = tmp;
  }
  for (var k = 0; k < pool.length && out.length < nAno; k++) {
    if (canAdd(pool[k])) out.push(pool[k]);
  }
  return out;
}

function makeCustomer(r, cfg, idx, force) {
  var night = cfg ? (cfg.n || 1) : 1;
  var sig = force && force.sig ? SIGNATURES[force.sig] : null;
  var isGhost = force ? !!force.ghost : r() < (cfg ? cfg.ghostRate : 0.4);
  var gender = sig ? sig.gender : (force && force.gender ? force.gender : (r() < 0.5 ? 'L' : 'P'));
  var humanName = sig ? sig.name : pick(r, gender === 'L' ? NAMES_M : NAMES_F);
  var traits = sig
    ? { skin: sig.skin, hair: sig.hair, shirt: sig.shirt, gender: sig.gender, hat: false, age: sig.age, face: cloneObj(sig.face), sig: force.sig }
    : faceTraits(r, gender);
  var age = sig ? sig.age : (18 + ((r() * 40) | 0));
  var year = 2026 - age;
  var mon = 1 + ((r() * 12) | 0), day = 1 + ((r() * 28) | 0);
  var dob = sig ? sig.dob : (String(day).padStart(2, '0') + '-' + String(mon).padStart(2, '0') + '-' + year);

  /* Occasional legitimate oddity for humans (red herrings) */
  var status = sig ? sig.status : pick(r, VALID_STATUS);
  if (!isGhost && !sig && r() < 0.14) {
    if (r() < 0.5) dob = '29-02-2000';
    else status = 'CERAI HIDUP';
  }

  if (!sig) {
    traits.age = age;
    traits.face = faceOf(humanName + '|' + dob + '|' + idx + '|' + gender, gender, age);
  }
  var photoTraits = {
    skin: traits.skin,
    hair: traits.hair,
    shirt: traits.shirt,
    gender: traits.gender,
    hat: false,
    age: age,
    face: cloneObj(traits.face)
  };

  var anomalies = [];
  var name = humanName;
  var ktpGender = gender;
  var spoken = humanName.split(' ')[0];
  var lk = '';
  var floatFeet = false, noShadow = false, redEyes = false, noReflect = false;
  var fakeMoney = false, wet = false, cold = false, clockBack = false, weirdPrice = false, oddAnswer = false;
  var basket = [];

  if (force && force.basket) {
    basket = force.basket.map(prod);
  } else {
    var nItems = 1 + ((r() * 3) | 0);
    for (var bi = 0; bi < nItems; bi++) basket.push(pick(r, PRODUCTS));
  }

  if (isGhost) {
    anomalies = (force && force.anomalies) ? force.anomalies.slice() : pickGhostAnomalies(r, night);
    for (var ai = 0; ai < anomalies.length; ai++) {
      var id = anomalies[ai];
      if (id === 'nama_ktp') name = pick(r, GHOST_NAMES);
      if (id === 'tgl_lahir') dob = r() < 0.5 ? '31-02-1899' : '01-01-3025';
      if (id === 'gender_ktp') ktpGender = gender === 'L' ? 'P' : 'L';
      if (id === 'status_ktp') status = (force && force.forceStatus) ? force.forceStatus : pick(r, ['MENINGGAL', 'HANTU', 'POCONG', '—']);
      if (id === 'ktp_foto_glitch') photoTraits.glitch = true;
      if (id === 'foto_wajah') {
        photoTraits.hair = '#18c8d0';
        photoTraits.shirt = '#140c14';
        photoTraits.skin = '#7a2838';
        photoTraits.wrong = true;
      }
      if (id === 'uang_palsu') fakeMoney = true;
      if (id === 'uang_basah') wet = true;
      if (id === 'kaki_melayang') floatFeet = true;
      if (id === 'bayangan_hilang') noShadow = true;
      if (id === 'mata_merah') redEyes = true;
      if (id === 'pantulan_hilang') noReflect = true;
      if (id === 'keranjang_aneh') basket = [pick(r, WEIRD), basket[0] || pick(r, PRODUCTS)];
      if (id === 'jam_mundur') clockBack = true;
      if (id === 'suhu_dingin') cold = true;
      if (id === 'harga_aneh') weirdPrice = true;
      if (id === 'jawab_aneh') oddAnswer = true;
      var def = AN(id);
      if (def.lk && !lk) lk = def.lk;
    }
  }

  var tags = basket.map(function (p) {
    return { id: p.id, icon: p.icon, name: p.name, price: p.price, weird: !!p.weird, tag: null };
  });
  if (weirdPrice) {
    var tgt = null;
    for (var ti = 0; ti < tags.length; ti++) { if (!tags[ti].weird) { tgt = tags[ti]; break; } }
    if (tgt) tgt.tag = pick(r, WEIRD_TAGS);
  }
  var total = basket.reduce(function (s, p) { return s + (p.price || 0); }, 0);
  var pay = night < 3 ? 'cash' : (force && force.pay ? force.pay : (r() < 0.55 ? 'cash' : 'qris'));
  var qg = anomalies.indexOf('qris_ghost') >= 0;
  if (fakeMoney || wet) pay = 'cash';
  if (qg) pay = 'qris';

  var bill = 0;
  if (pay === 'cash') {
    var okBills = BILLS.filter(function (b) { return b >= total; });
    bill = force && force.bill ? force.bill : (okBills[r() < 0.7 ? 0 : Math.min(1, okBills.length - 1)] || 100000);
  }
  var qrisReceived = total;
  if (pay === 'qris' && weirdPrice) {
    var wt = null;
    for (var wi = 0; wi < tags.length; wi++) { if (tags[wi].tag != null) { wt = tags[wi]; break; } }
    if (wt) qrisReceived = total - wt.price + wt.tag;
  }
  if (qg) {
    qrisReceived += 6000;
    if (qrisReceived === total) qrisReceived += 6500;
  }

  var claim = anomalies.indexOf('sku_salah_harga') >= 0
    ? total + (total > 5000 && (strHash(humanName) & 1) ? -2500 : 5000)
    : total;

  var ch = strHash(humanName + '|' + idx + '|' + night);
  var temp = cold ? (4 + (ch % 6)) : (26 + (ch % 4));
  var qa = TANYA_QA[ch % TANYA_QA.length];
  var serial = wet ? '000000' : ('JD' + String(100000 + (ch % 899999)));

  var aroma = null;
  if (anomalies.indexOf('pocong_malam') >= 0) aroma = '~ bau melati busuk & tanah kubur ~';
  else if (anomalies.indexOf('kunti_malam') >= 0) aroma = '~ bau bunga kamboja menyengat ~';
  else if (anomalies.indexOf('genderuwo_malam') >= 0) aroma = '~ bau kemenyan pekat ~';
  else if (anomalies.indexOf('tuyul_malam') >= 0) aroma = '~ bau koin basi & lumpur ~';
  else if (night >= 5) aroma = '~ udara biasa ~';

  var maxPat = cfg ? cfg.patience : 40;
  return {
    id: idx,
    isGhost: isGhost,
    anomalies: anomalies,
    name: name,
    spoken: spoken,
    sapaan: gender === 'L' ? 'Pak' : 'Bu',
    dob: dob,
    status: status,
    ktpGender: ktpGender,
    gender: gender,
    traits: traits,
    photoTraits: photoTraits,
    floatFeet: floatFeet,
    noShadow: noShadow,
    redEyes: redEyes,
    noReflect: noReflect,
    fakeMoney: fakeMoney,
    wet: wet,
    qg: qg,
    cold: cold,
    clockBack: clockBack,
    weirdPrice: weirdPrice,
    oddAnswer: oddAnswer,
    lk: lk,
    temp: temp,
    qa: qa,
    serial: serial,
    aroma: aroma,
    basket: basket,
    tags: tags,
    total: total,
    pay: pay,
    bill: bill,
    qrisReceived: qrisReceived,
    claim: claim,
    glitch: anomalies.indexOf('ktp_foto_glitch') >= 0,
    folk: anomalies.some(function (x) { return !!AN(x).folk; }),
    pat: maxPat,
    patMax: maxPat,
    served: false
  };
}

function makeBoss(G) {
  var earlierFaces = G.customers
    .filter(function (c) { return !c.isGhost; })
    .map(function (c) { return { name: c.sapaan + ' ' + c.spoken, traits: c.traits }; });
  if (!earlierFaces.length) {
    earlierFaces.push({ name: 'Bu Sri', traits: { skin: SIGNATURES.bu_sri.skin, hair: SIGNATURES.bu_sri.hair, shirt: SIGNATURES.bu_sri.shirt, gender: 'P', face: SIGNATURES.bu_sri.face } });
  }
  var r = G.r;
  var p2Seq = ['lampu', 'edc', 'laci', 'wajah', pick(r, ['lampu', 'edc', 'laci', 'wajah'])];
  return {
    p: 1,
    t: 0,
    p1Hits: 0,
    p1Need: 4,
    mutateT: 0.4,
    fields: {
      nama: { good: 'Pak Darto', bad: 'PENUNGGU', isBad: false, hitFx: 0 },
      dob: { good: '14-08-1977', bad: '31-02-1899', isBad: false, hitFx: 0 },
      jk: { good: 'LAKI-LAKI', bad: '??', isBad: false, hitFx: 0 },
      status: { good: 'KAWIN', bad: 'MENINGGAL', isBad: false, hitFx: 0 },
      foto: { good: 'Pak Darto', bad: 'GLITCH', isBad: false, hitFx: 0 }
    },
    p2Seq: p2Seq,
    p2Idx: 0,
    p2State: 'wait', // wait | active
    p2Kind: '',
    p2Timer: 0.5,
    p2Window: 3.2,
    p2Mimic: earlierFaces[0].name,
    p3Hits: 0,
    p3Need: 3,
    sealAngle: 0,
    sealSpeed: 0.52,
    sealTarget: 0.25,
    sealWidth: 0.24,
    recoil: 0,
    morphIdx: 0,
    morphT: 0,
    earlierFaces: earlierFaces,
    bangT: 0
  };
}

function create(seed, opts) {
  opts = opts || {};
  var n = clamp((opts.night | 0) || 1, 1, 5);
  var cfg = nightCfg(n);
  var r = mul(seed || 1);
  var customers = [];
  for (var i = 0; i < cfg.customers; i++) {
    var force = cfg.script && cfg.script[i] ? cfg.script[i] : null;
    customers.push(makeCustomer(r, cfg, i, force));
  }
  var clockStart = 22 * 3600;
  var clockEnd = n === 5 ? (27 * 3600 + 33 * 60) : (29 * 3600);
  var G = {
    seed: seed || 1,
    night: n,
    cfg: cfg,
    r: r,
    t: 0,
    clock: opts.boss ? (27 * 3600 + 33 * 60) : clockStart,
    clockStart: clockStart,
    clockEnd: clockEnd,
    clockSkew: 0,
    customers: customers,
    idx: 0,
    total: cfg.customers,
    phase: opts.boss ? 'boss' : 'desk', // desk | boss | over
    custPhase: opts.boss ? 'none' : 'entering', // entering | at_desk | leaving | none
    enterT: opts.boss ? 0 : 0.9,
    enterDur: 0.9,
    lastLeft: null,
    uvOn: false,
    tanyaUsed: false,
    dupaUsed: false,
    marks: [],
    markedList: [],
    fear: 0,
    rep: 100,
    score: 0,
    money: 0,
    served: 0,
    caught: 0,
    missed: 0,
    falseReject: 0,
    correctPass: 0,
    left: 0,
    vanished: 0,
    over: false,
    won: false,
    loseWhy: '',
    ending: '',
    flash: 0,
    flashKind: '',
    shake: 0,
    stampFx: null,
    ev: [],
    boss: null,
    reveal: null,
    misses: []
  };
  if (opts.boss) {
    G.idx = G.total;
    G.served = G.total;
    G.boss = makeBoss(G);
    G.ev.push({ t: 'phase', phase: 1 });
  } else {
    G.ev.push({ t: 'enter' });
  }
  return G;
}

function current(G) {
  if (!G || G.phase !== 'desk' || G.custPhase !== 'at_desk' || G.over) return null;
  return G.customers[G.idx] || null;
}

function evidence(c, gOrReveal) {
  if (!c) return null;
  var reveal = gOrReveal === true;
  var night = reveal ? 5 : (gOrReveal && gOrReveal.night ? gOrReveal.night : 5);
  var hasKulkas = reveal || night >= 2;
  var hasUv = reveal || night >= 3;
  var hasJam = reveal || night >= 4;
  var hasDupa = reveal || night >= 5;
  var uvOn = reveal || !!(gOrReveal && gOrReveal.uvOn);
  var tanyaUsed = reveal || !!(gOrReveal && gOrReveal.tanyaUsed);
  var dupaUsed = reveal || !!(gOrReveal && gOrReveal.dupaUsed);

  var saysPrefix = c.lk === 'besar' ? 'Hrrrm... malam, saya '
    : c.lk === 'kunti' ? 'Hihi... malam, saya '
    : 'Malam, saya ';
  var says = saysPrefix + c.sapaan + ' ' + c.spoken + '.';

  var basket = c.tags.map(function (t) {
    return {
      id: t.id,
      icon: t.icon,
      name: t.name,
      price: t.price,
      weird: !!t.weird,
      tag: t.tag,
      oddTag: t.tag != null,
      label: t.weird ? 'tidak dijual di toko' : (t.tag != null ? '~' + money(t.price) + '~ -> ' + money(t.tag) : money(t.price))
    };
  });

  var pay = null;
  if (hasUv) {
    pay = {
      kind: c.pay,
      bill: c.bill,
      change: c.pay === 'cash' ? (c.bill - c.total) : 0,
      uvThread: c.pay === 'cash' ? (uvOn ? !c.fakeMoney : null) : null,
      serial: c.pay === 'cash' ? (uvOn ? c.serial : null) : null,
      wet: !!c.wet,
      edc: c.pay === 'qris' ? { need: c.total, got: c.qrisReceived, led: c.qg ? 'red' : 'ok' } : null
    };
  }

  var answer = null;
  if (hasJam && tanyaUsed) {
    answer = {
      q: c.qa.q,
      a: c.oddAnswer ? c.qa.g : c.qa.h
    };
  }

  var aroma = null;
  if (hasDupa && dupaUsed) {
    aroma = c.aroma || '~ udara biasa ~';
  }

  return {
    night: night,
    tools: {
      ktp: true,
      kulkas: hasKulkas,
      uv: hasUv,
      jam: hasJam,
      dupa: hasDupa
    },
    uvOn: uvOn,
    tanyaUsed: tanyaUsed,
    dupaUsed: dupaUsed,
    scene: {
      reflect: hasKulkas ? (c.noReflect ? 'none' : 'ok') : null,
      feet: hasKulkas ? (c.floatFeet ? 'float' : 'floor') : null,
      shadow: hasKulkas ? (c.noShadow ? 'none' : 'ok') : null,
      eyes: hasKulkas ? (c.redEyes ? 'red' : 'normal') : null,
      clockDir: hasJam ? (c.clockBack ? 'back' : 'fwd') : null,
      temp: hasJam ? c.temp : null,
      look: c.lk || ''
    },
    ktp: {
      name: c.name,
      dob: c.dob,
      jk: c.ktpGender === 'L' ? 'LAKI-LAKI' : 'PEREMPUAN',
      status: c.status
    },
    photo: {
      skin: c.photoTraits.skin,
      hair: c.photoTraits.hair,
      shirt: c.photoTraits.shirt,
      gender: c.photoTraits.gender,
      face: c.photoTraits.face,
      glitch: !!c.photoTraits.glitch,
      wrong: !!c.photoTraits.wrong
    },
    face: {
      skin: c.traits.skin,
      hair: c.traits.hair,
      shirt: c.traits.shirt,
      gender: c.traits.gender,
      face: c.traits.face
    },
    says: says,
    sapaan: c.sapaan,
    saysName: c.spoken,
    basket: basket,
    total: c.total,
    claim: hasUv ? c.claim : null,
    pay: pay,
    answer: answer,
    aroma: aroma
  };
}

function observe(ev) {
  if (!ev) return [];
  var out = [];
  if (ev.ktp.name.split(' ')[0] !== ev.saysName) out.push('nama_ktp');
  if (!isValidDobStr(ev.ktp.dob)) out.push('tgl_lahir');
  if ((ev.sapaan === 'Pak') !== (ev.ktp.jk === 'LAKI-LAKI')) out.push('gender_ktp');
  if (VALID_STATUS.indexOf(ev.ktp.status) < 0) out.push('status_ktp');
  if (ev.photo.skin !== ev.face.skin || ev.photo.hair !== ev.face.hair || ev.photo.shirt !== ev.face.shirt) out.push('foto_wajah');

  if (ev.scene.reflect === 'none') out.push('pantulan_hilang');
  if (ev.scene.feet === 'float') out.push('kaki_melayang');
  if (ev.scene.shadow === 'none') out.push('bayangan_hilang');
  if (ev.scene.eyes === 'red') out.push('mata_merah');

  if (ev.pay) {
    if (ev.pay.kind === 'cash' && ev.pay.uvThread === false) out.push('uang_palsu');
    if (ev.pay.kind === 'cash' && (ev.pay.wet || ev.pay.serial === '000000')) out.push('uang_basah');
    if (ev.pay.kind === 'qris' && ev.pay.edc && ev.pay.edc.led === 'red') out.push('qris_ghost');
  }
  if (ev.basket.some(function (b) { return b.oddTag; })) out.push('harga_aneh');
  if (ev.basket.some(function (b) { return b.weird; })) out.push('keranjang_aneh');
  if (ev.claim != null && ev.claim !== ev.total) out.push('sku_salah_harga');

  if (ev.scene.clockDir === 'back') out.push('jam_mundur');
  if (ev.scene.temp != null && ev.scene.temp <= 12) out.push('suhu_dingin');
  if (ev.answer && /kuburan|1965|beringin/i.test(ev.answer.a)) out.push('jawab_aneh');

  if (ev.photo.glitch) out.push('ktp_foto_glitch');
  if (ev.scene.look === 'pocong') {
    if (ev.aroma && /melati busuk/i.test(ev.aroma)) out.push('pocong_malam');
    else out.push('pocong_wrap');
  }
  if (ev.scene.look === 'kunti') {
    if (ev.aroma && /kamboja/i.test(ev.aroma)) out.push('kunti_malam');
    else out.push('kunti_hair');
  }
  if (ev.scene.look === 'besar') {
    if (ev.aroma && /kemenyan/i.test(ev.aroma)) out.push('genderuwo_malam');
    else out.push('genderuwo_bulk');
  }
  if (ev.scene.look === 'tuyul') {
    if (ev.aroma && /koin basi/i.test(ev.aroma)) out.push('tuyul_malam');
    else out.push('tuyul_coin');
  }
  return out;
}

function rebuildMarkedList(G) {
  var set = {};
  for (var i = 0; i < G.marks.length; i++) {
    var k = G.marks[i];
    var mapped = EVID_MAP[k];
    if (mapped) {
      for (var j = 0; j < mapped.length; j++) set[mapped[j]] = true;
    } else if (AN(k).id) {
      set[k] = true;
    }
  }
  G.markedList = Object.keys(set);
}

function toggleMark(G, key) {
  if (!G || G.over || G.phase !== 'desk' || G.custPhase !== 'at_desk') return false;
  var i = G.marks.indexOf(key);
  var on = i < 0;
  if (on) G.marks.push(key);
  else G.marks.splice(i, 1);
  rebuildMarkedList(G);
  G.ev.push({ t: 'mark', key: key, on: on });
  return on;
}

function useTool(G, tool) {
  if (!G || G.over) return false;
  if (G.phase === 'boss') {
    if (tool === 'uv') return bossInput(G, 'uv');
    return false;
  }
  var c = current(G);
  if (!c) return false;
  if (tool === 'uv') {
    if (G.night < 3) return false;
    G.uvOn = !G.uvOn;
    G.ev.push({ t: 'tool', tool: 'uv', on: G.uvOn });
    return true;
  }
  if (tool === 'tanya') {
    if (G.night < 4 || G.tanyaUsed) return false;
    G.tanyaUsed = true;
    c.pat = Math.max(0.5, c.pat - 3);
    G.ev.push({ t: 'tool', tool: 'tanya', on: true });
    return true;
  }
  if (tool === 'dupa') {
    if (G.night < 5 || G.dupaUsed) return false;
    G.dupaUsed = true;
    G.ev.push({ t: 'tool', tool: 'dupa', on: true });
    return true;
  }
  return false;
}

function resetCustomerDesk(G) {
  G.uvOn = false;
  G.tanyaUsed = false;
  G.dupaUsed = false;
  G.marks = [];
  G.markedList = [];
}

function advanceAfterCustomer(G) {
  G.served++;
  G.idx++;
  resetCustomerDesk(G);
  if (G.fear >= 100) { endLose(G, 'takut'); return; }
  if (G.rep <= 0) { endLose(G, 'reputasi'); return; }
  if (G.idx >= G.total) {
    if (G.cfg.hasBoss) {
      G.custPhase = 'leaving';
      G.enterT = 0.65;
    } else {
      G.custPhase = 'leaving';
      G.enterT = 0.65;
    }
    return;
  }
  G.custPhase = 'leaving';
  G.enterT = 0.65;
}

function stamp(G, kind) {
  if (!G || G.over) return { good: false, kind: 'none', msg: '' };
  if (G.phase === 'boss') return bossStamp(G, kind);
  var c = current(G);
  if (!c) return { good: false, kind: 'none', msg: '' };
  c.served = true;
  var res;
  if (kind === 'layani') {
    if (!c.isGhost) {
      var speedBonus = Math.round(30 * clamp(c.pat / (c.patMax || 40), 0, 1));
      G.correctPass++;
      G.score += 50 + speedBonus;
      G.money += c.total;
      G.flash = 0.35; G.flashKind = 'pay';
      G.stampFx = { kind: 'layani', t: 0.65 };
      G.lastLeft = { c: c, how: 'human', t: 0, dur: 0.65 };
      G.ev.push({ t: 'pass', good: true, score: 50 + speedBonus, omzet: c.total });
      res = { good: true, kind: 'pass', msg: 'Dilayani! +' + (50 + speedBonus) + ' · ' + money(c.total) };
    } else {
      G.missed++;
      G.fear = clamp(G.fear + 25, 0, 100);
      G.score = Math.max(0, G.score - 40);
      G.shake = 0.65;
      G.flash = 0.45; G.flashKind = 'scare';
      G.stampFx = { kind: 'layani', t: 0.65 };
      G.lastLeft = { c: c, how: 'passed', t: 0, dur: 0.65 };
      G.ev.push({ t: 'ghostpass', good: false });
      res = { good: false, kind: 'ghostpass', msg: 'Hantu lolos dilayani! Takut +25' };
    }
  } else {
    if (c.isGhost) {
      var goodMarks = 0;
      for (var i = 0; i < c.anomalies.length; i++) {
        if (G.markedList.indexOf(c.anomalies[i]) >= 0) goodMarks++;
      }
      var bonus = goodMarks * 15;
      G.caught++;
      G.score += 100 + bonus;
      G.fear = clamp(G.fear - 6, 0, 100);
      G.flash = 0.38; G.flashKind = 'catch';
      G.stampFx = { kind: 'tolak', t: 0.65 };
      G.lastLeft = { c: c, how: 'caught', t: 0, dur: 0.65 };
      G.ev.push({ t: 'catch', good: true, marks: goodMarks });
      var tell = goodMarks ? '' : (revealOf(c)[0] || {}).label;
      res = { good: true, kind: 'catch', msg: 'Hantu ditolak! +100' + (bonus ? ' (+' + bonus + ' bukti)' : '') + (tell ? ' · Tandanya: ' + tell : '') };
    } else {
      G.falseReject++;
      G.score = Math.max(0, G.score - 60);
      G.rep = clamp(G.rep - 25, 0, 100);
      G.flash = 0.35; G.flashKind = 'bad';
      G.stampFx = { kind: 'tolak', t: 0.65 };
      G.lastLeft = { c: c, how: 'human', t: 0, dur: 0.65 };
      G.ev.push({ t: 'false', good: false });
      res = { good: false, kind: 'false', msg: 'Salah tolak manusia! Reputasi -25' };
    }
  }
  // Ticks are optional bonus evidence: a correct catch never opens the "Kamu kelewatan" card.
  if (res.kind === 'ghostpass' || res.kind === 'false') setReveal(G, c, res.kind);
  advanceAfterCustomer(G);
  return res;
}

/* ---------- Boss fight (N5 03:33) ---------- */
function mutateBossFields(G) {
  var b = G.boss;
  if (!b || b.p !== 1) return;
  var keys = ['nama', 'dob', 'jk', 'status', 'foto'];
  var r = G.r;
  var anyBad = false;
  for (var i = 0; i < keys.length; i++) {
    var f = b.fields[keys[i]];
    if (!f.isBad) {
      if (r() < 0.6) f.isBad = true;
    } else {
      if (r() < 0.35) f.isBad = false;
    }
    if (f.isBad) anyBad = true;
  }
  if (!anyBad) {
    b.fields[pick(r, keys)].isBad = true;
  }
}

function bossTapField(G, field) {
  if (!G || G.over || G.phase !== 'boss' || !G.boss || G.boss.p !== 1) return { good: false, msg: '' };
  var map = { name: 'nama', tgl: 'dob', photo: 'foto' };
  var k = map[field] || field;
  var f = G.boss.fields[k];
  if (!f) return { good: false, msg: '' };
  if (f.isBad) {
    f.isBad = false;
    f.hitFx = 0.5;
    G.boss.p1Hits++;
    G.boss.recoil = 0.4;
    G.score += 50;
    G.flash = 0.25; G.flashKind = 'catch';
    G.ev.push({ t: 'bosshit', phase: 1, field: k });
    if (G.boss.p1Hits >= G.boss.p1Need) {
      G.boss.p = 2;
      G.boss.p2Idx = 0;
      G.boss.p2State = 'wait';
      G.boss.p2Timer = 0.5;
      G.ev.push({ t: 'phase', phase: 2 });
    }
    return { good: true, msg: 'KTP tercoret! (' + G.boss.p1Hits + '/4)' };
  }
  G.fear = clamp(G.fear + 8, 0, 100);
  G.shake = 0.3;
  G.ev.push({ t: 'bossmiss', phase: 1, field: k });
  if (G.fear >= 100) endLose(G, 'takut');
  return { good: false, msg: 'Salah ketuk kolom bersih! Takut +8' };
}

function advanceBossP2(G) {
  var b = G.boss;
  b.p2Idx++;
  if (b.p2Idx >= b.p2Seq.length) {
    b.p = 3;
    b.p3Hits = 0;
    b.sealAngle = 0;
    b.sealSpeed = 0.55;
    b.sealTarget = 0.28 + G.r() * 0.45;
    b.sealWidth = 0.22;
    G.ev.push({ t: 'phase', phase: 3 });
    return;
  }
  b.p2State = 'wait';
  b.p2Kind = '';
  b.p2Timer = 0.55;
}

function bossInput(G, action) {
  if (!G || G.over || G.phase !== 'boss' || !G.boss) return { good: false, msg: '' };
  var b = G.boss;
  if (b.p === 2) {
    if (b.p2State !== 'active') return { good: false, msg: '' };
    var want = b.p2Kind === 'lampu' ? 'uv'
      : b.p2Kind === 'edc' ? 'edc_cancel'
      : b.p2Kind === 'laci' ? 'laci'
      : 'tolak';
    if (action === want) {
      G.score += 60;
      b.recoil = 0.45;
      G.flash = 0.25; G.flashKind = 'catch';
      G.ev.push({ t: 'bosshit', phase: 2, kind: b.p2Kind });
      advanceBossP2(G);
      return { good: true, msg: 'Sabotase digagalkan! +60' };
    }
    G.fear = clamp(G.fear + 15, 0, 100);
    G.shake = 0.45;
    G.flash = 0.3; G.flashKind = 'scare';
    G.ev.push({ t: 'bossmiss', phase: 2, kind: b.p2Kind });
    if (G.fear >= 100) endLose(G, 'takut');
    else advanceBossP2(G);
    return { good: false, msg: 'Salah respon sabotase! Takut +15' };
  }
  if (b.p === 3 && (action === 'seal' || action === 'tolak' || action === 'stamp')) {
    return bossStamp(G, 'tolak');
  }
  return { good: false, msg: '' };
}

function bossStamp(G, kind) {
  if (!G || G.over || G.phase !== 'boss' || !G.boss) return { good: false, kind: 'none', msg: '' };
  var b = G.boss;
  if (b.p === 2) {
    var r2 = bossInput(G, kind === 'layani' ? 'layani' : 'tolak');
    return { good: r2.good, kind: r2.good ? 'bosshit' : 'bossmiss', msg: r2.msg };
  }
  if (b.p === 3) {
    var diff = Math.abs(b.sealAngle - b.sealTarget);
    if (diff > 0.5) diff = 1 - diff;
    if (diff <= b.sealWidth / 2) {
      b.p3Hits++;
      b.recoil = 0.5;
      G.score += 80;
      G.flash = 0.32; G.flashKind = 'catch';
      G.stampFx = { kind: 'tolak', t: 0.65 };
      G.ev.push({ t: 'bosshit', phase: 3 });
      if (b.p3Hits >= b.p3Need) {
        G.clock = 30 * 3600;
        endWin(G);
        return { good: true, kind: 'win', msg: 'Segel TUTUP TOKO berhasil! Subuh tiba!' };
      }
      b.sealTarget = (b.sealTarget + 0.31 + G.r() * 0.38) % 1;
      b.sealSpeed += 0.16;
      b.sealWidth = Math.max(0.15, b.sealWidth - 0.025);
      return { good: true, kind: 'bosshit', msg: 'Segel terkunci! (' + b.p3Hits + '/3)' };
    }
    G.fear = clamp(G.fear + 12, 0, 100);
    G.shake = 0.5;
    G.flash = 0.3; G.flashKind = 'scare';
    b.bangT = 0.4;
    G.ev.push({ t: 'bossmiss', phase: 3 });
    if (G.fear >= 100) endLose(G, 'takut');
    return { good: false, kind: 'bossmiss', msg: 'Meleset! Pintu digedor! Takut +12' };
  }
  return { good: false, kind: 'none', msg: '' };
}

function stepBoss(G, dt) {
  var b = G.boss;
  if (!b || G.over) return;
  b.t += dt;
  if (b.recoil > 0) b.recoil = Math.max(0, b.recoil - dt);
  if (b.bangT > 0) b.bangT = Math.max(0, b.bangT - dt);
  b.morphT += dt;
  if (b.morphT >= 0.85) {
    b.morphT -= 0.85;
    b.morphIdx = (b.morphIdx + 1) % b.earlierFaces.length;
  }
  var keys = ['nama', 'dob', 'jk', 'status', 'foto'];
  for (var i = 0; i < keys.length; i++) {
    if (b.fields[keys[i]].hitFx > 0) b.fields[keys[i]].hitFx = Math.max(0, b.fields[keys[i]].hitFx - dt);
  }

  if (b.p === 1) {
    G.fear = clamp(G.fear + dt * 1.0, 0, 100);
    b.mutateT -= dt;
    if (b.mutateT <= 0) {
      b.mutateT = 1.1;
      mutateBossFields(G);
    }
    if (G.fear >= 100) endLose(G, 'takut');
    return;
  }

  if (b.p === 2) {
    b.p2Timer -= dt;
    if (b.p2State === 'wait') {
      if (b.p2Timer <= 0) {
        b.p2State = 'active';
        b.p2Kind = b.p2Seq[b.p2Idx];
        b.p2Timer = b.p2Window;
        if (b.p2Kind === 'wajah') {
          b.p2Mimic = b.earlierFaces[(b.p2Idx + b.morphIdx) % b.earlierFaces.length].name;
        }
        G.ev.push({ t: 'sabotage', kind: b.p2Kind });
      }
    } else if (b.p2Timer <= 0) {
      G.fear = clamp(G.fear + 15, 0, 100);
      G.shake = 0.45;
      G.flash = 0.3; G.flashKind = 'scare';
      G.ev.push({ t: 'bossmiss', phase: 2, kind: b.p2Kind });
      if (G.fear >= 100) endLose(G, 'takut');
      else advanceBossP2(G);
    }
    return;
  }

  if (b.p === 3) {
    b.sealAngle = (b.sealAngle + b.sealSpeed * dt) % 1;
  }
}

function step(G, dt) {
  if (!G || G.over) return;
  G.t += dt;
  if (G.flash > 0) G.flash = Math.max(0, G.flash - dt);
  if (G.shake > 0) G.shake = Math.max(0, G.shake - dt);
  if (G.stampFx) {
    G.stampFx.t -= dt;
    if (G.stampFx.t <= 0) G.stampFx = null;
  }
  if (G.lastLeft) {
    G.lastLeft.t += dt;
    if (G.lastLeft.t >= G.lastLeft.dur) G.lastLeft = null;
  }

  if (G.phase === 'boss') {
    G.clockSkew = 1;
    stepBoss(G, dt);
    return;
  }

  var cur = current(G);
  var back = !!(cur && cur.clockBack);
  G.clockSkew = back ? 1 : 0;
  var prog = G.total ? Math.min(1, G.served / G.total) : 1;
  var goal = G.clockStart + (G.clockEnd - G.clockStart) * prog;
  if (back) {
    G.clock -= dt * 150;
  } else if (goal > G.clock) {
    G.clock += Math.min(goal - G.clock, dt * 360);
  }

  if (G.custPhase === 'entering') {
    G.enterT -= dt;
    if (G.enterT <= 0) {
      G.enterT = 0;
      G.custPhase = 'at_desk';
    }
    return;
  }

  if (G.custPhase === 'leaving') {
    G.enterT -= dt;
    if (G.enterT <= 0) {
      G.enterT = 0;
      if (G.idx >= G.total) {
        if (G.cfg.hasBoss) {
          G.phase = 'boss';
          G.custPhase = 'none';
          G.clock = 27 * 3600 + 33 * 60;
          G.boss = makeBoss(G);
          G.ev.push({ t: 'phase', phase: 1 });
        } else {
          endWin(G);
        }
      } else {
        G.custPhase = 'entering';
        G.enterT = G.enterDur;
        G.ev.push({ t: 'enter' });
      }
    }
    return;
  }

  if (G.custPhase === 'at_desk' && cur) {
    cur.pat -= dt;
    if (cur.pat <= 0) {
      cur.pat = 0;
      cur.served = true;
      if (cur.isGhost) {
        G.vanished++;
        G.missed++;
        G.fear = clamp(G.fear + 15, 0, 100);
        G.shake = 0.4;
        G.flash = 0.35; G.flashKind = 'scare';
        G.lastLeft = { c: cur, how: 'vanished', t: 0, dur: 0.65 };
        G.ev.push({ t: 'timeout', ghost: true });
        setReveal(G, cur, 'vanished');
      } else {
        G.left++;
        G.rep = clamp(G.rep - 10, 0, 100);
        G.lastLeft = { c: cur, how: 'timeout', t: 0, dur: 0.65 };
        G.ev.push({ t: 'timeout', ghost: false });
      }
      advanceAfterCustomer(G);
    }
  }
}

/* ---------- Reveal: what was really wrong (built from the same evidence the player saw, all tools revealed) ---------- */
function keyOfAnomaly(id) {
  var pref = { pocong_malam: 'aroma', kunti_malam: 'aroma', genderuwo_malam: 'aroma', tuyul_malam: 'aroma' };
  if (pref[id]) return pref[id];
  for (var k in EVID_MAP) if (EVID_MAP[k].indexOf(id) >= 0) return k;
  return '';
}
function revealOf(c) {
  if (!c) return [];
  var ev = evidence(c, true), out = [];
  var D = {
    nama_ktp: 'Dia bilang "' + ev.saysName + '", tapi KTP: ' + ev.ktp.name,
    tgl_lahir: 'Tgl lahir ' + ev.ktp.dob + ' mustahil',
    gender_ktp: 'Sapaan "' + ev.sapaan + '" tapi JK di KTP: ' + ev.ktp.jk,
    status_ktp: 'Status KTP: ' + ev.ktp.status,
    foto_wajah: 'Foto KTP beda dengan wajahnya (rambut/kulit/baju)',
    ktp_foto_glitch: 'Foto KTP berkedip / glitch',
    harga_aneh: 'Harga dicoret jadi angka aneh di struk' + (ev.pay && ev.pay.edc ? ' (EDC terima ' + money(ev.pay.edc.got) + ')' : ''),
    keranjang_aneh: 'Ada barang yang tidak dijual di toko: ' + ev.basket.filter(function (b) { return b.weird; }).map(function (b) { return b.name; }).join(', '),
    sku_salah_harga: 'Dia sebut total ' + money(ev.claim) + ', struk ' + money(ev.total),
    qris_ghost: 'EDC: diterima ' + (ev.pay && ev.pay.edc ? money(ev.pay.edc.got) : '?') + ' ≠ harus bayar ' + money(ev.total) + ', LED merah',
    uang_palsu: 'Di bawah 🔦 UV uangnya tanpa benang pengaman',
    uang_basah: 'Uang meneteskan air, nomor seri 000000',
    suhu_dingin: 'Termometer turun ke ' + ev.scene.temp + '°C',
    jawab_aneh: '💬 Tanya: "' + (ev.answer ? ev.answer.a : '') + '"'
  };
  for (var i = 0; i < c.anomalies.length; i++) {
    var a = AN(c.anomalies[i]);
    var what = D[a.id] || a.tip;
    if (/_malam$/.test(a.id) && ev.aroma) what = a.tip + ' (🪔 ' + ev.aroma + ')';
    out.push({ id: a.id, label: a.label, what: what, where: a.look, key: keyOfAnomaly(a.id) });
  }
  return out;
}
function setReveal(G, c, kind) {
  var items = revealOf(c), unmarked = items.filter(function (x) { return G.markedList.indexOf(x.id) < 0; });
  if (kind === 'catch') return;
  G.reveal = { kind: kind, who: c.sapaan + ' ' + c.spoken, human: !c.isGhost, items: items, unmarked: unmarked.map(function (x) { return x.id; }) };
  if (kind !== 'catch') G.misses.push({ kind: kind, who: G.reveal.who, items: items.map(function (x) { return x.label; }) });
}

function scoreOf(G) { return G ? Math.max(0, Math.floor(G.score)) : 0; }

function starsOf(G) {
  if (!G || !G.won) return 0;
  var mistakes = (G.missed || 0) + (G.falseReject || 0) + (G.left || 0);
  if (mistakes === 0) return 3;
  if (mistakes <= 2) return 2;
  return 1;
}

function endingOf(G) {
  if (!G || G.night !== 5) return '';
  if (!G.won) return 'dipanggil';
  if (G.missed === 0 && G.falseReject === 0) return 'sejati';
  if (G.missed <= 2) return 'subuh';
  return 'disegel';
}

function endWin(G) {
  if (G.over) return;
  G.over = true;
  G.won = true;
  G.phase = 'over';
  G.custPhase = 'none';
  G.clock = G.night === 5 ? (30 * 3600) : G.clockEnd;
  G.score += Math.floor(G.rep * 0.5) + Math.floor((100 - G.fear) * 0.25) + G.caught * 20;
  G.ending = endingOf(G);
  G.ev.push({ t: 'win', stars: starsOf(G), ending: G.ending });
}

function endLose(G, why) {
  if (G.over) return;
  G.over = true;
  G.won = false;
  G.loseWhy = why || 'takut';
  G.phase = 'over';
  G.custPhase = 'none';
  G.ending = endingOf(G);
  G.ev.push({ t: 'lose', why: G.loseWhy, ending: G.ending });
}

function clockLabel(G) {
  if (!G) return '22:00';
  var sec = ((Math.floor(G.clock) % 86400) + 86400) % 86400;
  var h = Math.floor(sec / 3600);
  var m = Math.floor((sec % 3600) / 60);
  return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
}

function coachText(G) {
  if (!G || G.over) return '';
  if (G.phase === 'boss' && G.boss) {
    var b = G.boss;
    if (b.p === 1) return 'BOS 03.33 · P1: KTP-nya hidup! Ketuk kolom KTP yang berubah aneh (' + b.p1Hits + '/' + b.p1Need + ').';
    if (b.p === 2) {
      if (b.p2State === 'wait') return 'BOS 03.33 · P2: Siaga... sabotase berikutnya!';
      if (b.p2Kind === 'lampu') return 'SABOTASE! Lampu mati — tekan 🔦 Senter UV sekarang!';
      if (b.p2Kind === 'edc') return 'SABOTASE! EDC Rp666.666 — tekan BATAL EDC sekarang!';
      if (b.p2Kind === 'laci') return 'SABOTASE! Tangan tuyul di laci kasir — ketuk Laci untuk tutup!';
      return 'SABOTASE! Dia menyamar jadi ' + b.p2Mimic + ' — tekan stempel TOLAK!';
    }
    if (b.p === 3) return 'BOS 03.33 · P3: Tekan Segel TUTUP TOKO tepat saat jarum di zona hijau (' + b.p3Hits + '/' + b.p3Need + ')!';
  }
  if (G.night === 1) {
    if (G.idx === 0) return 'Panduan (1/3): Cocokkan sapaan "Pak/Bu", Nama, Tgl lahir, JK, Status & Foto KTP. Semua normal → tekan LAYANI.';
    if (G.idx === 1) return 'Panduan (2/3): Menandai bagian KTP/layar itu opsional (+15 bonus per tanda benar). Bila semua wajar → tekan LAYANI.';
    if (G.idx === 2) return 'Panduan (3/3): Lihat kolom STATUS di KTP pelanggan ini! Kalau benar hantu, langsung tekan TOLAK (Hantu). Menandai tanda itu opsional, hanya bonus.';
  }
  if (G.night === 2 && G.idx === 0) return 'Malam 2 · Kulkas & Sorot: Cek pantulan di kaca kulkas (kanan), kaki, bayangan lantai, dan warna mata.';
  if (G.night === 3 && G.idx === 0) return 'Malam 3 · Pembayaran: Nyalakan 🔦 Senter UV untuk cek uang, cek EDC, harga coret, barang & total ucapan.';
  if (G.night === 4 && G.idx === 0) return 'Malam 4 · Jam & Suhu: Cek putaran jam dinding, suhu termometer, atau tekan 💬 Tanya (-3 dtk sabar).';
  if (G.night === 5 && G.idx === 0) return 'Malam 5 · Jumat Kliwon: Nyalakan 🪔 Dupa untuk mencium bau ghaib! Bertahan hingga pukul 03.33.';
  return '';
}

root.AM = {
  NIGHTS: NIGHTS,
  ANOMALIES: ANOMALIES,
  TOOLS_BY_NIGHT: TOOLS_BY_NIGHT,
  ENDINGS: ENDINGS,
  PRODUCTS: PRODUCTS,
  WEIRD: WEIRD,
  VALID_STATUS: VALID_STATUS,
  BILLS: BILLS,
  WEIRD_TAGS: WEIRD_TAGS,
  SIGNATURES: SIGNATURES,
  WARD: WARD,
  EVID_MAP: EVID_MAP,
  mul: mul,
  pick: pick,
  money: money,
  strHash: strHash,
  clamp: clamp,
  faceTraits: faceTraits,
  faceOf: faceOf,
  makeCustomer: makeCustomer,
  create: create,
  step: step,
  current: current,
  evidence: evidence,
  observe: observe,
  toggleMark: toggleMark,
  useTool: useTool,
  stamp: stamp,
  bossTapField: bossTapField,
  bossInput: bossInput,
  bossStamp: bossStamp,
  coachText: coachText,
  clockLabel: clockLabel,
  scoreOf: scoreOf,
  starsOf: starsOf,
  endingOf: endingOf,
  revealOf: revealOf
};
})(typeof window !== 'undefined' ? window : global);
