# Rancangan: Pembayaran di Web Gudang

Status: **disetujui owner dan selesai dikerjakan 2026-12-23** (v1.15.0, diuji di DB clone, belum di-deploy).
Kontrak API: [API-FINANCE-V1.md](API-FINANCE-V1.md). Hal yang ditambahkan saat pengerjaan ada di §12.

## 1. Tujuan

Web finance akan mencatat uang masuk/keluar dari gudang, teknisi, dan billing. Gudang belum menyimpan cara bayar,
rekening, waktu, nomor referensi, bukti, dan pencatat pembayaran. Data itu dicatat di gudang sekali saja, lalu
ditarik finance lewat API.

Tidak termasuk: membuat web finance, mengubah teknisi atau billing, saldo kas, dan pencocokan mutasi bank.

## 2. Keputusan owner (2026-12-23)

1. Semua yang berkaitan dengan teknisi ditagih dan dibayar di teknisi, termasuk semua penjualan barang ke mitra
   dari panel maupun katalog.
2. Gudang hanya mengolah tagihan dan pembayaran miliknya sendiri, dan hanya itu yang diberikan ke finance.
3. Pilihan "transfer" di katalog dihapus untuk mitra. Order mitra selalu masuk tagihan teknisi.

Rancangan lengkap di bawah disetujui owner pada hari yang sama.

## 3. Pilihan cara membangun

| Pilihan | Akibat |
|---|---|
| Kolom pembayaran di `penjualan`/`pembelian` | Cepat, tetapi hanya satu kali bayar dan koreksi menimpa data lama. Kolom baru juga ikut terkirim di API lama kecuali disembunyikan |
| **Tabel pembayaran terpisah (dipilih)** | Bisa dicicil, riwayat utuh, API lama tidak tersentuh |
| Pembayaran diketik di finance | Data diketik dua kali. Sudah ditolak owner |

## 4. Transaksi mana milik siapa

| Transaksi | Pemilik tagihan |
|---|---|
| Punya `laporan_id` atau `kegiatan` | Teknisi |
| Penjualan ke customer yang terhubung ke akun mitra (`customers.mitra_id` terisi) | Teknisi |
| Penjualan panel ke customer non-mitra | Gudang |
| Order katalog tamu | Gudang |
| Pembelian dari supplier (`supplier_id` terisi, tanpa `kegiatan`) | Gudang |

- Aturan ini ditulis di satu tempat dan dipakai panel, katalog, dan API finance.
- Jangan memakai `customer_id` saja: sebagian transaksi laporan teknisi juga punya customer.
- Transaksi milik teknisi menampilkan "Ditagih lewat web teknisi", tanpa form bayar. Server juga menolaknya.
- Penjualan yang sudah punya pembayaran di gudang tetap milik gudang, walau customernya kemudian menjadi mitra.
  Panel memberi peringatan saat customer seperti itu dihubungkan ke akun mitra, karena penjualannya bisa ikut
  tertarik ke invoice teknisi.
- Customer non-mitra jangan dibuatkan invoice barang di teknisi. API customer mengirim semua customer, jadi teknisi
  secara teknis masih bisa melakukannya. Pencegahannya: field `ditagih_gudang` (§14 G1).

## 5. Data baru

### `kas_rekening`: tempat uang perusahaan

`nama`, `jenis` (`bank`/`tunai`), `nama_bank`, `kode_bank`, `nomor_rekening`, `atas_nama`, `aktif`, `urutan`.

- Isi awal: **Cash Finance** dan **Kas Brankas** (tunai). BRI, BCA, Mandiri, dan Seabank diisi superadmin karena
  nomor rekeningnya tidak ada di kode.
- ShopeePay tidak dimasukkan. Itu khusus mini teller.
- Yang sudah dipakai tidak bisa dihapus dan nomornya terkunci. Bisa dinonaktifkan.
- Finance memetakan daftar ini ke daftar rekening teknisi dan billing lewat kode bank dan nomor rekening.

### `pembayaran_transaksi`: satu baris = satu kali uang berpindah

| Kolom | Isi |
|---|---|
| `jenis_transaksi`, `transaksi_id` | `penjualan`/`pembelian` + id; id kosong selama order katalog belum dikonfirmasi |
| `katalog_order_id` | Order asal, bila ada |
| `arah` | `masuk` / `keluar` |
| `jenis` | `bayar` / `pengembalian` (refund) |
| `metode` | `tunai` / `transfer` |
| `kas_rekening_id` | Rekening atau kas perusahaan yang menerima/mengeluarkan uang |
| `pihak_nama`, `pihak_bank`, `pihak_rekening`, `pihak_atas_nama` | Rekening lawan: pembeli atau supplier |
| `waktu_bayar`, `nominal`, `nomor_referensi`, `bukti`, `catatan` | Bukti di disk `local` (privat) |
| `label_transaksi`, `total_transaksi` | Salinan, supaya tetap terbaca bila transaksinya dihapus |
| `dicatat_oleh`, `created_at`, `updated_at` | Pencatat dan waktu |
| `status`, `dibatalkan_oleh`, `dibatalkan_pada`, `alasan_batal` | `sah` / `dibatalkan` |

- Tidak ada FK `CASCADE` ke transaksi atau user, supaya riwayat tidak ikut terhapus.
- Wajib: metode, kas/rekening, waktu, nominal. Untuk transfer, bukti atau nomor referensi wajib salah satu.
- Metode tunai hanya boleh memilih kas tunai; transfer hanya boleh memilih rekening bank.

Tabel `penjualan`, `pembelian`, dan `katalog_order` tidak diubah.

## 6. Status bayar

`dibayar = pembayaran sah − pengembalian sah`

| Status | Syarat |
|---|---|
| Belum | dibayar = 0 |
| Sebagian | dibayar kurang dari nilai tagihan |
| Lunas | dibayar = nilai tagihan |
| Lebih bayar | dibayar lebih dari nilai tagihan (lihat §12) |
| Tidak dicatat | Transaksi sebelum fitur dipasang dan belum punya pembayaran |

- Nilai tagihan = `total_harga`. Untuk order katalog tamu ditambah ongkir, karena ongkir tidak ada di `total_harga`.
- Status dihitung, tidak disimpan. Tanggal mulai disimpan di setting saat migration.
- Pembayaran yang membuat total melebihi tagihan ditolak. Baris transaksi dikunci supaya dua admin tidak mencatat ganda.
- Transaksi lama boleh dilengkapi pembayarannya bila datanya masih ada.
- Halaman baru **Tagihan Gudang**: daftar belum lunas ke customer (piutang) dan ke supplier (hutang). Tidak ada
  jatuh tempo pada tahap ini.

## 7. Alur

**Penjualan non-mitra dan pembelian.** Form simpan tidak berubah. Setelah tersimpan, admin mencatat pembayaran dari
halaman detail. Boleh lebih dari sekali.

**Pengajuan operator.** Tidak berubah. Pembayaran dicatat admin setelah pengajuan disetujui dan menjadi transaksi.

**Katalog, mitra.** Hanya "Masuk tagihan bulanan" (`tempo`). Kiriman `transfer` dari mitra ditolak server.
Order mitra lama yang memilih transfer tidak diubah otomatis. Halaman Tagihan Gudang menampilkan daftarnya untuk
diperiksa admin. Order mitra tanpa ongkir (§15).

**Katalog, tamu.**
- Tamu tetap transfer dan mengunggah bukti. Bukti itu belum dianggap uang masuk.
- Admin memeriksa, lalu mencatat pembayaran. Bukti dari tamu bisa langsung dipakai.
- Pilihan "Belum/Lunas" manual hilang. `status_bayar` mengikuti pembayaran, supaya halaman order tetap benar.
- Saat order dikonfirmasi, baris pembayaran yang sama dihubungkan ke penjualan. Tidak dibuat baris kedua.
- Order tamu yang sudah dibayar tidak bisa dikonfirmasi ke customer mitra.
- Pembatalan otomatis melewati order yang sudah punya pembayaran sah.
- Bila jumlah barang dikurangi saat konfirmasi sehingga pembayaran berlebih, panel meminta pengembalian dicatat.

**Salah input.** Pembayaran dibatalkan dengan alasan, lalu dicatat ulang. Tidak ada edit atau hapus.

**Uang benar-benar dikembalikan.** Dicatat sebagai pengembalian, bukan pembatalan, karena uangnya sempat masuk lalu
keluar. Pengembalian tidak boleh melebihi yang sudah dibayar.

**Hapus atau ubah transaksi.**
- Penjualan/pembelian baru bisa dihapus bila `dibayar = 0`. Riwayat pembayarannya tetap ada.
- Order katalog juga baru bisa dibatalkan bila `dibayar = 0`.
- Pembelian tidak bisa diubah menjadi lebih kecil dari yang sudah dibayar.
- Hapus dari API teknisi tidak terpengaruh, karena transaksi laporan tidak punya pembayaran di gudang.

## 8. Hak akses

| Izin baru | Guna | Bawaan |
|---|---|---|
| `pembayaran.lihat` | Lihat pembayaran, bukti, dan Tagihan Gudang | admin |
| `pembayaran.catat` | Catat pembayaran dan pengembalian | admin |
| `pembayaran.batal` | Batalkan pembayaran | superadmin saja |
| `kas_rekening.kelola` | Atur rekening dan kas | superadmin saja |

Superadmin bisa mengubahnya di Hak Akses Role. Operator tidak mendapat izin ini.

## 9. API untuk finance

Hanya baca, di `/api/finance/v1`, mengikuti API finance teknisi supaya finance memakai cara tarik yang sama.

| Endpoint | Isi |
|---|---|
| `GET /tagihan/penjualan`, `GET /tagihan/pembelian` | Transaksi milik gudang, dengan total, dibayar, sisa, dan status |
| `GET /uang-masuk` | Pembayaran customer dan pengembalian dari supplier |
| `GET /uang-keluar` | Pembayaran ke supplier dan pengembalian ke customer |
| `GET /rekening` | Daftar kas dan rekening |
| `GET /uang-masuk/{id}`, `GET /uang-keluar/{id}` | Detail + tautan bukti yang berlaku 10 menit |

- Token khusus dibuat superadmin, bisa dicabut dan dibatasi IP. Ini terpisah dari login user
  `application=finance`, yang tetap dipakai untuk masuk ke web finance.
- Transaksi milik teknisi tidak pernah dikirim. Pembayaran yang dibatalkan tetap dikirim dengan status `dibatalkan`.
- Paginasi `kursor`, serta filter `dari`, `sampai`, dan `diubah_sejak`.
- Transaksi "tidak dicatat" dikirim dengan status itu, tanpa dianggap piutang.

## 10. Dampak ke web lain

- **Teknisi:** kode dan format API tidak berubah. Order katalog mitra semuanya menjadi tagihan teknisi.
- **Billing:** tidak ada.
- Semua respons `GET /api/*` lama harus identik sebelum dan sesudah.

## 11. Tahap pengerjaan

1. Rekening, pembayaran, pembatalan, pengembalian, dan status untuk penjualan non-mitra dan pembelian.
2. Katalog: mitra hanya tagihan bulanan, pembayaran order tamu.
3. Halaman Tagihan Gudang, izin, dan topik Panduan.
4. API finance dan halaman tokennya.

Tiap tahap diuji di DB clone. Yang wajib diuji: cicilan, dua admin mencatat bersamaan, kelebihan bayar, batal,
pengembalian, hapus transaksi, transaksi mitra/laporan ditolak, order tamu tidak tercatat dua kali, bukti tidak bisa
dibuka tanpa izin, dan perbandingan respons API lama. Docs ikut diperbarui. Commit hanya bila owner meminta.

## 12. Tambahan saat pengerjaan

- Status `lebih_bayar`: uang diterima melebihi tagihan karena jumlah barang atau ongkir turun setelah dibayar. Pengembalian dicatat
  di kartu pembayaran.
- `GET /tagihan/{jenis}/aktif`: daftar id, supaya finance tahu transaksi yang dihapus atau pindah ke teknisi.
- Supplier tidak bisa dihapus bila pembeliannya sudah punya pembayaran, karena pembeliannya ikut terhapus.
- `kunci_kirim` (uuid per form): form yang terkirim dua kali hanya tercatat sekali.

## 13. Urutan deploy

1. Backup database.
2. `php artisan migrate`, lalu `php artisan db:seed --class=PermissionSeeder`. Waktu migration = tanggal mulai: transaksi
   sebelumnya berstatus "tidak dicatat".
3. Superadmin mengisi rekening BRI, BCA, Mandiri, dan Seabank di **Kas & Rekening**.
4. Order mitra lama dengan transfer: menurut owner tidak ada (2026-12-23), jadi tidak perlu tindakan. Bila ternyata ada, daftarnya
   muncul sendiri di **Tagihan Gudang**.
5. Bila server memakai proxy HTTPS, isi `Middleware/TrustProxies`. Tanpa itu API finance menjawab `403`.
6. Pastikan `TEKNISI_DB_*` terisi (menu Kesehatan Server). Tanpa itu penjualan mitra tidak bisa dihapus dari panel.
7. Token finance dibuat setelah web finance siap. Sebaiknya finance menarik data asli setelah pekerjaan wajib di teknisi (T1–T4)
   terpasang.

## 14. Sisa pekerjaan untuk menunjang finance

Selesai semua per 2026-12-25; belum dipasang di production. Rincian G3–G5: `finance-by-claude/docs/USULAN-GUDANG.md`. Pasangannya di teknisi: `teknisi-by-claude/docs/KEBUTUHAN-WEB-FINANCE.md` (T…).

| No | Prioritas | Pekerjaan | Alasan | Terkait |
|---|---|---|---|---|
| G1 | ✅ | Field `ditagih_gudang` di `GET /api/get-penjualan-mitra/{id}`. Selesai 2026-12-24, teknisi sudah melewati penjualan bertanda itu | Customer yang sudah membayar di gudang lalu menjadi mitra tetap milik gudang, tetapi teknisi tidak tahu dan bisa menagihnya lagi | T4 tahap B, B28 |
| G2 | ✅ | Ongkir order mitra | Selesai 2026-12-24: dinonaktifkan, jadi tidak ada yang perlu dikirim ke teknisi atau finance (§15) | B25 |
| G3 | ✅ | Penjualan yang masih ada di tagihan teknisi tidak bisa dihapus dari panel (`Support/PemakaianPenjualan`) | Tagihan teknisi memuat barang yang sudah tidak ada di gudang | T8, B30 |
| G4 | ✅ | `GET /ringkasan` dan perintah `finance:cek` | Finance bisa mencocokkan total per periode, seperti di teknisi/billing | T7 |
| G5 | ✅ | `PemakaianUser` ikut memeriksa pencatat dan pembatal pembayaran, serta pembuat dan pencabut token finance | Nama pencatat hilang dari riwayat bila akunnya dihapus | B31 |

- G3, bila DB teknisi tidak bisa dibaca (pilihan A dari usulan): penjualan yang bisa ditagih teknisi (ada customer, bukan kegiatan, bukan
  tagihan gudang) ditolak; penjualan milik gudang dan barang keluar biasa tetap bisa dihapus. `POST /api/penjualan-destroy` tidak ikut diperiksa.
- `perlu_dicek` seperti di billing belum dibutuhkan: kas/rekening dan cara bayar sudah wajib diisi di gudang.

G1 diizinkan owner 2026-12-24 dengan syarat data lama tidak terganggu: tanpa migration, hanya membaca. Boleh dipasang lebih dulu dari teknisi atau sebaliknya.

## 15. Ongkir mitra (nonaktif)

**Keputusan owner 2026-12-24:** pada kenyataannya ongkir mitra tidak ada, jadi dinonaktifkan khusus mitra. Ongkir tamu tidak berubah.

Yang berlaku sekarang:
- Checkout mitra menyimpan `ongkir = 0` dan tidak menampilkan ongkir. Kota dan cara kirim tetap dipilih dan disimpan.
- Panel order mitra tidak punya isian ongkir. Kiriman langsung diabaikan server.
- Saat konfirmasi, ongkir menjadi 0 untuk order mitra dan untuk order tamu yang dicatat ke customer mitra.
- Order mitra lama yang sudah dikonfirmasi tidak diubah. Bila ongkirnya lebih dari 0, nilainya dan pengingat tagih manual tetap tampil.
- Zona ongkir di Setting Katalog tetap ada dan hanya dipakai untuk tamu.

Letak aturannya: `KatalogOrder::pakaiOngkir()` (tampilan), `OrderPembeliController@simpan`, `KatalogOrderController@konfirmasi` dan `@update`,
`katalog/checkout.blade.php`. Test: `PembayaranGudangTest::test_mitra_tanpa_ongkir_tamu_tetap`.

### Bila nanti ongkir mitra dibutuhkan

Jangan hanya menampilkan lagi isiannya. Penjualan hanya berisi barang, jadi ongkir akan kembali tidak tertagih. Tiga bagian dikerjakan bersama:

1. **Gudang:** kembalikan perhitungan ongkir mitra di letak yang disebut di atas. Tambahkan field `ongkir` di
   `GET /api/get-penjualan-mitra/{id}`, diambil dari `katalog_order.ongkir` lewat `penjualan_id`, `0` bila bukan dari katalog. `total_harga` jangan diubah
   supaya laporan penjualan dan tagihan lama tetap sama. Perubahan respons ini **perlu izin owner** (CLAUDE.md §2).
2. **Teknisi:** baris "Ongkir" di invoice, nilainya disalin saat invoice dibuat, satu kali per penjualan, dan ikut total tagihan.
3. **Finance:** ongkir diterima dari API teknisi sebagai bagian invoice. Gudang tetap tidak mengirimnya, supaya tidak tercatat dua kali.

Pasang teknisi lebih dulu, baru gudang mulai mengisi ongkir mitra. Dengan urutan ini tidak ada ongkir yang terlewat ditagih.
Putuskan juga saat itu: tarif zona yang sama dengan tamu atau tarif khusus mitra.
