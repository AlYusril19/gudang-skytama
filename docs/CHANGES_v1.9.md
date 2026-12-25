# Perubahan v1.9 — Katalog online B2B (keranjang, order, ongkir, kirim mandiri)

> Dokumen riwayat: permintaan, keputusan owner, desain, dan hasil uji. Peta file: [CODE_MAP.md](CODE_MAP.md),
> rute: [WEB_ROUTES.md §7](WEB_ROUTES.md#7-katalog-online-v19), tabel: [DATABASE.md](DATABASE.md), izin: [HAK_AKSES.md](HAK_AKSES.md).

## A. Permintaan owner

Halaman katalog barang dengan domain sendiri, keranjang, order masuk ke panel admin, ongkir, pilihan
kirim mandiri tim Skytama. Sederhana seperti olshop umum, untuk B2B. Pembeli boleh login (mitra) atau
beli tanpa daftar; halaman publik.

## B. Keputusan owner (2026-12-14)

| No | Pertanyaan | Keputusan |
|---|---|---|
| 1 | Domain | App Laravel yang sama, `Route::domain(env('KATALOG_DOMAIN'))`, sesi login terpisah |
| 2 | Stok saat order | Order baru menahan **stok semu** (info untuk pembeli lain). Tampilan tetap mengikuti stok admin. Dua pembeli yang stoknya tidak cukup untuk keduanya: yang kedua ditolak |
| 3 | Harga mitra | Potongan khusus mitra: global atau per mitra. Bawaan 0% = harga jual |
| 4 | API kurir | Ditunda. Ongkir manual per zona + kirim mandiri |
| 5 | Pembayaran | Transfer manual. Mitra boleh bayar nanti: order dicatat sebagai penjualan ke customer mitra (fitur lama), lalu ditagih di web teknisi seperti biasa |
| 6–9 | Checkout tamu, login mitra, menu admin, Telegram | Sesuai usulan |

## C. Desain

**Lokasi.** `KATALOG_DOMAIN` diisi → katalog di `/` domain itu. Kosong → `APP_URL/katalog`
(`KATALOG_PREFIX`). Rute di `routes/katalog.php`, dimuat paling awal dari `web.php` supaya rute ber-domain
menang atas `/` (form login panel).

**Login mitra.** Guard baru `katalog` (`config/auth.php`), provider `users` yang sama. Hanya role `mitra`
berstatus aktif (email atau No HP + password). Login di katalog tidak membuka panel (guard `web` tidak
tersentuh). Akun mitra yang diarsipkan langsung dikeluarkan (`Katalog::mitra()`).

**Keranjang.** Disimpan di session (tamu bisa), harga & stok dihitung ulang dari DB setiap tampil.

**Stok semu.** `tersedia = stok gudang − Σ jumlah di order berstatus baru` (`Katalog::dipesan()`).
- Checkout mengunci baris barang (`lockForUpdate`, urut id), baru membaca stok semu. Pembeli kedua
  menunggu kunci, lalu melihat pesanan pertama → ditolak dengan pesan "tinggal N / baru saja habis".
- Stok gudang tetap acuan. Penjualan panel/teknisi mengurangi stok → angka katalog ikut turun.
- Order lepas dari stok semu saat dikonfirmasi (stok gudang dipotong) atau dibatalkan.
- Tamu melihat label (Tersedia / Stok terbatas / Habis); mitra melihat angka.

**Harga.** `Katalog::diskonUntuk()`: tamu 0; mitra → baris `katalog_diskon_mitra`, bila tidak ada →
`settings('katalog_diskon_mitra')`. Harga disalin ke `katalog_order_barang` saat order.

**Ongkir.** Zona (`katalog_ongkir_zona`): tarif kurir, estimasi, kirim mandiri (ya/tidak) + tarif mandiri.
Kota tidak terdaftar → `pengiriman = konfirmasi`, `ongkir = null`, admin mengisi nanti.

**Konfirmasi admin** (`KatalogOrderController@konfirmasi` → `Katalog::catatPenjualan`). Dalam satu
transaksi: kunci order + barang, cek stok gudang, buat `penjualan` (user = admin, customer dipilih/dibuat,
tanggal hari ini) + `penjualan_barang` (harga = harga order setelah diskon, kondisi normal), stok berkurang,
`terjual`/`populer` bertambah — sama dengan `PenjualanController@store`. Admin boleh mengubah jumlah
(0 = dihapus) bila stok gudang kurang. Customer baru dari order mitra langsung diberi `mitra_id`.

**Batal.** Status baru → langsung. Sudah dikonfirmasi → hapus dulu penjualannya di menu Penjualan
(stok kembali; FK `penjualan_id` jadi null), baru order bisa dibatalkan.

**Anti-spam.** Honeypot `website`, limiter bernama (`RouteServiceProvider`): checkout 5/10 menit/IP,
keranjang 60/menit, lacak 10/menit, bukti 10/10 menit, login 10/menit. Kode order acak
(`SKY-yymmdd-XXXX`); halaman order hanya terbuka untuk sesi pembuat, pelacak (kode + HP), atau mitra pemilik.
Bukti transfer disimpan di disk `local` (privat), dibuka admin lewat `katalog-order.bukti`.

**Notifikasi.** `Katalog::kabariAdmin()` ke `settings('katalog_chat_id')` (boleh beberapa, koma) memakai
token bot yang ada; gagal kirim tidak menggagalkan order.

## D. Dampak ke teknisi / billing

Tidak ada perubahan API. Order mitra yang dikonfirmasi menjadi penjualan biasa ke customer mitra, jadi
muncul di `GET /api/get-penjualan-mitra/{customer_id}` dan tagihan portal mitra teknisi tanpa perubahan kode.

**Catatan:** ongkir **tidak** masuk `penjualan.total_harga` (penjualan hanya berisi barang). Ongkir order
mitra bayar-nanti **ditagih manual** (keputusan owner 2026-12-14; lihat [KNOWN_ISSUES](KNOWN_ISSUES.md) B25).
**Sejak v1.15:** ongkir mitra dinonaktifkan ([RANCANGAN_PEMBAYARAN.md §15](RANCANGAN_PEMBAYARAN.md#15-ongkir-mitra-nonaktif)).

## E. Hasil uji (clone `gudang_skytama_by_claude`, server :8097, 2026-12-14)

- Tamu: katalog/detail 200, tambah keranjang, checkout zona (ongkir 15.000), kode order, lacak kode + HP
  (format HP beda tetap cocok), HP salah ditolak, order tidak bisa dibuka sesi lain.
- Stok semu: pembeli kedua dibatasi jumlahnya; dua checkout atas sisa stok → tepat satu sukses;
  barang tampil Habis; batal order → stok semu lepas.
- Honeypot dibuang; tamu tidak bisa memilih bayar nanti.
- Mitra: login via No HP, admin ditolak login katalog, sesi katalog tidak membuka panel, harga global 10%
  lalu per mitra 15% (131.750 dari 155.000), kirim mandiri gratis, bayar nanti, Order saya.
- Admin: daftar & tab status, konfirmasi → penjualan (stok 6 → 4, harga diskon), konfirmasi ganda ditolak,
  batal setelah konfirmasi ditolak, kirim → selesai; stok gudang kurang → ditolak, jumlah diubah 4 → 3 OK;
  ubah ongkir & lunas; upload bukti (png) & lihat bukti (tidak publik); setting zona tambah/hapus, diskon mitra.
- Customer baru dari order mitra ber-`mitra_id` mitra itu.
- Semua data uji dihapus dan stok/terjual/populer dikembalikan; token uji dihapus.
- 168 respons `GET /api/*` (6 jenis akun + akun arsip + tanpa token) identik sebelum/sesudah, kecuali jam di `/api/ping`.
- `php artisan test` lolos; `:8000/api/ping`, `:8000/login`, `:8080/login`, `:8081/login` → 200.

## E2. Pembatalan otomatis (B26, 2026-12-14)

Order `baru` yang tidak dikonfirmasi admin dalam `KATALOG_BATAL_HARI` hari (bawaan 3) dibatalkan otomatis oleh
`katalog:batal-kedaluwarsa` (jadwal tiap jam), sehingga stok semunya lepas. Order yang sudah dikonfirmasi tidak
disentuh. Pembeli melihat batas waktunya di halaman order. Uji di clone: order 4 hari → batal, 1 hari → tetap,
dikonfirmasi 5 hari → tetap, `--hari=0` → nonaktif.

## E3. Tampilan mobile-first (2026-12-15)

Pembeli B2B kebanyakan membuka katalog dari HP, jadi `layouts/katalog.blade.php` dirombak:
- HP (<768px): header = merek + kotak cari (sticky); navigasi utama pindah ke bar bawah (`.kt-navbawah`).
  Halaman detail, keranjang, dan checkout punya bar aksi tetap di atas navigasi bawah (`.kt-aksi`,
  `@section('kelasBody', 'kt-ada-aksi')` menambah ruang bawah).
- Stepper jumlah `.kt-qty` (tombol `data-langkah`; `data-kirim="1"` = kirim form, dipakai di keranjang).
- Kartu barang: foto `object-fit: contain`, nama 2 baris, lampu stok `.kt-led-*`, tombol + ke keranjang.
- Halaman order: langkah status Dipesan → Dikonfirmasi → Dikirim → Selesai.
- Warna katalog (teal/navy) dan font Plus Jakarta Sans (Google Fonts) hanya berlaku di layout katalog;
  panel admin tidak berubah. Input 16px di HP supaya iOS tidak zoom.
- Ikon `bx-cart-add` tidak ada di Boxicons versi ini (tombol lama tampil tanpa ikon), diganti `bx-plus`/`bx-cart`.
- Logika, rute, dan nama field form tidak berubah.

## F. Deploy

1. `php artisan migrate` (2 migration `2026_12_17_*`), `php artisan db:seed --class=PermissionSeeder`.
2. `.env`: `KATALOG_DOMAIN=katalog.domain-anda` (opsional), `KATALOG_NAMA`, `KATALOG_BATAL_HARI` (bawaan 3). Arahkan DNS + virtual host domain
   itu ke folder `public` yang sama. Bila `SESSION_DOMAIN` diisi domain induk (`.skytama.id`), cookie sesi
   terbagi antar subdomain — biarkan kosong supaya sesi katalog & panel terpisah.
3. `php artisan config:clear` / `route:clear` bila memakai cache. Pastikan cron `php artisan schedule:run` tiap menit
   aktif — pembatalan otomatis order `baru` (`katalog:batal-kedaluwarsa`) berjalan tiap jam lewat scheduler.
4. Isi menu **Katalog Online → Setting Katalog**: rekening, No WA, chat ID Telegram, zona ongkir, diskon mitra.

Rollback: `php artisan migrate:rollback --step=2` menghapus 4 tabel katalog dan 3 izin (data order ikut hilang).
