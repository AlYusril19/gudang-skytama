<?php

/*
|--------------------------------------------------------------------------
| Panduan pemakaian panel gudang (halaman /panduan)
|--------------------------------------------------------------------------
|
| Satu tempat untuk semua isi panduan. Menambah topik = menambah satu blok di 'topik'.
| Teks boleh memakai **tebal** (diubah jadi <strong> di view; teks lain di-escape).
|
| Siapa yang melihat topik dihitung dari izin yang SEDANG berlaku (tabel role_permissions,
| lewat HakAksesGudang), bukan ditulis tetap per role, jadi ikut berubah saat superadmin
| mengubah centang di menu Hak Akses Role:
|   'izin'       => salah satu izin cukup (sama dengan middleware izin:a,b)
|   'izin_semua' => semua izin wajib (mis. menu Setting Bot)
|   'untuk'      => hanya role tertentu (mis. mitra di katalog, Hak Akses khusus superadmin)
|   tanpa ketiganya => semua role yang bisa masuk panel web gudang
| 'rute' = nama rute untuk tombol "Buka halaman" (hanya tampil bila topik berlaku untuk user,
| kecuali 'rute_publik' => true untuk halaman katalog publik).
|
*/

return [

    'role' => [
        'superadmin' => ['label' => 'Superadmin', 'ikon' => 'bx-crown', 'warna' => 'danger',
            'ringkas' => 'Pemilik sistem. Semua menu terbuka, termasuk Hak Akses Role, Setting Bot, dan Kesehatan Server.'],
        'admin' => ['label' => 'Admin', 'ikon' => 'bx-briefcase', 'warna' => 'primary',
            'ringkas' => 'Mengelola barang, transaksi, kondisi stok, katalog online, customer, supplier, dan akun.'],
        'operator' => ['label' => 'Operator', 'ikon' => 'bx-wrench', 'warna' => 'info',
            'ringkas' => 'Bekerja seperti admin, tetapi penjualan & pembelian diajukan dulu dan baru tercatat setelah disetujui admin.'],
        'staff' => ['label' => 'Staff', 'ikon' => 'bx-user-pin', 'warna' => 'success',
            'ringkas' => 'Masuk ke Beranda Staff. Memakai Profil, Pesan, dan Notifikasi, plus izin tambahan bila diberi.'],
        'magang' => ['label' => 'Magang', 'ikon' => 'bx-book-reader', 'warna' => 'warning',
            'ringkas' => 'Akun untuk web teknisi. Bawaannya tidak bisa masuk panel gudang.'],
        'mitra' => ['label' => 'Mitra', 'ikon' => 'bx-store', 'warna' => 'secondary',
            'ringkas' => 'Pembeli B2B. Belanja lewat Katalog Online dengan harga mitra. Tidak masuk panel gudang.'],
    ],

    'kategori' => [
        'mulai' => ['label' => 'Mulai di sini', 'ikon' => 'bx-rocket'],
        'akun' => ['label' => 'Akun, pesan & notifikasi', 'ikon' => 'bx-user-circle'],
        'barang' => ['label' => 'Data barang', 'ikon' => 'bx-package'],
        'transaksi' => ['label' => 'Penjualan & pembelian', 'ikon' => 'bx-transfer'],
        'kondisi' => ['label' => 'Kondisi stok', 'ikon' => 'bx-error-alt'],
        'katalog' => ['label' => 'Katalog online', 'ikon' => 'bx-store-alt'],
        'master' => ['label' => 'Customer & supplier', 'ikon' => 'bx-group'],
        'sistem' => ['label' => 'Pengaturan sistem', 'ikon' => 'bx-cog'],
    ],

    'topik' => [

        // ───────────── Mulai di sini ─────────────
        [
            'id' => 'masuk',
            'kategori' => 'mulai',
            'judul' => 'Masuk ke panel gudang',
            'ikon' => 'bx-log-in',
            'ringkas' => 'Cara login dan halaman pertama yang terbuka.',
            'langkah' => [
                'Buka alamat web gudang. Halaman login langsung tampil.',
                'Isi **email** dan **password** akun Anda, lalu tekan **Login**.',
                'Anda dibawa ke halaman pertama yang boleh Anda buka: Dashboard (admin & superadmin), Beranda Staff (staff), atau halaman lain sesuai izin. Belum punya izin menu apa pun? Anda dibawa ke **Profil Saya**.',
                'Untuk keluar, klik foto Anda di pojok kanan atas, lalu pilih **Log Out**.',
            ],
            'tips' => [
                'Akun yang sama dipakai untuk login web Teknisi dan Billing. Ganti password di gudang = ikut berubah di sana.',
            ],
            'awas' => [
                'Akun berstatus **arsip** tidak bisa login. Hubungi admin gudang bila akun Anda perlu diaktifkan lagi.',
                'Lupa password? Minta **superadmin** meresetnya. Anda mendapat password sementara, lalu diminta membuat password sendiri saat login.',
                'Diam **10 menit** tanpa menggerakkan kursor, mengetik, atau menggulir = keluar otomatis. 30 detik sebelumnya muncul hitung mundur; gerakkan kursor atau tekan **Tetap masuk** untuk lanjut. Simpan isian form sebelum meninggalkan komputer.',
            ],
            'kata_kunci' => 'login sign in keluar logout lupa password sesi habis otomatis diam idle timeout',
        ],
        [
            'id' => 'menu',
            'kategori' => 'mulai',
            'judul' => 'Mengenal menu, ikon pesan & lonceng',
            'ikon' => 'bx-menu',
            'ringkas' => 'Menu kiri hanya menampilkan yang boleh Anda buka.',
            'langkah' => [
                'Menu di kiri dikelompokkan: **Gudang**, **Transaksi**, **Master Data**, **Pengaturan**, dan **Akun**.',
                'Di HP, buka menu dengan tombol garis tiga di kiri atas.',
                'Ikon **chat** di atas = pesan pribadi. Angka merah = pesan belum dibaca.',
                'Ikon **lonceng** = notifikasi, misalnya saat ada yang menyebut nama Anda di diskusi barang.',
                'Klik logo E-Gudang untuk kembali ke halaman awal Anda.',
            ],
            'tips' => [
                'Menu yang tidak terlihat berarti Anda belum diberi izinnya. Minta superadmin bila Anda membutuhkannya.',
            ],
            'kata_kunci' => 'sidebar navbar navigasi badge',
        ],
        [
            'id' => 'cari-semua',
            'kategori' => 'mulai',
            'judul' => 'Mencari apa saja di gudang',
            'ikon' => 'bx-search',
            'ringkas' => 'Satu kotak cari untuk barang, transaksi, customer, menu, dan lainnya.',
            'langkah' => [
                'Klik kotak cari di bar atas, atau tekan **Ctrl + K**.',
                'Ketik minimal 2 huruf. Hasil muncul langsung, dikelompokkan per jenis data.',
                'Klik hasilnya, atau pilih dengan tombol panah lalu tekan **Enter**.',
                'Tekan **Enter** tanpa memilih untuk membuka semua hasil. **Lihat semua** menampilkan satu jenis saja.',
                'Di halaman daftar seperti Penjualan atau Customer, pilih **Saring daftar di halaman ini** untuk menyaring daftar yang sedang dibuka.',
            ],
            'tips' => [
                'Gabungkan beberapa kata, misalnya **budi router** atau **penjualan budi**.',
                'Nomor transaksi: **#120**. Tanggal: **13/12/2026** atau **des 2026**. Nominal: **Rp 150.000**.',
            ],
            'awas' => [
                'Yang muncul hanya data yang boleh Anda buka. Isi pesan pribadi tidak bisa dicari karena terenkripsi; cari nama lawan bicaranya.',
            ],
            'kata_kunci' => 'search pencarian global temukan ctrl k filter saring',
        ],
        [
            'id' => 'pakai-panduan',
            'kategori' => 'mulai',
            'judul' => 'Cara memakai halaman Panduan ini',
            'ikon' => 'bx-help-circle',
            'ringkas' => 'Cari, pilih role, lalu buka topik.',
            'langkah' => [
                'Ketik kata di kotak **Cari panduan**, misalnya "rusak" atau "ongkir". Hasil muncul langsung dan kata yang cocok diberi warna.',
                'Tekan tombol **/** di keyboard untuk langsung ke kotak cari. Tekan **Esc** untuk mengosongkannya.',
                'Pilih tab role di atas untuk melihat panduan role lain. Tab **Untuk saya** berisi yang bisa Anda kerjakan.',
                'Klik judul topik untuk membuka langkahnya. Tombol **Buka halaman** langsung membawa Anda ke menunya.',
            ],
            'tips' => [
                'Tautan sebuah topik bisa dibagikan: buka topiknya lalu salin alamat di browser (berakhiran #nama-topik).',
            ],
            'kata_kunci' => 'help bantuan cari search',
        ],

        [
            'id' => 'beranda-staff',
            'kategori' => 'mulai',
            'judul' => 'Beranda Staff',
            'ikon' => 'bx-home',
            'ringkas' => 'Halaman awal staff setelah login.',
            'izin' => ['beranda.staff'],
            'rute' => 'operator.index',
            'langkah' => [
                'Setelah login, staff langsung masuk ke **Beranda Staff**.',
                'Dari menu kiri, buka **Profil Saya** untuk melengkapi data dan foto, **Pesan** untuk chat dengan rekan, dan **Notifikasi** untuk kabar terbaru.',
                'Pekerjaan lapangan (laporan kerja, pemakaian barang) tetap dicatat di **web Teknisi**.',
            ],
            'tips' => [
                'Menu gudang lain (barang, penjualan, dll.) muncul otomatis bila superadmin memberi izinnya ke role staff.',
            ],
            'kata_kunci' => 'staff beranda halaman awal',
        ],

        // ───────────── Akun ─────────────
        [
            'id' => 'profil',
            'kategori' => 'akun',
            'judul' => 'Mengubah profil & foto',
            'ikon' => 'bx-user',
            'ringkas' => 'Nama, email, No HP, alamat, tanggal lahir, dan foto.',
            'rute' => 'profil.edit',
            'langkah' => [
                'Buka menu **Akun → Profil Saya**.',
                'Pada tab **Data akun**, ubah data yang perlu, lalu tekan **Simpan**.',
                'Untuk mengganti foto, klik foto Anda lalu pilih file gambar (JPG, PNG, atau GIF, maksimal 2 MB).',
                'Untuk menghapus foto, klik foto lalu pilih **Hapus foto**.',
            ],
            'tips' => [
                'Tab **Akses Saya** menampilkan daftar izin yang Anda miliki saat ini.',
            ],
            'awas' => [
                'Role dan status akun tidak bisa diubah sendiri. Itu wewenang admin/superadmin.',
            ],
            'kata_kunci' => 'foto avatar email nama hp alamat biodata akses saya',
        ],
        [
            'id' => 'tampilan',
            'kategori' => 'akun',
            'judul' => 'Mengatur warna & tampilan',
            'ikon' => 'bx-palette',
            'ringkas' => 'Mode gelap, warna utama, menu samping, dan lebar halaman sesuai selera.',
            'langkah' => [
                'Klik tombol roda gigi di tepi kanan layar, atau klik foto profil lalu pilih **Atur Tampilan** (di HP pakai cara ini).',
                'Pilih warna, mode, atau tata letak. Hasilnya langsung terlihat dan tersimpan sendiri.',
                'Untuk kembali ke tampilan awal, tekan ikon panah berputar di atas panel.',
            ],
            'tips' => [
                'Pengaturan hanya berlaku untuk akun Anda dan ikut di semua perangkat.',
                'Menu samping **Ciut** melebar sendiri saat kursor diarahkan ke sana.',
            ],
            'kata_kunci' => 'tema gelap dark mode warna tampilan sidebar menu ciut layout',
        ],
        [
            'id' => 'password',
            'kategori' => 'akun',
            'judul' => 'Mengganti password',
            'ikon' => 'bx-lock-alt',
            'ringkas' => 'Wajib tahu password lama.',
            'rute' => 'profil.edit',
            'langkah' => [
                'Buka **Profil Saya**, lalu tab **Ganti Password**.',
                'Isi **Password lama**.',
                'Isi **Password baru** (minimal 8 karakter, harus beda dari yang lama) dan ulangi di kolom berikutnya.',
                'Tekan **Simpan**.',
            ],
            'awas' => [
                'Password baru juga berlaku untuk login web Teknisi dan Billing.',
            ],
            'kata_kunci' => 'ubah sandi kata sandi keamanan security',
        ],
        [
            'id' => 'telegram',
            'kategori' => 'akun',
            'judul' => 'Menerima notifikasi Telegram',
            'ikon' => 'bxl-telegram',
            'ringkas' => 'Isi ID Telegram supaya dikabari saat di-tag.',
            'rute' => 'profil.edit',
            'langkah' => [
                'Cari ID Telegram Anda (angka), misalnya lewat bot info ID di Telegram.',
                'Buka **Profil Saya**, tab **Notifikasi Telegram**.',
                'Isi **ID Telegram**, lalu tekan **Simpan**.',
                'Mulai sekarang, saat ada yang menyebut **@nama** Anda di diskusi barang, Anda juga dikabari lewat Telegram.',
            ],
            'tips' => [
                'Kirim pesan apa saja ke bot gudang lebih dulu, supaya bot boleh mengirimi Anda pesan.',
            ],
            'kata_kunci' => 'id telegram chat id bot notifikasi',
        ],
        [
            'id' => 'pesan',
            'kategori' => 'akun',
            'judul' => 'Mengirim pesan pribadi',
            'ikon' => 'bx-chat',
            'ringkas' => 'Chat 1-lawan-1 dengan rekan kerja. Isinya disimpan terenkripsi.',
            'rute' => 'pesan.index',
            'langkah' => [
                'Buka menu **Akun → Pesan** atau ikon chat di atas.',
                'Pilih rekan di kolom kiri, atau mulai percakapan baru lewat **Pesan baru ke**.',
                'Tulis pesan. Tekan **Enter** untuk kirim, **Shift+Enter** untuk baris baru.',
                'Balasan baru muncul sendiri setiap beberapa detik selama halaman terbuka.',
            ],
            'tips' => [
                'Hanya Anda dan lawan bicara yang bisa membuka percakapan, termasuk superadmin pun tidak.',
                'Pesan pribadi tidak dikirim ke Telegram. Untuk mengabari lewat Telegram, tag orangnya di diskusi barang.',
            ],
            'awas' => [
                'Akun yang sudah diarsipkan tidak bisa dikirimi pesan.',
            ],
            'kata_kunci' => 'chat percakapan inbox kirim pesan dm',
        ],
        [
            'id' => 'notifikasi',
            'kategori' => 'akun',
            'judul' => 'Membaca notifikasi (lonceng)',
            'ikon' => 'bx-bell',
            'ringkas' => 'Kabar saat Anda di-tag atau ada komentar baru.',
            'rute' => 'notifikasi.index',
            'langkah' => [
                'Klik ikon **lonceng** di atas, atau menu **Akun → Notifikasi**.',
                'Klik sebuah notifikasi untuk langsung membuka diskusinya.',
                'Tekan **Tandai semua dibaca** untuk membersihkan angka merah.',
            ],
            'tips' => [
                'Anda dikabari saat disebut (@nama) atau saat ada komentar baru di diskusi yang pernah Anda ikuti.',
            ],
            'kata_kunci' => 'lonceng bell notif mention tag',
        ],

        // ───────────── Data barang ─────────────
        [
            'id' => 'barang-cari',
            'kategori' => 'barang',
            'judul' => 'Melihat & mencari barang',
            'ikon' => 'bx-search-alt',
            'ringkas' => 'Daftar barang, stok, harga, dan foto.',
            'izin' => ['barang.lihat'],
            'rute' => 'barang.index',
            'langkah' => [
                'Buka **Gudang → Data Barang → Daftar Barang**.',
                'Ketik nama atau kode barang di kolom pencarian lalu tekan Enter, atau pilih kategori.',
                'Tab **Aktif** / **Arsip** memisahkan barang yang dijual dan yang diarsipkan. Tab **Re-Stok** menampilkan barang yang stoknya sudah di batas minimal atau di bawahnya.',
                'Stok di halaman ini berubah sendiri tanpa muat ulang. Barang yang baru berubah disorot, dengan selisihnya di samping angka stok.',
                'Klik judul kolom **Stok** atau **Harga** untuk mengurutkan.',
                'Klik nama barang untuk membuka detailnya: foto, deskripsi, stok, dan diskusi.',
            ],
            'kata_kunci' => 'stok cek stok harga daftar barang kode barang filter kategori stok minim',
        ],
        [
            'id' => 'barang-tambah',
            'kategori' => 'barang',
            'judul' => 'Menambah barang baru',
            'ikon' => 'bx-plus-circle',
            'ringkas' => 'Isi data barang, harga, dan foto.',
            'izin' => ['barang.kelola'],
            'rute' => 'barang.create',
            'langkah' => [
                'Buka **Daftar Barang**, lalu tekan **Tambah Barang**.',
                'Pilih **Kategori** dan isi **Nama Barang**.',
                'Isi **Harga Beli** dan **Persen Laba**. Harga Jual dihitung otomatis.',
                'Isi **Stok Minimal**: batas stok yang dianggap menipis.',
                'Tambahkan **Deskripsi** dan **Upload Gambar** bila ada.',
                'Pilih **Status** Aktif, lalu tekan **Simpan**.',
            ],
            'tips' => [
                'Stok awal tidak diisi di sini. Stok bertambah lewat **Pembelian** atau barang kembali dari teknisi.',
                'Kategori belum ada? Buat dulu di menu **Kategori**.',
            ],
            'kata_kunci' => 'input barang item baru produk harga jual laba gambar foto',
        ],
        [
            'id' => 'barang-ubah',
            'kategori' => 'barang',
            'judul' => 'Mengubah, mengarsipkan & mengatur retur barang',
            'ikon' => 'bx-edit',
            'ringkas' => 'Edit data, saklar status aktif/arsip dan bisa retur.',
            'izin' => ['barang.kelola'],
            'rute' => 'barang.index',
            'langkah' => [
                'Di **Daftar Barang**, buka menu titik tiga pada baris barang lalu pilih **Edit**.',
                'Ubah data, lalu tekan **Simpan**.',
                'Saklar **status** di daftar: matikan untuk mengarsipkan barang yang tidak dijual lagi.',
                'Saklar **retur**: nyalakan bila barang **Bisa Retur**, matikan bila **Tanpa retur**. Di HP, kedua pilihan ini ada di menu titik tiga.',
            ],
            'tips' => [
                'Lebih aman mengarsipkan barang daripada menghapusnya, supaya riwayat transaksi tetap rapi.',
            ],
            'awas' => [
                'Menghapus barang tidak bisa dibatalkan.',
            ],
            'kata_kunci' => 'edit ubah arsip nonaktif retur hapus barang',
        ],
        [
            'id' => 'kategori',
            'kategori' => 'barang',
            'judul' => 'Mengelola kategori barang',
            'ikon' => 'bx-category',
            'ringkas' => 'Tambah, ubah, atau hapus kategori.',
            'izin' => ['kategori.kelola'],
            'rute' => 'kategori.index',
            'langkah' => [
                'Buka **Gudang → Data Barang → Kategori**.',
                'Tekan tombol tambah, isi nama kategori, lalu simpan.',
                'Untuk mengubah atau menghapus, pakai tombol di baris kategori.',
            ],
            'kata_kunci' => 'kategori jenis kelompok barang',
        ],
        [
            'id' => 'diskusi',
            'kategori' => 'barang',
            'judul' => 'Diskusi & menyebut rekan (@mention)',
            'ikon' => 'bx-message-rounded-dots',
            'ringkas' => 'Komentar di barang, penjualan, pembelian, atau pengajuan; tag rekan supaya dikabari.',
            'izin' => ['barang.lihat', 'penjualan.lihat', 'pembelian.lihat', 'penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'],
            'rute' => 'barang.index',
            'langkah' => [
                'Buka detail barang, atau pilih **Detail & diskusi** dari menu titik tiga di daftar Penjualan/Pembelian. Pengajuan punya kartu Diskusi di halaman detailnya.',
                'Tulis komentar di kartu **Diskusi**.',
                'Ketik **@** lalu beberapa huruf nama rekan, pilih namanya dari daftar yang muncul. Atau klik tombol **Tag cepat** untuk menandai pembuat data atau admin.',
                'Kirim. Rekan yang di-tag mendapat notifikasi lonceng, dan pesan Telegram bila ID Telegram-nya terisi.',
                'Ingin membahas berdua saja? Nyalakan saklar **Privat** sebelum kirim: isi tidak tampil di diskusi, tetapi masuk ke **Pesan** pribadi user yang di-tag, lengkap dengan perihal dan tautan ke datanya.',
                'Untuk menghapus komentar sendiri, pakai tombol hapus di komentar itu.',
            ],
            'tips' => [
                'Angka di daftar Barang, Penjualan, dan Pembelian menunjukkan jumlah komentar diskusi data itu.',
                'Hanya rekan yang juga boleh melihat datanya yang bisa di-tag. Diskusi pengajuan hanya untuk pengaju dan admin penyetuju.',
            ],
            'kata_kunci' => 'komentar mention tag at @ diskusi catatan barang penjualan pembelian pengajuan',
        ],

        // ───────────── Transaksi ─────────────
        [
            'id' => 'dashboard',
            'kategori' => 'transaksi',
            'judul' => 'Membaca Dashboard',
            'ikon' => 'bx-home-circle',
            'ringkas' => 'Pekerjaan yang menunggu, ringkasan bulan, dan grafik 12 bulan.',
            'izin' => ['dashboard.lihat'],
            'rute' => 'dashboard.index',
            'langkah' => [
                'Buka menu **Dashboard**.',
                'Lihat **Perlu ditindaklanjuti** dulu. Klik barisnya untuk langsung ke pekerjaannya.',
                'Pilih bulan dan tahun di bagian **Ringkasan**, atau klik salah satu bulan di grafik.',
                'Kartu menampilkan angka bulan itu dan naik/turunnya dari bulan sebelumnya. Klik kartu untuk membuka datanya.',
            ],
            'tips' => [
                'Isi dashboard mengikuti hak akses role Anda, jadi bisa berbeda dengan milik rekan Anda.',
                'Nilai aset bulan yang sudah lewat dikunci otomatis tiap awal bulan. Tulisan **Belum dikunci** berarti angkanya masih memakai data saat ini.',
            ],
            'kata_kunci' => 'beranda ringkasan laporan aset asset omzet bulan',
        ],
        [
            'id' => 'penjualan-catat',
            'kategori' => 'transaksi',
            'judul' => 'Mencatat penjualan (barang keluar)',
            'ikon' => 'bx-upload',
            'ringkas' => 'Stok berkurang otomatis setelah disimpan.',
            'izin' => ['penjualan.kelola'],
            'rute' => 'penjualan.create',
            'langkah' => [
                'Buka **Transaksi → Penjualan → Daftar Penjualan**, lalu tekan tombol tambah.',
                'Pilih **Customer** dan **Tanggal Penjualan**.',
                'Pilih **Barang**. Kolom **Stok Tersedia** dan harga terisi sendiri.',
                'Pilih **Kondisi**: Normal (stok baru) atau Second. Harga second dipakai bila memilih Second.',
                'Isi **Jumlah**. Tekan **Tambah Barang** untuk menambah baris lain.',
                'Periksa **Total Harga Jual**, lalu tekan **Simpan Penjualan**.',
            ],
            'tips' => [
                'Customer belum ada? Tambahkan dulu di menu **Customer**.',
            ],
            'awas' => [
                'Penjualan ditolak bila stok tidak cukup. Periksa stok di Daftar Barang.',
                'Salah catat? Hapus penjualannya (stok kembali), lalu catat ulang.',
            ],
            'kata_kunci' => 'jual penjualan barang keluar nota customer kondisi second total',
        ],
        [
            'id' => 'penjualan-hapus',
            'kategori' => 'transaksi',
            'judul' => 'Melihat & menghapus penjualan',
            'ikon' => 'bx-list-ul',
            'ringkas' => 'Cari penjualan, lihat detail, hapus bila salah.',
            'izin' => ['penjualan.lihat'],
            'rute' => 'penjualan.index',
            'langkah' => [
                'Buka **Daftar Penjualan**. Data tampil 100 baris per halaman.',
                'Pakai kotak cari untuk mencari customer atau barang.',
                'Klik baris untuk melihat detail barangnya.',
                'Untuk menghapus (butuh izin kelola penjualan), tekan **Hapus** dan konfirmasi. Stok barang kembali seperti sebelum dijual.',
            ],
            'awas' => [
                'Anda hanya bisa menghapus penjualan yang Anda catat sendiri, kecuali punya izin hapus transaksi milik user lain.',
                'Penjualan yang sudah masuk tagihan web teknisi tidak bisa dihapus. Batalkan tagihannya di teknisi dulu.',
            ],
            'kata_kunci' => 'riwayat daftar penjualan hapus batal transaksi',
        ],
        [
            'id' => 'pembelian-catat',
            'kategori' => 'transaksi',
            'judul' => 'Mencatat pembelian (barang masuk dari supplier)',
            'ikon' => 'bx-download',
            'ringkas' => 'Stok bertambah otomatis setelah disimpan.',
            'izin' => ['pembelian.kelola'],
            'rute' => 'pembelian.create',
            'langkah' => [
                'Buka **Transaksi → Pembelian → Daftar Pembelian**, lalu tekan tombol tambah.',
                'Pilih **Supplier** dan **Tanggal Pembelian**.',
                'Supplier belum ada? Pilih **Other** untuk membuka form **Tambah Supplier Baru**, isi namanya, lalu **Simpan**.',
                'Pilih **Barang**, isi **Harga Beli** dan **Jumlah**. Tekan **Tambah Barang** untuk baris lain.',
                'Tekan **Simpan Pembelian**.',
            ],
            'tips' => [
                'Pembelian yang salah bisa diubah atau dihapus dari Daftar Pembelian. Stok ikut disesuaikan.',
            ],
            'kata_kunci' => 'beli pembelian kulakan restock barang masuk supplier harga beli',
        ],
        [
            'id' => 'pengajuan-ajukan',
            'kategori' => 'transaksi',
            'judul' => 'Mengajukan penjualan atau pembelian',
            'ikon' => 'bx-send',
            'ringkas' => 'Pengajuan dikirim ke admin. Stok baru berubah setelah disetujui.',
            'izin' => ['penjualan.ajukan', 'pembelian.ajukan'],
            'rute' => 'pengajuan.index',
            'langkah' => [
                'Buka **Transaksi → Pengajuan Saya**, lalu tekan **Ajukan Penjualan** atau **Ajukan Pembelian**. Tombol yang sama juga ada di Daftar Penjualan/Pembelian.',
                'Isi form seperti biasa: customer/supplier, tanggal, barang, jumlah (dan harga beli untuk pembelian).',
                'Tulis **Catatan untuk admin** bila perlu, lalu tekan **Ajukan**.',
                'Pantau statusnya di **Pengajuan Saya**. Anda mendapat notifikasi lonceng saat pengajuan disetujui atau ditolak.',
            ],
            'tips' => [
                'Selama masih **Menunggu**, buka pengajuannya untuk **Ubah pengajuan** atau **Batalkan pengajuan**.',
                'Ditolak? Baca alasannya di halaman pengajuan, lalu ajukan ulang dengan data yang benar.',
            ],
            'awas' => [
                'Pengajuan penjualan ditolak bila stok saat ini tidak cukup. Stok dicek lagi saat admin menyetujui.',
                'Pengajuan yang sudah disetujui tidak bisa diubah. Minta admin bila ada yang salah.',
            ],
            'kata_kunci' => 'pengajuan ajukan approve persetujuan operator penjualan pembelian menunggu',
        ],
        [
            'id' => 'pengajuan-setujui',
            'kategori' => 'transaksi',
            'judul' => 'Menyetujui atau menolak pengajuan',
            'ikon' => 'bx-check-shield',
            'ringkas' => 'Pengajuan operator baru tercatat (dan stok berubah) setelah disetujui.',
            'izin' => ['transaksi.setujui'],
            'rute' => 'pengajuan.index',
            'langkah' => [
                'Buka **Transaksi → Persetujuan Transaksi**. Angka di menu = jumlah pengajuan yang menunggu.',
                'Tekan **Tinjau** untuk melihat barang, jumlah, harga, dan stok saat ini.',
                'Tekan **Setujui & catat** untuk mencatatnya sebagai penjualan/pembelian atas nama pengaju. Stok langsung berubah.',
                'Atau isi **Alasan penolakan** lalu tekan **Tolak**. Pengaju menerima alasan tersebut.',
            ],
            'awas' => [
                'Penjualan tidak bisa disetujui bila stok saat ini kurang. Tunggu stok masuk atau tolak pengajuannya.',
                'Pengajuan Anda sendiri harus disetujui admin lain.',
            ],
            'kata_kunci' => 'approve setujui tolak persetujuan pengajuan operator',
        ],
        [
            'id' => 'teknisi-masuk-keluar',
            'kategori' => 'transaksi',
            'judul' => 'Barang Masuk & Barang Keluar dari teknisi',
            'ikon' => 'bx-transfer-alt',
            'ringkas' => 'Barang yang dipakai/dikembalikan teknisi lewat laporan kerja.',
            'izin' => ['barang_masuk.lihat', 'barang_keluar.lihat'],
            'rute' => 'penjualan.indexBarangKeluar',
            'langkah' => [
                'Buka **Penjualan → Barang Keluar** untuk barang yang dipakai teknisi di lapangan.',
                'Buka **Pembelian → Barang Masuk** untuk barang yang dikembalikan teknisi.',
                'Data ini tercatat otomatis saat laporan teknisi di-**Accept** di web Teknisi, dan hilang lagi bila laporannya dibatalkan.',
                'Badge kondisi menunjukkan barang **normal**, **rusak**, atau **second**.',
            ],
            'tips' => [
                'Barang kembali dalam kondisi rusak masuk ke stok rusak, bukan stok jual.',
            ],
            'kata_kunci' => 'teknisi laporan kerja barang kembali pemakaian lapangan accept',
        ],

        // ───────────── Kondisi stok ─────────────
        [
            'id' => 'stok-kondisi',
            'kategori' => 'kondisi',
            'judul' => 'Mencatat stok rusak & second',
            'ikon' => 'bx-error-alt',
            'ringkas' => 'Pindahkan stok antar kondisi: normal, rusak, second.',
            'izin' => ['stok_kondisi.kelola'],
            'rute' => 'stok-kondisi.index',
            'langkah' => [
                'Buka **Gudang → Kondisi Stok → Stok Rusak & Second**.',
                'Di kartu **Catat Mutasi Stok**, pilih **Barang**. Stok normal, rusak, dan second-nya terlihat di pilihan.',
                'Pilih **Jenis**: **Tambah barang second**, **Rusak diperbaiki → second**, **Tandai rusak (dari stok normal)**, **Afkir / buang barang rusak**, atau **Kurangi stok second**.',
                'Isi **Jumlah**, **Tanggal**, dan **Keterangan**, lalu tekan **Simpan**.',
                'Hasilnya tampil di **Riwayat Mutasi**. Mutasi yang salah bisa dihapus dari sana.',
            ],
            'tips' => [
                'Harga jual barang second bisa diatur per barang di tabel stok. Kosong = sama dengan harga jual.',
                'Barang second bisa dijual di Penjualan dengan memilih kondisi **Second**.',
            ],
            'awas' => [
                'Perbaikan atau afkir ditolak bila stok rusak tidak cukup.',
            ],
            'kata_kunci' => 'rusak second bekas afkir buang perbaikan mutasi harga second kondisi',
        ],
        [
            'id' => 'stok-kondisi-lihat',
            'kategori' => 'kondisi',
            'judul' => 'Melihat stok rusak & second',
            'ikon' => 'bx-show',
            'ringkas' => 'Daftar stok per kondisi dan riwayatnya.',
            'izin' => ['stok_kondisi.lihat'],
            'rute' => 'stok-kondisi.index',
            'langkah' => [
                'Buka **Kondisi Stok → Stok Rusak & Second**.',
                'Ketik nama di **Cari barang** lalu tekan **Tampilkan**. Centang **Semua barang** untuk melihat juga yang stok rusak/second-nya kosong.',
                'Gulir ke **Riwayat Mutasi** untuk melihat siapa mencatat apa dan kapan.',
            ],
            'kata_kunci' => 'stok rusak second riwayat mutasi',
        ],
        [
            'id' => 'barang-hilang',
            'kategori' => 'kondisi',
            'judul' => 'Mencatat barang hilang',
            'ikon' => 'bx-ghost',
            'ringkas' => 'Stok berkurang dan tercatat sebagai kerugian.',
            'izin' => ['barang_hilang.kelola'],
            'rute' => 'barang-hilang.index',
            'langkah' => [
                'Buka **Gudang → Kondisi Stok → Barang Hilang**.',
                'Di kartu **Catat Barang Hilang**, pilih **Barang** dan **Dari stok** (normal, rusak, atau second).',
                'Isi **Jumlah**, **Tanggal**, dan **Keterangan** (mis. hilang di lokasi / nama teknisi).',
                'Tekan **Simpan**. Stok berkurang dan nilainya tampil di kartu Barang Hilang di Dashboard.',
            ],
            'tips' => [
                'Barang ternyata ketemu? Hapus catatannya dari daftar; stok kembali.',
            ],
            'kata_kunci' => 'hilang kehilangan raib kerugian stok berkurang',
        ],

        [
            'id' => 'pembayaran-catat',
            'kategori' => 'transaksi',
            'judul' => 'Mencatat pembayaran & pengembalian uang',
            'ikon' => 'bx-wallet',
            'ringkas' => 'Untuk penjualan non-mitra, order tamu katalog, dan pembelian ke supplier.',
            'izin' => ['pembayaran.catat'],
            'rute' => 'tagihan.index',
            'langkah' => [
                'Buka **Transaksi → Tagihan Gudang**, lalu klik nomor transaksinya. Untuk order tamu yang belum dikonfirmasi, buka ordernya di **Order Masuk**.',
                'Di kartu **Pembayaran**, tekan **Catat pembayaran**.',
                'Isi nominal, waktu bayar, metode, dan **Kas / rekening kita** yang menerima atau mengeluarkan uang.',
                'Untuk transfer, isi nomor referensi atau unggah foto bukti. Salah satu wajib ada.',
                'Tekan **Simpan**. Status berubah menjadi Dibayar sebagian atau Lunas.',
            ],
            'tips' => [
                'Boleh dicicil. Catat setiap kali uang diterima atau dikirim.',
                'Uang dikembalikan? Pilih jenis **Pengembalian uang**, jangan membatalkan pembayarannya.',
            ],
            'awas' => [
                'Penjualan ke mitra dan barang laporan teknisi dibayar di **web teknisi**, jadi tidak bisa dicatat di sini.',
                'Pembayaran tidak bisa diubah atau dihapus. Bila salah catat, minta pemegang izin pembatalan untuk membatalkannya, lalu catat ulang.',
                'Transaksi yang masih punya uang tercatat tidak bisa dihapus.',
            ],
            'kata_kunci' => 'bayar pembayaran lunas cicil transfer tunai bukti referensi refund pengembalian piutang hutang tagihan',
        ],
        [
            'id' => 'cetak-struk',
            'kategori' => 'transaksi',
            'judul' => 'Mencetak struk penjualan',
            'ikon' => 'bx-printer',
            'ringkas' => 'Untuk penjualan yang sudah lunas di gudang.',
            'izin_semua' => ['penjualan.lihat', 'pembayaran.lihat'],
            'rute' => 'penjualan.index',
            'langkah' => [
                'Buka **Transaksi → Penjualan**.',
                'Tekan ikon printer di baris penjualan yang berstatus **Lunas**, atau buka detailnya lalu tekan **Cetak struk** di kartu Pembayaran.',
                'Pilih printer dan ukuran kertasnya (58 mm, 80 mm, atau kertas biasa) di dialog cetak, lalu cetak.',
            ],
            'awas' => [
                'Tombolnya hanya muncul bila penjualan sudah lunas. Yang baru dibayar sebagian belum bisa dicetak.',
                'Penjualan ke mitra dibayar di **web teknisi**, jadi struknya tidak bisa dicetak di sini.',
            ],
            'kata_kunci' => 'cetak struk nota kwitansi print printer thermal lunas bukti',
        ],
        [
            'id' => 'kas-rekening',
            'kategori' => 'sistem',
            'judul' => 'Mengatur kas & rekening perusahaan',
            'ikon' => 'bx-credit-card',
            'ringkas' => 'Daftar pilihan kas dan rekening saat mencatat pembayaran.',
            'izin' => ['kas_rekening.kelola'],
            'rute' => 'kas-rekening.index',
            'langkah' => [
                'Buka **Master Data → Kas & Rekening**.',
                'Pilih **Rekening bank** atau **Kas tunai**, isi datanya, lalu tekan **Tambah**.',
                'Tidak dipakai lagi? Hilangkan centang **Aktif**, lalu tekan **Simpan**.',
            ],
            'awas' => [
                'Kas atau rekening yang sudah dipakai tidak bisa dihapus, dan bank serta nomornya tidak bisa diubah.',
            ],
            'kata_kunci' => 'rekening bank kas tunai brankas cash finance bri bca mandiri seabank',
        ],
        [
            'id' => 'integrasi-finance',
            'kategori' => 'sistem',
            'judul' => 'Membuat token untuk web finance',
            'ikon' => 'bx-link',
            'ringkas' => 'Izin baca data tagihan dan pembayaran milik gudang.',
            'untuk' => ['superadmin'],
            'rute' => 'integrasi-finance.index',
            'langkah' => [
                'Buka **Pengaturan → Integrasi Finance**.',
                'Isi nama dan, bila ada, IP server finance. Tekan **Buat token**.',
                'Salin tokennya saat itu juga dan simpan di server finance. Token tidak ditampilkan lagi.',
            ],
            'awas' => [
                'Token bocor atau tidak dipakai lagi? Tekan **Cabut**. Web finance langsung tidak bisa menarik data.',
            ],
            'kata_kunci' => 'token api finance integrasi cabut',
        ],
        // ───────────── Katalog online ─────────────
        [
            'id' => 'order-proses',
            'kategori' => 'katalog',
            'judul' => 'Memproses order dari katalog online',
            'ikon' => 'bx-cart',
            'ringkas' => 'Konfirmasi order → otomatis jadi penjualan.',
            'izin' => ['order.kelola'],
            'rute' => 'katalog-order.index',
            'langkah' => [
                'Buka **Transaksi → Katalog Online → Order Masuk**. Angka merah = order baru.',
                'Buka order. Periksa pembeli, barang, alamat, ongkir, dan bukti transfer.',
                'Pilih **Customer** yang ada, atau isi **Nama customer baru**.',
                'Tekan **Konfirmasi & catat penjualan**. Order menjadi penjualan biasa dan stok gudang berkurang.',
                'Setelah barang dikirim tekan **Tandai dikirim**, lalu **Selesai** saat sudah diterima.',
                'Order tamu: isi **Ongkir** bila kota pembeli belum ada di zona. Saat dana dari tamu masuk, tekan **Catat pembayaran** di kartu Pembayaran.',
            ],
            'tips' => [
                'Stok gudang kurang? Ubah jumlah barang sebelum konfirmasi (0 = barang dihapus dari order).',
                'Order baru yang tidak dikonfirmasi dalam beberapa hari dibatalkan otomatis.',
            ],
            'awas' => [
                'Ongkir hanya untuk order tamu dan tidak masuk ke total penjualan. Order mitra tanpa ongkir.',
                'Order yang sudah dikonfirmasi baru bisa **Batalkan** setelah penjualannya dihapus di menu Penjualan.',
            ],
            'kata_kunci' => 'order pesanan katalog olshop konfirmasi kirim selesai lunas ongkir bukti transfer batal',
        ],
        [
            'id' => 'order-lihat',
            'kategori' => 'katalog',
            'judul' => 'Memantau order katalog',
            'ikon' => 'bx-receipt',
            'ringkas' => 'Daftar order per status dan pencarian.',
            'izin' => ['order.lihat'],
            'rute' => 'katalog-order.index',
            'langkah' => [
                'Buka **Katalog Online → Order Masuk**.',
                'Pilih tab **Semua** atau salah satu tab status order.',
                'Cari dengan kode order, nama, perusahaan, atau No HP.',
                'Buka order untuk melihat detail dan bukti transfer.',
            ],
            'kata_kunci' => 'order pesanan status daftar katalog',
        ],
        [
            'id' => 'katalog-setting',
            'kategori' => 'katalog',
            'judul' => 'Mengatur katalog: ongkir, rekening, diskon mitra',
            'ikon' => 'bx-slider-alt',
            'ringkas' => 'Zona ongkir, kirim mandiri, info toko, harga mitra.',
            'izin' => ['katalog.atur'],
            'rute' => 'katalog-setting.index',
            'langkah' => [
                'Buka **Katalog Online → Setting Katalog**.',
                'Bagian **Info toko & notifikasi**: isi **Rekening transfer**, **No WhatsApp admin**, dan **Chat ID Telegram notifikasi order** (pisahkan dengan koma bila lebih dari satu). Tekan **Simpan**.',
                'Bagian **Zona ongkir**: isi **Kota / zona**, **Tarif kurir**, **Estimasi**, dan bila tim bisa mengantar sendiri centang **Kirim mandiri** dan isi **Tarif mandiri**. Tekan **Tambah**.',
                'Bagian diskon: isi **Diskon global mitra (%)**, atau atur **Diskon per mitra** untuk mitra tertentu. Tekan **Simpan diskon mitra**.',
            ],
            'tips' => [
                'Kota pembeli yang tidak ada di zona tetap bisa order; ongkir tamu diisi admin kemudian. Order mitra tanpa ongkir.',
                'Diskon per mitra lebih diutamakan daripada diskon global.',
            ],
            'kata_kunci' => 'ongkir zona kurir kirim mandiri rekening whatsapp wa diskon harga mitra setting katalog',
        ],
        [
            'id' => 'katalog-buka',
            'kategori' => 'katalog',
            'judul' => 'Membuka katalog seperti pembeli',
            'ikon' => 'bx-link-external',
            'ringkas' => 'Cek tampilan katalog yang dilihat pembeli.',
            'izin' => ['order.lihat', 'katalog.atur'],
            'rute' => 'katalog.index',
            'langkah' => [
                'Buka **Katalog Online → Buka Katalog**. Katalog terbuka di tab baru.',
                'Tamu melihat label stok (Tersedia / Stok terbatas / Habis). Mitra yang login melihat angka stok dan harga mitra.',
            ],
            'tips' => [
                'Stok katalog = stok gudang dikurangi order yang belum dikonfirmasi.',
            ],
            'kata_kunci' => 'katalog toko online publik preview',
        ],
        [
            'id' => 'mitra-belanja',
            'kategori' => 'katalog',
            'judul' => 'Belanja di katalog sebagai mitra',
            'ikon' => 'bx-shopping-bag',
            'ringkas' => 'Login katalog, keranjang, checkout, masuk tagihan bulanan.',
            'untuk' => ['mitra'],
            'rute' => 'katalog.masuk',
            'rute_publik' => true, // halaman publik: tautan boleh untuk semua
            'langkah' => [
                'Buka alamat Katalog Online, lalu pilih **Masuk mitra**.',
                'Login dengan **email atau No HP** dan password akun mitra (sama dengan portal mitra di web Teknisi).',
                'Cari barang, tekan **+** untuk menambah ke keranjang. Harga yang tampil sudah termasuk diskon mitra.',
                'Buka **Keranjang**, atur jumlah, lalu **Checkout**.',
                'Isi alamat dan pilih pengiriman (kurir, atau **Kirim mandiri tim Skytama** bila tersedia). Pembayaran otomatis **masuk tagihan bulanan**.',
                'Simpan kode order. Lihat semua pesanan Anda di **Order saya**.',
            ],
            'tips' => [
                'Setelah dikonfirmasi admin, order dicatat sebagai penjualan ke customer Anda dan ditagih lewat portal mitra web Teknisi.',
                'Bayar dan kirim bukti transfernya di portal mitra web Teknisi, bersama tagihan lainnya.',
            ],
            'awas' => [
                'Akun mitra hanya bisa login di Katalog Online, tidak di panel gudang.',
            ],
            'kata_kunci' => 'mitra belanja beli keranjang checkout bayar nanti order saya login katalog',
        ],
        [
            'id' => 'lacak-order',
            'kategori' => 'katalog',
            'judul' => 'Melacak order (pembeli tanpa akun)',
            'ikon' => 'bx-map-pin',
            'ringkas' => 'Cek status order dengan kode order + No HP.',
            'untuk' => ['mitra'],
            'rute' => 'katalog.lacak',
            'rute_publik' => true, // halaman publik: tautan boleh untuk semua
            'langkah' => [
                'Buka Katalog Online, pilih **Lacak order**.',
                'Isi **kode order** (contoh SKY-261217-AB12) dan **No HP** yang dipakai saat checkout.',
                'Halaman order menampilkan langkah status: Dipesan → Dikonfirmasi → Dikirim → Selesai.',
            ],
            'tips' => [
                'Bagikan langkah ini ke pembeli umum yang bertanya status pesanannya.',
            ],
            'kata_kunci' => 'lacak tracking status pesanan tamu kode order',
        ],

        // ───────────── Customer & supplier ─────────────
        [
            'id' => 'customer',
            'kategori' => 'master',
            'judul' => 'Mengelola customer',
            'ikon' => 'bx-group',
            'ringkas' => 'Tambah, ubah, arsipkan customer.',
            'izin' => ['customer.kelola'],
            'rute' => 'customer.index',
            'langkah' => [
                'Buka **Master Data → Customer**.',
                'Tekan **Tambah Customer**, isi datanya. Bila customer milik mitra, pilih **User Mitra**. Simpan.',
                'Untuk mengubah, pilih **Edit** di baris customer.',
                'Customer yang sudah tidak aktif: pilih **Arsipkan**. Customer arsip tidak muncul di pilihan gudang dan teknisi. Pilih **Aktifkan** untuk memulihkan.',
            ],
            'awas' => [
                '**Hapus permanen** hanya bisa untuk customer yang belum pernah dipakai di gudang maupun teknisi, dan butuh izin hapus customer. Lebih aman arsipkan.',
            ],
            'kata_kunci' => 'customer pelanggan pembeli arsip mitra hapus',
        ],
        [
            'id' => 'supplier',
            'kategori' => 'master',
            'judul' => 'Mengelola supplier',
            'ikon' => 'bx-store',
            'ringkas' => 'Daftar pemasok barang.',
            'izin' => ['supplier.kelola'],
            'rute' => 'supplier.index',
            'langkah' => [
                'Buka **Master Data → Supplier**.',
                'Tekan tombol tambah, isi nama dan kontak supplier, lalu simpan.',
                'Ubah atau hapus lewat tombol di baris supplier.',
            ],
            'tips' => [
                'Supplier juga bisa ditambah cepat dari form pembelian (pilih **Other**).',
            ],
            'kata_kunci' => 'supplier pemasok vendor toko',
        ],

        // ───────────── Pengaturan sistem ─────────────
        [
            'id' => 'akun-kelola',
            'kategori' => 'sistem',
            'judul' => 'Membuat & mengelola akun user',
            'ikon' => 'bx-user-plus',
            'ringkas' => 'Tambah akun, ubah role, dan arsipkan.',
            'izin' => ['user.kelola'],
            'rute' => 'users.index',
            'langkah' => [
                'Buka **Pengaturan → Daftar Akun**.',
                'Tekan tombol tambah. Isi **Nama**, **Email**, **No HP**, pilih **Role**, isi **Password** dan **Konfirmasi Password**, lalu **Simpan**.',
                'Untuk mengubah role user, pilih **Edit** di menu titik tiga.',
                'Saklar status: matikan untuk mengarsipkan akun. Akun arsip tidak bisa login di gudang, teknisi, maupun billing.',
                'Klik foto/nama untuk melihat profil singkat rekan.',
            ],
            'tips' => [
                'Role menentukan menu yang tampil. Izin tiap role diatur superadmin di **Hak Akses Role**.',
            ],
            'awas' => [
                'Hapus akun hanya untuk akun yang belum pernah dipakai, dan butuh izin hapus akun. Untuk karyawan yang keluar, cukup arsipkan.',
            ],
            'kata_kunci' => 'user akun karyawan pegawai role arsip daftar akun',
        ],
        [
            'id' => 'reset-password',
            'kategori' => 'sistem',
            'judul' => 'Mereset password user',
            'ikon' => 'bx-key',
            'ringkas' => 'Untuk user yang lupa password atau tidak bisa login.',
            'untuk' => ['superadmin'],
            'rute' => 'users.index',
            'langkah' => [
                'Pastikan dulu yang meminta benar pemilik akunnya.',
                'Buka **Pengaturan → Daftar Akun**. Mitra dan magang ada di tab masing-masing.',
                'Pilih **Reset password** di menu titik tiga, lalu tekan **Reset password**.',
                'Tekan **Salin** dan berikan password sementara itu langsung ke pemilik akun. Password ini tidak bisa ditampilkan lagi.',
                'Saat login ke web gudang, user diminta membuat password sendiri. Label **Password sementara** hilang setelah ia menggantinya.',
            ],
            'awas' => [
                'Password lama langsung tidak berlaku di web Gudang, Teknisi, dan Billing, dan user harus login ulang.',
                'Superadmin tidak bisa login? Jalankan **php artisan user:reset-password email-anda** di server.',
            ],
            'kata_kunci' => 'reset lupa password sandi tidak bisa login gagal masuk sementara',
        ],
        [
            'id' => 'hak-akses',
            'kategori' => 'sistem',
            'judul' => 'Mengatur hak akses tiap role',
            'ikon' => 'bx-key',
            'ringkas' => 'Centang menu yang boleh dibuka tiap role.',
            'untuk' => ['superadmin'],
            'rute' => 'hak-akses.index',
            'langkah' => [
                'Buka **Pengaturan → Hak Akses Role**.',
                'Tabel berisi izin per grup (baris) dan role (kolom).',
                'Centang izin yang boleh untuk role itu, hapus centang untuk mencabut.',
                'Tekan **Simpan Hak Akses**. Perubahan langsung berlaku, menu user ikut berubah.',
            ],
            'tips' => [
                'Superadmin selalu punya semua izin dan tidak bisa dicabut.',
                'Halaman Panduan ini ikut menyesuaikan: topik untuk sebuah role mengikuti centang di sini.',
            ],
            'awas' => [
                'Memberi satu izin saja ke role mitra atau magang membuat role itu bisa login panel gudang.',
                'Jangan cabut **Dashboard** dari admin: admin diarahkan ke Dashboard setelah login.',
            ],
            'kata_kunci' => 'hak akses izin permission role centang',
        ],
        [
            'id' => 'setting-bot',
            'kategori' => 'sistem',
            'judul' => 'Setting bot Telegram',
            'ikon' => 'bx-bot',
            'ringkas' => 'Token bot untuk semua notifikasi Telegram.',
            'izin_semua' => ['setting.bot', 'setting.kelola'],
            'rute' => 'setting.index',
            'langkah' => [
                'Buka **Pengaturan → Setting Bot**.',
                'Isi **TOKEN BOT** dari BotFather dan **Chat ID** tujuan.',
                'Tekan **Kirim** untuk menyimpan.',
            ],
            'awas' => [
                'Token bot bersifat rahasia. Jangan dibagikan di chat atau tangkapan layar.',
                'Token yang salah membuat notifikasi Telegram (gudang dan teknisi) berhenti.',
            ],
            'kata_kunci' => 'telegram bot token chat id setting notifikasi',
        ],
        [
            'id' => 'kesehatan-server',
            'kategori' => 'sistem',
            'judul' => 'Memeriksa kesehatan server',
            'ikon' => 'bx-pulse',
            'ringkas' => 'Cek PHP, paket, folder, database, dan scheduler.',
            'izin' => ['server.kesehatan'],
            'rute' => 'kesehatan-server.index',
            'langkah' => [
                'Buka **Pengaturan → Kesehatan Server**.',
                'Ringkasan di atas menghitung pemeriksaan **OK** (hijau), **perlu dicek** (kuning), dan **gagal** (merah).',
                'Untuk yang gagal, baca kolom **Yang perlu dilakukan**.',
                'Bila ada yang merah, kirim tangkapan layarnya ke pengelola server.',
            ],
            'tips' => [
                'Halaman ini hanya membaca, tidak mengubah apa pun.',
                'Scheduler yang mati membuat kunci aset bulanan dan pembatalan order otomatis tidak berjalan.',
            ],
            'kata_kunci' => 'server kesehatan php database scheduler cron health',
        ],

        // ───────────── Khusus role tanpa panel ─────────────
        [
            'id' => 'magang-info',
            'kategori' => 'mulai',
            'judul' => 'Akun magang: dipakai di mana?',
            'ikon' => 'bx-book-reader',
            'ringkas' => 'Login di web Teknisi, bukan panel gudang.',
            'untuk' => ['magang'],
            'langkah' => [
                'Akun magang dipakai untuk login di **web Teknisi** (laporan kerja, absensi).',
                'Bawaannya, akun magang **tidak** bisa masuk panel gudang.',
                'Profil, foto, dan password bisa diubah dari web Teknisi.',
            ],
            'tips' => [
                'Butuh akses gudang? Superadmin bisa memberi izin ke role magang di **Hak Akses Role**.',
            ],
            'kata_kunci' => 'magang intern teknisi',
        ],
    ],
];
