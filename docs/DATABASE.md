# Skema Database — Web Gudang

Skema akhir hasil menjalankan semua migrasi di [database/migrations](../database/migrations)
(MySQL/MariaDB via XAMPP). Kolom yang ditambahkan oleh migrasi `add_*`/`edit_*` sudah digabung.

## 1. Diagram relasi

```mermaid
erDiagram
    users ||--o{ penjualan : "mencatat (user_id)"
    users ||--o{ pembelian : "mencatat (user_id)"
    users ||--o{ customers : "akun mitra (mitra_id)"
    users ||--o{ absensi : "user_id"
    users ||--o{ personal_access_tokens : "tokenable"
    customers ||--o{ penjualan : "customer_id"
    supplier ||--o{ pembelian : "supplier_id"
    kategori ||--o{ barang : "kategori_id"
    barang ||--o{ galeri : "barang_id"
    barang ||--o{ penjualan_barang : "barang_id"
    barang ||--o{ pembelian_barang : "barang_id"
    penjualan ||--o{ penjualan_barang : "penjualan_id"
    pembelian ||--o{ pembelian_barang : "pembelian_id"
    absensi ||--o{ absensi_logs : "absensi_id"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string nohp
        string id_telegram
        string role "default staff"
        string status "default aktif"
        string photo
        string alamat
        date tanggal_lahir
        timestamp last_login_at
    }
    barang {
        bigint id PK
        string kode_barang UK
        bigint kategori_id FK
        string nama_barang
        text deskripsi
        decimal harga_beli
        decimal harga_jual
        decimal harga_lama
        int stok
        int terjual
        int stok_minimal
        int populer
        string status "aktif/arsip"
        bool retur
    }
    kategori {
        bigint id PK
        string nama_kategori
        string satuan
    }
    galeri {
        bigint id PK
        bigint barang_id FK
        string file_path
    }
    customers {
        bigint id PK
        string nama
        string hp
        bigint mitra_id FK
    }
    supplier {
        bigint id PK
        string nama
    }
    penjualan {
        bigint id PK
        bigint customer_id FK "nullable"
        bigint user_id FK
        date tanggal_penjualan
        decimal total_harga
        string kegiatan "nullable"
        bigint laporan_id "nullable"
    }
    penjualan_barang {
        bigint id PK
        bigint penjualan_id FK
        bigint barang_id FK
        int jumlah
        decimal harga_jual
    }
    pembelian {
        bigint id PK
        bigint supplier_id FK "nullable"
        bigint user_id FK
        date tanggal_pembelian
        decimal total_harga
        string kegiatan "nullable"
        bigint laporan_id "nullable"
    }
    pembelian_barang {
        bigint id PK
        bigint pembelian_id FK
        bigint barang_id FK
        int jumlah
        decimal harga_beli
    }
    absensi {
        bigint id PK
        bigint user_id FK
        date tanggal
        time jam_masuk
        time jam_pulang
        enum status
        enum platform
    }
    absensi_logs {
        bigint id PK
        bigint absensi_id FK
        enum action
    }
```

## 2. Tabel

Semua tabel memiliki `created_at` dan `updated_at` kecuali disebut lain.

### `users`
| Kolom | Tipe | Default/Null | Keterangan |
|---|---|---|---|
| id | bigint PK | | |
| name | varchar | NOT NULL | |
| email | varchar | unique | |
| email_verified_at | timestamp | null | |
| password | varchar | | hash bcrypt (cast `hashed`) |
| nohp | varchar | null | |
| id_telegram | varchar | null | chat ID untuk notifikasi |
| remember_token | varchar | null | |
| last_login_at | timestamp | null | lihat KNOWN_ISSUES (tidak terisi) |
| role | varchar | `staff` | `superadmin`, `admin`, `operator`, `staff`, `magang`, `mitra` |
| status | varchar | `aktif` | `aktif` / `arsip` |
| photo | varchar | null | path di disk `public` (`photos/…`) |
| alamat | varchar | null | |
| tanggal_lahir | date | null | |

### `barang`
| Kolom | Tipe | Default/Null | Keterangan |
|---|---|---|---|
| kode_barang | varchar | unique | `K-001`, `K-002`, … |
| kategori_id | FK kategori | null | `ON DELETE RESTRICT` |
| nama_barang | varchar | | unik (validasi), maks 32 |
| deskripsi | text | null | |
| harga_beli | decimal(15,0) | | harga modal terbaru |
| harga_jual | decimal(15,0) | | |
| harga_lama | decimal(15,0) | null | harga jual sebelum edit terakhir |
| stok | int | 0 | |
| terjual | int | 0 | |
| stok_minimal | int | 0 | |
| populer | int | 0 | counter kemunculan di transaksi keluar |
| status | varchar | `aktif` | `aktif` / `arsip` |
| retur | boolean | false | bisa dikembalikan |
| stok_rusak | int | 0 | v1.8: stok rusak (tidak dijual/dipakai); disembunyikan dari JSON |
| stok_second | int | 0 | v1.8: stok second (bekas layak pakai); disembunyikan dari JSON |
| harga_second | decimal(15,0) | null | v1.8: harga jual second; null = pakai `harga_jual`; disembunyikan dari JSON |

### `kategori`
`nama_kategori` (unik via validasi), `satuan` (null, mis. `pcs`, `meter`).

### `galeri`
`barang_id` (FK, `ON DELETE CASCADE`), `file_path` (path di disk `public`, folder `gambar_barang/`).

### `customers`
`nama` (unik via validasi), `hp` (null), `mitra_id` (FK `users.id`, null, `ON DELETE CASCADE`),
`status` (`aktif`/`arsip`, default `aktif`, index; v1.7 migrasi `2026_12_14_000001`).
Perhatian: FK `penjualan.customer_id` ber-`ON DELETE CASCADE` — menghapus customer ikut menghapus penjualannya tanpa
mengembalikan stok. Karena itu `customer.destroy` hanya menghapus customer yang belum dipakai (`App\Support\PemakaianCustomer`);
begitu juga `users.destroy` (`App\Support\PemakaianUser`), karena `penjualan.user_id`, `pembelian.user_id`,
`customers.mitra_id`, dan `absensi.user_id` juga `ON DELETE CASCADE`.

### `supplier`
`nama` (unik via validasi).

### `penjualan` (header barang keluar)
| Kolom | Keterangan |
|---|---|
| customer_id | FK `customers` (null untuk kegiatan teknisi), `ON DELETE CASCADE` |
| user_id | FK `users`, `ON DELETE CASCADE` |
| tanggal_penjualan | date |
| total_harga | decimal(15,0), null |
| kegiatan | varchar, null — null = penjualan ke customer |
| laporan_id | bigint, null — ID laporan dari aplikasi teknisi (tanpa FK, tanpa unique) |

### `penjualan_barang` (detail)
`penjualan_id` (FK cascade), `barang_id` (FK cascade), `jumlah`, `harga_jual` (harga satuan saat transaksi),
`kondisi` (v1.8, varchar(10) default `normal`: `normal`/`second`; disembunyikan dari JSON).

### `pembelian` (header barang masuk)
Sama dengan `penjualan` tetapi `supplier_id` (FK `supplier`, null, cascade) dan `tanggal_pembelian`.

### `pembelian_barang` (detail)
`pembelian_id` (FK cascade), `barang_id` (FK cascade), `jumlah`, `harga_beli`,
`kondisi` (v1.8, varchar(10) default `normal`: `normal`/`rusak`/`second`; disembunyikan dari JSON).

### `mutasi_stok` (v1.8)
Riwayat perpindahan stok antar kondisi dan barang hilang. Migrasi `2026_12_15_000001_add_kondisi_stok`.

| Kolom | Keterangan |
|---|---|
| barang_id | FK `barang`, `ON DELETE CASCADE` |
| jenis | `second_masuk`, `perbaikan`, `tandai_rusak`, `afkir`, `second_keluar`, `hilang` (`KondisiStok::JENIS`) |
| dari / ke | kondisi asal/tujuan `normal`/`second`/`rusak`; null = dari luar / keluar gudang |
| jumlah | int |
| harga_beli | decimal(15,0) default 0 — harga beli saat dicatat (nilai kerugian barang hilang) |
| user_id | FK `users`, null, `ON DELETE SET NULL` (pencatat) |
| tanggal | date; index (`jenis`, `tanggal`) |
| keterangan | text, null |

### `aset_bulanan` (v1.8.1)
Nilai aset gudang yang dikunci per bulan. Migrasi `2026_12_16_000001_create_aset_bulanan_table`. Ditulis hanya oleh
`AsetGudang::kunci()` (command `aset:kunci`); baris yang ada tidak pernah ditimpa.

| Kolom | Keterangan |
|---|---|
| periode | char(7) `YYYY-MM`, unique |
| total_aset / jumlah_stok / jumlah_barang | `Σ harga_beli × stok` (stok normal), unit stok normal, item barang aktif |
| total_second / jumlah_second | stok second barang aktif — info saja, tidak masuk aset |
| total_rusak / jumlah_rusak | `Σ harga_beli × stok_rusak` semua barang saat dikunci |
| total_hilang / jumlah_hilang | `Σ jumlah × harga_beli` mutasi `hilang` pada periode |
| dicatat_pada | waktu kunci; lebih dari tanggal 1 = server/scheduler mati saat pergantian bulan, angka stok = saat itu |

### `pengajuan_transaksi` (v1.13)
Pengajuan penjualan/pembelian operator. Migrasi `2026_12_21_000001_create_pengajuan_transaksi_table`. Sengaja terpisah
dari `penjualan`/`pembelian` supaya API, dashboard, dan aset tidak melihat transaksi yang belum disetujui.

| Kolom | Keterangan |
|---|---|
| jenis | `penjualan` / `pembelian` |
| user_id | FK `users` (pengaju), `ON DELETE CASCADE` |
| status | `menunggu` (default) / `disetujui` / `ditolak` / `dibatalkan` |
| data | JSON: `customer_id` atau `supplier_id`, `tanggal`, `barang[]` (`barang_id`, `jumlah`, + `kondisi` atau `harga_beli`) |
| total | decimal(15,0): perkiraan saat diajukan; diganti total sebenarnya saat disetujui |
| catatan, alasan_tolak | text, null |
| diproses_oleh | FK `users`, null, `SET NULL` (penyetuju/penolak) |
| diproses_pada | timestamp, null |
| transaksi_id | id `penjualan`/`pembelian` hasil persetujuan (tanpa FK) |

Index (`status`, `jenis`), (`user_id`, `status`).

### `kas_rekening` (v1.15)
Kas tunai dan rekening bank perusahaan. Migrasi `2026_12_23_000001_create_pembayaran_tables` (isi awal Cash Finance, Kas
Brankas). `nama`, `jenis` (`bank`/`tunai`), `nama_bank`, `kode_bank`, `nomor_rekening`, `atas_nama`, `aktif`, `urutan`.

### `pembayaran_transaksi` (v1.15)
Satu baris = satu kali uang berpindah. Tidak diedit dan tidak dihapus; salah catat → `status=dibatalkan`.
Tanpa FK cascade, jadi riwayat tetap ada walau transaksinya dihapus.

| Kolom | Keterangan |
|---|---|
| kunci_kirim | uuid unik per form (kirim dua kali = satu baris) |
| jenis_transaksi, transaksi_id | `penjualan`/`pembelian` + id; id null selama order katalog belum dikonfirmasi |
| katalog_order_id | order asal bila ada |
| arah, jenis | `masuk`/`keluar`; `bayar`/`pengembalian` |
| metode, kas_rekening_id | `tunai`/`transfer`; kas atau rekening kita |
| pihak_* | nama, bank, rekening, atas nama pembeli/supplier |
| waktu_bayar, nominal, nomor_referensi, bukti, catatan | bukti di disk `local`, folder `pembayaran_bukti` |
| label_transaksi, total_transaksi | salinan saat dicatat |
| status, dicatat_oleh, dibatalkan_oleh, dibatalkan_pada, alasan_batal | `sah`/`dibatalkan` |

Status bayar dihitung (`Support/Pembayaran`), tidak disimpan. Setting `pembayaran_mulai` = batas "tidak dicatat".

### `klien_finance`, `log_api_finance` (v1.15)
Token API finance (`token_hash` sha256, `ip_diizinkan`, `aktif`, `terakhir_dipakai`) dan catatan tiap tarikan.

### `reset_password` (v1.16.5)
Catatan reset password manual. Migrasi `2026_12_31_000001_create_reset_password_table`. `user_id` (FK users, cascade), `oleh` (FK users,
null = lewat perintah server), `direset_pada`, `diganti_pada` (null = masih memakai password sementara). Password tidak disimpan di sini.
Tabel terpisah supaya data user di respons API tidak berubah.

### `tema_pengguna` (v1.16)
Tema tampilan per user. Migrasi `2026_12_27_000001_create_tema_pengguna_table`. `user_id` (PK, FK users, cascade), `isi` (JSON
pilihan), `updated_at`. Tidak ada baris = tampilan bawaan. Hanya dibaca/ditulis `Support/Tema`.

### `katalog_ongkir_zona` (v1.9)
Zona ongkir katalog. Migrasi `2026_12_17_000001_create_katalog_tables`. `nama` (unik), `tarif` (kurir),
`estimasi`, `kirim_mandiri` (bool), `tarif_mandiri`, `aktif` (bool).

### `katalog_diskon_mitra` (v1.9)
`user_id` (FK users, unik, cascade), `diskon_persen` decimal(5,2). Tidak ada baris = ikut diskon global
`settings('katalog_diskon_mitra')`.

### `katalog_order` (v1.9)
| Kolom | Keterangan |
|---|---|
| kode | unik, `SKY-yymmdd-XXXX` |
| user_id | FK users (mitra), null = tamu, `SET NULL` |
| customer_id | FK customers, diisi saat konfirmasi, `SET NULL` |
| penjualan_id | FK penjualan hasil konfirmasi, `SET NULL` (hapus penjualan → null) |
| nama, perusahaan, hp, alamat | data pembeli (hp disimpan hanya angka, awalan 0) |
| zona_id, kota | FK zona (`SET NULL`) + salinan nama kota |
| pengiriman | `kurir` / `mandiri` / `konfirmasi` |
| ongkir | decimal, null = belum ditentukan admin; order mitra selalu 0 (v1.15) |
| subtotal, total_diskon, total | total = subtotal + ongkir |
| metode_bayar, status_bayar | `transfer`/`tempo`; `belum`/`lunas` |
| bukti_bayar | path disk `local` (privat) |
| catatan, catatan_admin | |
| status | `baru`/`dikonfirmasi`/`dikirim`/`selesai`/`batal` (index). Order `baru` = stok semu |
| diproses_oleh | FK users, `SET NULL` |
| dikonfirmasi_pada, dikirim_pada, selesai_pada, dibatalkan_pada | timestamp |
| ip | IP pembuat order |

Index tambahan: (`hp`, `kode`).

### `katalog_order_barang` (v1.9)
`order_id` (FK cascade), `barang_id` (FK barang, `SET NULL`), `nama_barang`, `satuan` (salinan), `jumlah`,
`harga_normal` (harga jual saat order), `diskon_persen`, `harga_satuan` (setelah diskon), `subtotal`.

Settings (`qcod/laravel-settings`, v1.9): `katalog_rekening`, `katalog_wa`, `katalog_chat_id`, `katalog_diskon_mitra`.

### `absensi`
| Kolom | Keterangan |
|---|---|
| user_id | FK `users` |
| tanggal | date; **unique (`user_id`, `tanggal`)** — satu absensi per user per hari |
| jam_masuk, jam_pulang | time, null |
| lat_/lng_masuk, lat_/lng_pulang | decimal(10,7), null |
| foto_masuk, foto_pulang | varchar, null |
| status | enum `hadir`, `izin`, `sakit`, `alpha` (default `hadir`) |
| keterangan | text, null |
| device_id | varchar, null |
| platform | enum `web`, `android` (default `web`) |

### `absensi_logs` (audit)
`absensi_id` (FK), `action` enum `masuk`/`pulang`, `lat`, `lng`, `foto`, `ip_address`, `user_agent`.

> Tabel absensi dan model `Absensi`/`AbsensiLog` sudah ada, tetapi belum ada controller atau rute yang
> memakainya (disiapkan untuk fitur berikutnya).

### `permissions` (v1.7)
Katalog izin halaman web gudang. Diisi migration `2026_12_13_000002_create_permissions_tables` dari
`HakAksesGudang::IZIN`; sinkron ulang dengan `php artisan db:seed --class=PermissionSeeder`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| kode | varchar(64) unique | mis. `barang.lihat` |
| nama | varchar(191) | keterangan untuk panel |
| grup | varchar(50) | pengelompokan di panel |
| urutan | smallint | urutan tampil |

### `role_permissions` (v1.7)
Izin yang dimiliki tiap role (`users.role`). `superadmin` tidak disimpan (selalu semua izin).

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| role | varchar(30), index | `admin`, `operator`, `staff`, `mitra`, `magang` |
| permission_id | FK → permissions.id, cascade delete | |
| | unique (`role`, `permission_id`) | |

Isi awal = akses lama: `admin` 14 izin panel, `staff` `beranda.staff`, role lain kosong. Total 19 izin;
`user.hapus`, `customer.hapus`, `transaksi.hapus_semua`, `setting.bot` tidak diberikan ke role mana pun
(dulu khusus superadmin). Detail:
[HAK_AKSES.md](HAK_AKSES.md). Tabel ini hanya dibaca web gudang; API tidak memakainya.

### `pesan_percakapan` (v1.10)
Satu baris per pasangan user (pesan pribadi). `user_satu_id < user_dua_id`, unique (`user_satu_id`, `user_dua_id`),
index `user_dua_id`; `terakhir_at` = waktu pesan terakhir (urutan daftar). FK users cascade delete.

### `pesan` (v1.10)
| Kolom | Tipe | Keterangan |
|---|---|---|
| percakapan_id | FK → pesan_percakapan, cascade | |
| pengirim_id | FK → users, cascade | |
| isi | text | **terenkripsi** (cast `encrypted`, APP_KEY); jangan dibaca/diubah lewat SQL |
| dibaca_at | timestamp null | dibaca lawan bicara |

Index (`percakapan_id`, `id`), (`percakapan_id`, `pengirim_id`, `dibaca_at`). Lihat batasan enkripsi di
[CHANGES_v1.10.md](CHANGES_v1.10.md).

### `komentar` (v1.10)
Diskusi pada data. `komentar_type` = alias morphMap (`barang`, `penjualan`, `pembelian`, `pengajuan` — v1.14), `komentar_id` = id data; `user_id` penulis; `isi` text
(tidak dienkripsi); `deleted_at` (soft delete). Index (`komentar_type`, `komentar_id`, `created_at`).

### `komentar_mention` (v1.10)
`komentar_id` (FK cascade), `user_id` (FK cascade), `created_at`; unique (`komentar_id`, `user_id`), index `user_id`.

### `notifications` (v1.10)
Tabel bawaan Laravel (uuid, `type`, `notifiable_*`, `data` JSON, `read_at`). Dipakai lonceng panel
(`Notifications\KomentarBaru`); `data`: `jenis` (`mention`/`komentar`), `judul`, `isi`, `url` (path relatif), `label`,
`komentar_id`, `aktor_id`, `aktor_nama`.

### Tabel bawaan Laravel/paket
`password_reset_tokens`, `password_resets`, `failed_jobs`, `personal_access_tokens` (token Sanctum;
kolom `name` = nama aplikasi dari `/api/auth/login`), dan tabel `settings` dari `qcod/laravel-settings`
(menyimpan `token_bot` dll.).

## 3. Index tambahan (v1.7)

Migrasi `2026_12_13_000001_add_performance_indexes` (hanya menambah index):

| Tabel | Index | Dipakai oleh |
|---|---|---|
| penjualan | `laporan_id` | `get-penjualan/{laporan_id}`, `penjualan-destroy` |
| penjualan | `tanggal_penjualan` | daftar penjualan/barang keluar, dashboard |
| pembelian | `laporan_id` | `get-pembelian/{laporan_id}`, `pembelian-destroy` |
| pembelian | `tanggal_pembelian` | daftar pembelian/barang masuk, dashboard |
| barang | `status` | filter aktif/arsip, API barang |
| users | `role, status` | `get-teknisi`, `get-helper`, `get-user-admin`, daftar user |

Migrasi `2026_12_29_000001_add_index_pencarian` (v1.16.3, hanya menambah index): `total_harga` dan `kegiatan` di `penjualan` dan
`pembelian`, dipakai pencarian global (`Support/Pencarian`).

## 4. Model Eloquent

| Model | Tabel | Relasi |
|---|---|---|
| `User` | users | `absensi()` hasMany; trait `HasApiTokens` (Sanctum) |
| `Barang` | barang | `kategori()` belongsTo, `galeri()` hasMany, `penjualans()` / `pembelians()` belongsToMany lewat tabel detail |
| `Kategori` | kategori | `barang()` hasMany |
| `Galeri` | galeri | – |
| `Customer` | customers | `user()` belongsTo lewat `mitra_id` (diperbaiki v1.7) |
| `Supplier` | supplier | – |
| `Penjualan` | penjualan | `penjualanBarang()` hasMany, `customer()`, `user()` belongsTo |
| `PenjualanBarang` | penjualan_barang | `barang()` belongsTo |
| `Pembelian` | pembelian | `pembelianBarang()` hasMany, `supplier()`, `user()` belongsTo |
| `PembelianBarang` | pembelian_barang | `barang()` belongsTo |
| `MutasiStok` | mutasi_stok | `barang()`, `user()` belongsTo (v1.8) |
| `AsetBulanan` | aset_bulanan | — (v1.8.1) |
| `KatalogOrder` | katalog_order | barang (hasMany KatalogOrderBarang), user, customer, penjualan, zona, pemroses (v1.9) |
| `KatalogOrderBarang` | katalog_order_barang | order, barang (v1.9) |
| `PengajuanTransaksi` | pengajuan_transaksi | user (pengaju), pemroses; cast `data` array (v1.13) |
| `KasRekening`, `PembayaranTransaksi`, `KlienFinance` | kas_rekening, pembayaran_transaksi, klien_finance | `pembayaran()`; `rekening`, `pencatat`, `pembatal` (v1.15) |
| `KatalogOngkirZona` | katalog_ongkir_zona | scope `aktif()` (v1.9) |
| `KatalogDiskonMitra` | katalog_diskon_mitra | user (v1.9) |
| `Absensi` | absensi | `user()` belongsTo, `logs()` hasMany |
| `AbsensiLog` | absensi_logs | `absensi()` belongsTo |
| `PesanPercakapan` | pesan_percakapan | `userSatu()`, `userDua()`, `pesan()`; scope `milik($userId)` (v1.10) |
| `Pesan` | pesan | `percakapan()`, `pengirim()`; `isi` cast `encrypted` (v1.10) |
| `Komentar` | komentar | `subjek()` morphTo, `user()`, `mention()` belongsToMany (v1.10). `Barang::komentar()` morphMany; v1.14 juga `Penjualan`, `Pembelian`, `PengajuanTransaksi` (+ `labelDiskusi()`) |

## 5. Seeder

[database/seeders](../database/seeders): `DatabaseSeeder`, `UserAdminSeeder` (akun admin awal),
`BarangSeeder` (data contoh), `PermissionSeeder` (v1.7, sinkron katalog izin; aman diulang, tidak menimpa
pengaturan superadmin). Lihat isi file untuk kredensial awal dan **ganti password** setelah
instalasi di server produksi.
