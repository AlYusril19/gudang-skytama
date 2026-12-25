# Dokumentasi REST API — Web Gudang

Dokumen ini menjelaskan semua endpoint di [routes/api.php](../routes/api.php) beserta perilakunya
berdasarkan kode controller saat ini (versi `Beta-v1.7.0`). Ringkasan perubahan v1.7 dan usulan yang
menunggu persetujuan ada di [CHANGES_v1.7.md](CHANGES_v1.7.md). Semua contoh adalah ilustrasi;
nilai ID, token, dan tanggal hanya contoh.

> API ini terutama dipakai oleh **aplikasi teknisi** (web/mobile) untuk login, membaca data barang,
> mencatat barang keluar (penjualan/pemakaian) dan barang masuk (pembelian/pengembalian) dari laporan
> kerja teknisi, serta mengirim notifikasi Telegram.

---

## Daftar isi

1. [Konvensi umum](#1-konvensi-umum)
2. [Autentikasi](#2-autentikasi)
3. [Ringkasan endpoint](#3-ringkasan-endpoint)
4. [Auth](#4-auth)
5. [Barang](#5-barang)
6. [Customer](#6-customer)
7. [User](#7-user)
8. [Penjualan (barang keluar)](#8-penjualan-barang-keluar)
9. [Pembelian (barang masuk)](#9-pembelian-barang-masuk)
10. [Telegram](#10-telegram)
11. [Format error](#11-format-error)
12. [Objek data](#12-objek-data)
13. [Contoh alur integrasi aplikasi teknisi](#13-contoh-alur-integrasi-aplikasi-teknisi)
14. [API tambahan v1.7](#14-api-tambahan-v17)
15. [Kondisi barang (v1.8)](#15-kondisi-barang-v18)

---

## 1. Konvensi umum

| Hal | Nilai |
|---|---|
| Base URL | `{APP_URL}/api` — prefix `api` dipasang oleh [RouteServiceProvider](../app/Providers/RouteServiceProvider.php) |
| Format | JSON (`Content-Type: application/json`), kecuali upload foto (`multipart/form-data`) |
| Header wajib | `Accept: application/json` — tanpa header ini, error validasi dan 401 dikembalikan sebagai **redirect HTML**, bukan JSON |
| Rate limit | 60 request / menit, per user (jika sudah login) atau per IP (`throttle:api`) |
| CORS | `api/*` mengizinkan semua origin (`allowed_origins: ['*']`, lihat [config/cors.php](../config/cors.php)) |
| Middleware grup `api` | `ThrottleRequests:api`, `SubstituteBindings` (tanpa session, tanpa CSRF) |
| Mata uang | Rupiah, disimpan sebagai `decimal(15,0)` — JSON mengembalikannya sebagai **string** (mis. `"150000"`) |
| Tanggal | `tanggal_penjualan` / `tanggal_pembelian` bertipe `date` (`YYYY-MM-DD`); timestamp `created_at`/`updated_at` dalam ISO-8601 UTC |

Ketika rate limit terlampaui server membalas `429 Too Many Requests` dengan header
`Retry-After`, `X-RateLimit-Limit`, dan `X-RateLimit-Remaining`.

---

## 2. Autentikasi

API memakai **Laravel Sanctum** (personal access token). Alurnya:

1. Panggil `POST /api/auth/login` (disarankan) atau `POST /api/login` (lama).
2. Simpan `token` dari respons.
3. Kirim pada setiap request terproteksi:

```http
Authorization: Bearer 12|xYzAbC...
Accept: application/json
```

Catatan penting:

- Token tidak punya masa berlaku tetap (`expiration => null`), tetapi token yang **tidak dipakai lebih dari
  60 hari** dihapus oleh `php artisan token:prune-idle` (terjadwal harian, `SANCTUM_PRUNE_IDLE_DAYS`). Token juga
  hilang saat logout, atau saat login ulang di `/api/auth/login` dengan nama aplikasi yang sama.
  Web teknisi mencabut token sesinya saat logout (sejak teknisi Beta 1.9.9.20).
- **Akun tidak aktif** (status selain `aktif`, mis. `arsip`) ditolak di semua endpoint ber-token dengan
  `401 {"success": false, "message": "Akun tidak aktif."}` — termasuk token lama dan token baru dari
  `POST /api/login` (v1). Pengecualian: `POST /api/auth/logout` tetap bisa dipakai untuk mencabut token.
- **Akun ber-role `mitra`** tidak boleh mengubah stok: `POST /api/penjualan`, `penjualan-destroy`, `pembelian`,
  `pembelian-destroy` membalas `403 {"success": false, "status": "error", "message": "Akun mitra tidak diizinkan
  mengubah data gudang."}`. Endpoint baca (`get-*`), `send-message`/`send-photo`, dan `user/update` tetap boleh
  karena dipakai portal mitra di web teknisi. Role lain (`admin`, `superadmin`, `operator`, `staff`, `magang`)
  tidak dibatasi, karena role efektif di web teknisi bisa berbeda dari role gudang (mis. `magang` yang menjadi
  admin magang di teknisi tetap harus bisa Accept laporan).
- `POST /api/auth/login` menolak user yang `status`-nya bukan `aktif`; `POST /api/login` (lama) tetap memberi token
  (perilaku lama yang dibaca teknisi), tetapi token itu langsung ditolak 401 bila akunnya tidak aktif.

---

## 3. Ringkasan endpoint

Kolom **Auth**: `—` = publik, `Bearer` = butuh token Sanctum.

| # | Method | Endpoint | Auth | Controller@method | Fungsi singkat |
|---|---|---|---|---|---|
| 1 | POST | `/api/auth/login` | — | `LoginApiController@authLogin` | Login v2, token per aplikasi |
| 2 | GET | `/api/auth/me` | Bearer | `LoginApiController@me` | Profil user dari token |
| 3 | POST | `/api/auth/logout` | Bearer | `LoginApiController@logoutApi` | Cabut token yang sedang dipakai |
| 4 | POST | `/api/login` | — | `LoginController@apiLogin` | Login lama (v1) |
| 5 | GET | `/api/user` | Bearer | closure | User mentah dari token |
| 6 | GET | `/api/get-barang` | Bearer | `BarangController@getBarangs` | Barang non-arsip + kategori + galeri |
| 7 | GET | `/api/get-barang-global` | Bearer | `BarangController@getBarangsGlobal` | Semua barang termasuk arsip |
| 8 | GET | `/api/get-barang-kembali` | Bearer | `BarangController@getBarangsKembali` | Barang yang bisa diretur |
| 9 | GET | `/api/public-barang` | — | `BarangController@getBarangsPublic` | Katalog publik (diurutkan populer) |
| 10 | GET | `/api/get-customer` | Bearer | `CustomerController@getCustomers` | Semua customer |
| 11 | GET | `/api/get-user-admin` | Bearer | `UserController@apiUserAdmin` | User role admin/superadmin |
| 12 | GET | `/api/get-user/{id}` | Bearer | `UserController@apiUser` | Detail user by ID |
| 13 | GET | `/api/get-username/{name}` | Bearer | `UserController@apiUsername` | Cari user by nama persis |
| 14 | GET | `/api/get-teknisi/{id}` | Bearer | `UserController@apiTeknisi` | Teknisi (staff) aktif selain `{id}` |
| 15 | GET | `/api/get-helper/{id}` | Bearer | `UserController@apiHelper` | Helper (magang) aktif selain `{id}` |
| 16 | PUT | `/api/user/update` | Bearer | `UserController@apiUserUpdate` | Update biodata/password sendiri |
| 17 | PUT | `/api/user/profile-update` | Bearer | `UserController@apiUserProfilUpdate` | Upload foto profil |
| 18 | POST | `/api/penjualan` | Bearer | `PenjualanController@storeApi` | Catat barang keluar |
| 19 | POST | `/api/penjualan-destroy` | Bearer | `PenjualanController@destroyApi` | Batalkan barang keluar by `laporan_id` |
| 20 | GET | `/api/get-penjualan/{laporan_id}` | Bearer | `PenjualanController@getPenjualanApi` | Penjualan by `laporan_id` |
| 21 | GET | `/api/get-penjualan-by-id/{id}` | Bearer | `PenjualanController@getPenjualanApiById` | Penjualan by ID |
| 22 | GET | `/api/get-penjualan-mitra/{customer_id}` | Bearer | `PenjualanController@getPenjualanMitraApi` | Penjualan customer per bulan |
| 23 | POST | `/api/pembelian` | Bearer | `PembelianController@storeApi` | Catat barang masuk |
| 24 | POST | `/api/pembelian-destroy` | Bearer | `PembelianController@destroyApi` | Batalkan barang masuk by `laporan_id` |
| 25 | GET | `/api/get-pembelian/{laporan_id}` | Bearer | `PembelianController@getPembelianApi` | Pembelian by `laporan_id` |
| 26 | POST | `/api/send-message` | Bearer | `SendMessageTelegram@sendMessageApi` | Kirim pesan Telegram |
| 27 | POST | `/api/send-photo` | Bearer | `SendMessageTelegram@sendPhotoApi` | Kirim foto Telegram (path gambar di server) |
| 28 | GET | `/api/get-barang/{id}` | Bearer | `BarangController@getBarangById` | **Baru v1.7** — satu barang |
| 29 | GET | `/api/get-stok-minim` | Bearer | `BarangController@getStokMinim` | **Baru v1.7** — barang stok minim |
| 30 | GET | `/api/get-kategori` | Bearer | `KategoriController@getKategoris` | **Baru v1.7** — daftar kategori |
| 31 | GET | `/api/get-supplier` | Bearer | `SupplierController@getSuppliers` | **Baru v1.7** — daftar supplier |
| 32 | GET | `/api/get-penjualan-by-ids?ids=` | Bearer | `PenjualanController@getPenjualanApiByIds` | **Baru v1.7** — banyak penjualan sekaligus |
| 33 | GET | `/api/ping` | — | closure | **Baru v1.7** — cek koneksi |
| 34 | GET | `/api/get-barang-second` | Bearer | `BarangController@getBarangsSecondApi` | **Baru v1.8** — barang yang punya stok second ([§15](#15-kondisi-barang-v18)) |
| 35 | GET | `/api/get-user-mitra` | Bearer | `UserController@apiUserMitra` | **Baru v1.9.2** — semua akun role mitra ([§7.8](#78-get-apiget-user-mitra-v192)); token mitra → 403 |
| 36 | GET | `/api/finance/v1/*` | Token finance | `Api\FinanceController` | **Baru v1.15** — tagihan & pembayaran milik gudang, hanya baca. Kontrak: [API-FINANCE-V1.md](API-FINANCE-V1.md). Token Sanctum tidak berlaku di sini |

Sejak v1.8, `POST /api/penjualan` dan `POST /api/pembelian` menerima field opsional `barang.*.kondisi`
(lihat [§15](#15-kondisi-barang-v18)). Kiriman tanpa kondisi berperilaku persis seperti sebelumnya.

Ada juga satu endpoint JSON yang didaftarkan di **web.php** (bukan api.php) — lihat
[WEB_ROUTES.md](WEB_ROUTES.md#4-endpoint-json-di-webphp): `GET /api/barangs` (sejak v1.7 butuh login web gudang atau token; katalog publik memakai `/api/public-barang`).

---

## 4. Auth

### 4.1 `POST /api/auth/login`

Login v2 untuk semua aplikasi (pengganti API teknisi). Membuat token Sanctum yang **diberi nama sesuai
aplikasi**; token lama dengan nama aplikasi yang sama dihapus, jadi satu user hanya punya satu token aktif
per aplikasi.

**Body**

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `email` | string | ya | format email |
| `password` | string | ya | |
| `application` | string | tidak | maks 50. Nilai sah: `billing`, `finance`, `teknisi`, `gudang`, `mobile`, `general`. Nilai lain/tidak diisi → `general` |

```http
POST /api/auth/login
Content-Type: application/json
Accept: application/json

{
  "email": "teknisi@example.com",
  "password": "rahasia123",
  "application": "teknisi"
}
```

**200 OK**

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "15|Qm9...",
    "user": {
      "id": 7,
      "name": "Budi",
      "email": "teknisi@example.com",
      "role": "staff",
      "status": "aktif",
      "photo": "photos/abc.jpg",
      "nohp": "08123456789",
      "id_telegram": "123456789",
      "alamat": "Jl. Mawar 1",
      "tanggal_lahir": "1995-04-01"
    }
  }
}
```

**Error**

| Status | Kondisi | Body |
|---|---|---|
| 401 | email/password salah | `{"success": false, "message": "Email atau password salah."}` |
| 403 | `status` user ≠ `aktif` (case-insensitive) | `{"success": false, "message": "User tidak aktif."}` |
| 422 | validasi gagal | format validasi Laravel (lihat [§11](#11-format-error)) |

> Setiap login berhasil mengisi `users.last_login_at` (sejak v1.7; sebelumnya tidak tersimpan).

> **Token per aplikasi.** Login hanya menghapus token lama dengan nama aplikasi yang sama. Contoh: login
> `finance` tidak mencabut token `billing`, `teknisi`, `gudang`, `mobile`, atau `general` milik user itu.
> `POST /api/auth/logout` hanya mencabut token yang sedang dipakai.
>
> `finance` ditambahkan sejak v1.8.2 untuk aplikasi Finance. Identifier lama tidak berubah, dan format
> respons sama untuk semua aplikasi.

### 4.2 `GET /api/auth/me`

Mengembalikan profil user pemilik token.

**200 OK**

```json
{
  "success": true,
  "data": {
    "id": 7,
    "name": "Budi",
    "username": null,
    "email": "teknisi@example.com",
    "role": "staff",
    "photo": "photos/abc.jpg",
    "status": "aktif",
    "nohp": "08123456789",
    "id_telegram": "123456789"
  }
}
```

`username` selalu `null` karena tabel `users` tidak memiliki kolom `username`.

**401** bila token tidak valid: `{"message": "Unauthenticated."}`.

### 4.3 `POST /api/auth/logout`

Menghapus token yang sedang dipakai (token lain milik user yang sama tetap berlaku).

**200** `{"success": true, "message": "Logout berhasil."}` — setelah ini token tersebut mendapat 401.

> Sebelum v1.7 rute ini salah menunjuk method dan selalu 500. Billing sudah memanggil endpoint ini saat
> logout, jadi sejak v1.7 token billing benar-benar dicabut di gudang. Web teknisi juga memanggilnya saat
> logout / sesi berakhir. Endpoint ini tidak memeriksa status akun, jadi akun yang baru dinonaktifkan tetap
> bisa mencabut tokennya.

### 4.4 `POST /api/login` (v1, lama)

Login lama untuk aplikasi teknisi. Tidak memeriksa status user dan tidak menghapus token lama
(setiap login membuat token baru bernama `API Token`). Respons sengaja tidak diubah karena teknisi membaca
`user.status` sendiri; token milik akun tidak aktif langsung ditolak 401 di endpoint lain (lihat §2).

**Body**: `email` (wajib, email), `password` (wajib).

**200 OK**

```json
{
  "message": "Login successful",
  "token": "16|Zx...",
  "user": { "id": 7, "name": "Budi", "email": "...", "role": "staff", "status": "aktif", "...": "..." }
}
```

`user` berisi seluruh kolom tabel `users` kecuali `password` dan `remember_token`.

**401**: `{"message": "Invalid credentials."}`

### 4.5 `GET /api/user`

Mengembalikan objek user mentah (semua kolom kecuali `password`, `remember_token`) dari token.

---

## 5. Barang

Semua endpoint barang mendukung query string berikut kecuali disebut lain:

| Query | Default | Keterangan |
|---|---|---|
| `order_by` | `nama_barang` | Nama kolom untuk pengurutan (mis. `stok`, `harga_jual`, `created_at`) |
| `direction` | `asc` | `asc` atau `desc` |
| `search` | – | Filter `nama_barang LIKE %search%` |

> `order_by` yang diizinkan: `nama_barang`, `kode_barang`, `stok`, `terjual`, `harga_jual`, `harga_beli`,
> `populer`, `stok_minimal`, `status`, `created_at`, `updated_at`, `id`. Nilai lain diabaikan (memakai
> `nama_barang`); `direction` selain `desc` dianggap `asc`. Sebelum v1.7 kolom tidak valid menghasilkan 500.

### 5.1 `GET /api/get-barang`

Barang dengan `status != "arsip"`, dengan relasi `kategori` dan `galeri`.

```http
GET /api/get-barang?search=kabel&order_by=stok&direction=desc
Authorization: Bearer <token>
Accept: application/json
```

**200 OK** — array [Barang](#121-barang) dengan relasi:

```json
[
  {
    "id": 3,
    "kode_barang": "K-003",
    "kategori_id": 1,
    "nama_barang": "Kabel UTP Cat6",
    "deskripsi": "Per meter",
    "harga_beli": "3000",
    "harga_jual": "4500",
    "harga_lama": "4200",
    "stok": 120,
    "terjual": 340,
    "stok_minimal": 50,
    "populer": 28,
    "status": "aktif",
    "retur": 1,
    "created_at": "2024-09-03T10:00:00.000000Z",
    "updated_at": "2025-08-05T12:00:00.000000Z",
    "kategori": { "id": 1, "nama_kategori": "Kabel", "satuan": "meter", "created_at": "...", "updated_at": "..." },
    "galeri": [ { "id": 9, "barang_id": 3, "file_path": "gambar_barang/xyz.jpg", "created_at": "...", "updated_at": "..." } ]
  }
]
```

`galeri[].file_path` relatif terhadap disk `public`; URL penuh: `{APP_URL}/storage/{file_path}`
(memerlukan `php artisan storage:link`).

### 5.2 `GET /api/get-barang-global`

Sama seperti 5.1 tetapi **termasuk barang berstatus `arsip`**.

### 5.3 `GET /api/get-barang-kembali`

Barang yang ditandai dapat dikembalikan/diretur (`retur = 1`) dan `status != 'arsip'`.
Hanya mendukung `order_by` dan `direction` (tidak ada `search`), dan **tanpa** relasi `kategori`/`galeri`.

### 5.4 `GET /api/public-barang` (publik)

Katalog publik tanpa token. Barang non-arsip diurutkan `populer DESC` lalu `order_by`/`direction`.
Respons sudah diringkas (tanpa `harga_beli`, `kode_barang`, `stok_minimal`):

```json
[
  {
    "id": 3,
    "kategori": "Kabel",
    "nama_barang": "Kabel UTP Cat6",
    "stok": 120,
    "terjual": 340,
    "harga_jual": "4500",
    "harga_lama": "4200",
    "deskripsi": "Per meter",
    "created_at": "...",
    "updated_at": "...",
    "galeri": [ { "id": 9, "barang_id": 3, "file_path": "gambar_barang/xyz.jpg", "created_at": "...", "updated_at": "..." } ]
  }
]
```

`harga_lama` adalah harga jual sebelum perubahan terakhir di form edit barang — bisa dipakai untuk
menampilkan harga coret.

---

## 6. Customer

### 6.1 `GET /api/get-customer`

Semua customer, **termasuk yang diarsipkan** (tanpa filter/paginasi), supaya riwayat lama tetap bisa
menampilkan nama customer.

```json
[
  { "id": 1, "nama": "PT Maju", "hp": "0812...", "mitra_id": 12, "status": "aktif", "created_at": "...", "updated_at": "..." }
]
```

`mitra_id` adalah ID user ber-role `mitra` yang menjadi akun login customer tersebut (boleh `null`).

`status` (field tambahan sejak v1.7, migrasi `2026_12_14_000001`): `aktif` atau `arsip`. Klien yang menampilkan
**pilihan** customer (select) sebaiknya menyembunyikan `arsip`, kecuali nilai yang sedang terpilih. Field tidak ada
pada gudang lama → anggap `aktif`. Di teknisi: helper `pelangganDipilih()`.

---

## 7. User

Semua objek user di bagian ini adalah baris tabel `users` tanpa `password` dan `remember_token`
(lihat [§12.4](#124-user)).

### 7.1 `GET /api/get-user-admin`

User dengan role `admin` atau `superadmin` (berguna untuk menentukan penerima notifikasi Telegram).

### 7.2 `GET /api/get-user/{id}`

Detail satu user. **404** bila tidak ditemukan (`findOrFail`).

### 7.3 `GET /api/get-username/{name}`

User pertama yang `name`-nya **sama persis** dengan `{name}` (URL-encode spasi: `Budi%20Santoso`).
Bila tidak ada, respons `200` dengan body kosong / `null`.

### 7.4 `GET /api/get-teknisi/{id}`

User role `staff` dengan `status = aktif`, **kecuali** user `{id}`. Dipakai untuk memilih rekan teknisi
(biasanya `{id}` = ID user yang sedang login).

### 7.5 `GET /api/get-helper/{id}`

Sama seperti 7.4 untuk role `magang` (helper).

### 7.6 `PUT /api/user/update`

Update biodata **user pemilik token** (bukan user lain). Hanya field yang dikirim yang diubah.

| Field | Tipe | Aturan |
|---|---|---|
| `name` | string | nullable, maks 64 |
| `nohp` | string | nullable, maks 13 |
| `id_telegram` | string | nullable, maks 15 |
| `alamat` | string | nullable, maks 255 |
| `tanggal_lahir` | date | nullable, `YYYY-MM-DD` |
| `password` | string | nullable, min 8, **wajib disertai** `password_confirmation` yang sama |

```json
{
  "nohp": "08123456789",
  "id_telegram": "123456789",
  "password": "passwordbaru",
  "password_confirmation": "passwordbaru"
}
```

**200**: `{"message": "Profile updated successfully!"}`
**422**: validasi gagal.

> Mengirim `"name": null` secara eksplisit akan mencoba menyimpan `null` ke kolom `name` yang NOT NULL
> sehingga gagal (500). Jangan kirim field yang tidak ingin diubah.

### 7.7 `PUT /api/user/profile-update`

Upload foto profil user pemilik token. Body `multipart/form-data`:

| Field | Aturan |
|---|---|
| `photo` | nullable, image (`jpeg,png,jpg,gif,svg`), maks 2 MB |

> PHP tidak mem-parsing `multipart/form-data` pada request `PUT`. Kirim sebagai **`POST`** dengan field
> tambahan `_method=PUT` (method spoofing Laravel) agar file terbaca.

```bash
curl -X POST "$APP_URL/api/user/profile-update" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -F "_method=PUT" -F "photo=@foto.jpg"
```

Foto lama dihapus dari disk, foto baru disimpan di `storage/app/public/photos/`.

**200**

```json
{ "message": "Foto profil berhasil diperbarui!", "photo_url": "/storage/photos/abc123.jpg" }
```

### 7.8 `GET /api/get-user-mitra` (v1.9.2)

Semua user role `mitra` (aktif **dan** nonaktif), urut nama. Tiap objek sama dengan `get-user/{id}`.
Middleware `bukan.mitra`: token akun mitra → **403**.

Gunanya: teknisi & billing hanya menyalin user ke tabel `users` lokal saat user login. Dengan endpoint ini
admin mereka bisa memilih/mengelola mitra yang **belum pernah login** (teknisi: booking atas nama mitra,
halaman Role; billing: tautan akun di Mitra Reseller). Pemakai menyaring `status` sendiri.

---

## 8. Penjualan (barang keluar)

Tabel `penjualan` menampung dua jenis transaksi:

| Jenis | `customer_id` | `kegiatan` | Sumber | Tampil di web |
|---|---|---|---|---|
| Penjualan ke customer | terisi | `null` | form web admin, atau API dengan `customer_id` | menu *Penjualan* |
| Barang keluar dari kegiatan teknisi | `null` | mis. `pemasangan`, `perbaikan`, `mitra`, … | API teknisi | menu *Barang Keluar* |

`laporan_id` adalah ID laporan kerja di aplikasi teknisi dan dipakai sebagai kunci untuk membaca dan
membatalkan transaksi dari API.

### 8.1 `POST /api/penjualan`

Mencatat barang keluar dan **mengurangi stok** dalam satu transaksi database.

**Body**

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `user_id` | int | ya | harus ada di `users.id` (teknisi pencatat) |
| `kegiatan` | string | ya | jenis kegiatan; nilai `mitra` memengaruhi harga (lihat bawah) |
| `tanggal_penjualan` | date | ya | `YYYY-MM-DD` |
| `laporan_id` | int | ya | ID laporan di aplikasi teknisi |
| `customer_id` | int | tidak | ID customer (boleh `null`) |
| `barang` | array | ya | minimal 1 item |
| `barang.*.id` | int | ya | harus ada di `barang.id` |
| `barang.*.jumlah` | int | ya | ≥ 1 |
| `barang.*.kondisi` | string | tidak | **v1.8**: `normal` (bawaan) atau `second` — lihat [§15](#15-kondisi-barang-v18) |

```json
{
  "user_id": 7,
  "kegiatan": "pemasangan",
  "tanggal_penjualan": "2026-12-13",
  "laporan_id": 5512,
  "customer_id": null,
  "barang": [
    { "id": 3, "jumlah": 25 },
    { "id": 8, "jumlah": 1 }
  ]
}
```

**Proses** untuk setiap item:

1. Cek stok; bila `stok < jumlah` → respons **400** (lihat catatan atomisitas di bawah).
2. Tentukan harga detail: `kegiatan == "mitra"` → `harga_jual`; selain itu → `harga_beli` (harga modal).
3. Buat baris `penjualan_barang` (`jumlah`, `harga_jual` = harga dari langkah 2).
4. `barang.stok -= jumlah`, `barang.terjual += jumlah`, `barang.populer += 1`.
5. `total_harga += barang.harga_jual × jumlah` — **selalu memakai harga jual**, walaupun harga detail
   memakai harga beli untuk kegiatan non-mitra.

**201 Created**

```json
{
  "status": "success",
  "message": "Penjualan berhasil disimpan.",
  "data": {
    "id": 210,
    "user_id": 7,
    "kegiatan": "pemasangan",
    "customer_id": null,
    "tanggal_penjualan": "2026-12-13",
    "laporan_id": 5512,
    "total_harga": 262500,
    "created_at": "...",
    "updated_at": "..."
  }
}
```

**Error**

| Status | Kondisi | Body |
|---|---|---|
| 200 | `laporan_id` sudah tercatat dengan barang & jumlah yang sama (kiriman ulang) | `{"status": "success", "message": "Penjualan untuk laporan ini sudah tercatat sebelumnya, tidak dicatat ulang.", "data": {…}, "duplikat": true}` — stok **tidak** dipotong lagi |
| 400 | stok tidak cukup | `{"status": "error", "message": "Stok barang X tidak mencukupi. Stok tersedia: 5, jumlah diminta: 10"}` |
| 403 | token milik akun `mitra` | `{"success": false, "status": "error", "message": "Akun mitra tidak diizinkan mengubah data gudang."}` |
| 409 | `laporan_id` sudah tercatat dengan **barang berbeda** | `{"status": "error", "message": "Laporan #5512 sudah tercatat di gudang (penjualan #38) dengan barang berbeda. Batalkan data lama dulu sebelum mencatat ulang."}` |
| 422 | validasi | format validasi Laravel |
| 500 | exception lain | `{"status": "error", "message": "Terjadi kesalahan: ..."}` (transaksi di-rollback) |

> **Atomisitas:** bila satu item stoknya kurang, seluruh transaksi di-rollback (tidak ada header atau
> detail yang tersimpan, stok item lain tidak berubah). Stok dikunci (`SELECT … FOR UPDATE`) selama
> transaksi sehingga dua permintaan bersamaan tidak saling menimpa.

> **Sekali per laporan (sejak v1.7):** satu `laporan_id` hanya dicatat sekali. Kiriman ulang dengan isi sama
> (klik ganda, Accept diulang, atau dua request yang tiba bersamaan) dibalas 200 `duplikat: true` tanpa
> memotong stok lagi; isi berbeda dibalas 409. Urutan barang tidak berpengaruh, yang dibandingkan adalah
> jumlah per barang. Untuk mencatat ulang dengan isi baru, panggil `penjualan-destroy` dulu (alur Cancel
> di teknisi sudah begitu). Sebelum v1.7 kiriman ulang membuat transaksi kedua dan stok terpotong dua kali
> (contoh di data: `laporan_id = 1`, penjualan #7 dan #10).

### 8.2 `POST /api/penjualan-destroy`

Membatalkan transaksi barang keluar berdasarkan `laporan_id` dan **mengembalikan stok**.

**Body**: `{ "laporan_id": 5512 }`

Proses: cari penjualan **pertama** dengan `laporan_id` tsb → untuk setiap detail `stok += jumlah`,
`terjual = max(0, terjual − jumlah)` → hapus detail → hapus header.
`populer` tidak dikurangi.

| Status | Body |
|---|---|
| 200 | `{"success": true, "message": "Data penjualan berhasil dihapus."}` |
| 404 | `{"success": false, "message": "Data penjualan tidak ditemukan atau bukan milik user yang bersangkutan."}` |
| 500 | `{"success": false, "message": "Terjadi kesalahan: ..."}` |

Tidak ada pemeriksaan kepemilikan: token akun internal mana pun dapat menghapus `laporan_id` mana pun
(token akun `mitra` ditolak 403). Bila ada beberapa penjualan dengan `laporan_id` sama (data lama sebelum
v1.7), hanya satu yang dihapus per panggilan.

### 8.3 `GET /api/get-penjualan/{laporan_id}`

Penjualan pertama dengan `laporan_id` tsb, beserta `penjualan_barang.barang.kategori`.
Bila tidak ada → `200` dengan body kosong (`{}`/`null`).

```json
{
  "id": 210,
  "customer_id": null,
  "tanggal_penjualan": "2026-12-13",
  "total_harga": "262500",
  "user_id": 7,
  "kegiatan": "pemasangan",
  "laporan_id": 5512,
  "created_at": "...",
  "updated_at": "...",
  "penjualan_barang": [
    {
      "id": 501,
      "penjualan_id": 210,
      "barang_id": 3,
      "jumlah": 25,
      "harga_jual": "3000",
      "created_at": "...",
      "updated_at": "...",
      "barang": {
        "id": 3, "kode_barang": "K-003", "nama_barang": "Kabel UTP Cat6", "...": "...",
        "kategori": { "id": 1, "nama_kategori": "Kabel", "satuan": "meter" }
      }
    }
  ]
}
```

### 8.4 `GET /api/get-penjualan-by-id/{id}`

Sama seperti 8.3 tetapi berdasarkan primary key `penjualan.id`. **404** bila tidak ada.

### 8.5 `GET /api/get-penjualan-mitra/{customer_id}?bulan=&tahun=`

Penjualan untuk satu customer (jenis *penjualan ke customer*, `kegiatan IS NULL`) pada bulan/tahun
tertentu, beserta detail barang dan kategori. Dipakai untuk menampilkan riwayat belanja akun mitra.

| Query | Wajib | Contoh |
|---|---|---|
| `bulan` | ya (praktis) | `12` |
| `tahun` | ya (praktis) | `2026` |

Tanpa `bulan`/`tahun` hasilnya array kosong. Respons: array dengan struktur seperti 8.3, ditambah satu field:

| Field | Isi |
|---|---|
| `ditagih_gudang` | `true` = tagihannya milik gudang, jangan ditagih di teknisi: customernya bukan mitra, atau uangnya sudah diterima gudang sebelum customernya menjadi mitra. `false` = ditagih di web teknisi. Aturannya `Support/Pembayaran::queryTagihan` |

Field ini ditambahkan 2026-12-24 dengan izin owner (G1). Field lain tidak berubah.

---

## 9. Pembelian (barang masuk)

Seperti penjualan, tabel `pembelian` berisi dua jenis:

| Jenis | `supplier_id` | `kegiatan` | Sumber | Tampil di web |
|---|---|---|---|---|
| Pembelian dari supplier | terisi | `null` | form web admin | menu *Pembelian* |
| Barang masuk dari kegiatan teknisi (mis. barang kembali/sisa) | `null` | terisi | API teknisi | menu *Barang Masuk* |

### 9.1 `POST /api/pembelian`

Mencatat barang masuk dan **menambah stok** dalam satu transaksi.

**Body**

| Field | Tipe | Wajib | Aturan |
|---|---|---|---|
| `user_id` | int | ya | harus ada di `users.id` |
| `kegiatan` | string | ya | jenis kegiatan |
| `tanggal_pembelian` | date | ya | `YYYY-MM-DD` |
| `laporan_id` | int | ya | ID laporan teknisi |
| `barang` | array | ya | minimal 1 item |
| `barang.*.id` | int | ya | harus ada di `barang.id` |
| `barang.*.jumlah` | int | ya | ≥ 1 |
| `barang.*.kondisi` | string | tidak | **v1.8**: `normal` (bawaan), `rusak`, `second` — lihat [§15](#15-kondisi-barang-v18) |

```json
{
  "user_id": 7,
  "kegiatan": "barang kembali",
  "tanggal_pembelian": "2026-12-13",
  "laporan_id": 5512,
  "barang": [ { "id": 3, "jumlah": 5 } ]
}
```

Proses per item: buat `pembelian_barang` dengan `harga_beli` = harga beli barang saat ini →
`stok += jumlah` → `total_harga += harga_beli × jumlah`. Harga barang **tidak** diubah (berbeda dengan
pembelian lewat form web, yang memperbarui harga beli/jual).

**201 Created**

```json
{
  "status": "success",
  "message": "Pembelian berhasil disimpan.",
  "data": { "id": 88, "user_id": 7, "kegiatan": "barang kembali", "tanggal_pembelian": "2026-12-13", "laporan_id": 5512, "total_harga": 15000, "created_at": "...", "updated_at": "..." }
}
```

| Status | Body |
|---|---|
| 200 | `laporan_id` sudah tercatat dengan isi sama: `{"status": "success", "message": "Barang kembali untuk laporan ini sudah tercatat sebelumnya, tidak dicatat ulang.", "data": {…}, "duplikat": true}` |
| 403 | token milik akun `mitra` |
| 409 | `laporan_id` sudah tercatat dengan barang berbeda |
| 422 | validasi gagal |
| 500 | `{"status": "error", "message": "Terjadi kesalahan: ..."}` |

Sekali per laporan — aturan sama seperti 8.1.

### 9.2 `POST /api/pembelian-destroy`

Body `{ "laporan_id": 5512 }`. Mengurangi kembali stok (`stok -= jumlah`) untuk setiap detail,
lalu menghapus detail dan header.

| Status | Body |
|---|---|
| 200 | `{"success": true, "message": "Data pembelian berhasil dihapus."}` |
| 404 | `{"success": false, "message": "Data pembelian tidak ditemukan."}` |
| 500 | `{"success": false, "message": "Terjadi kesalahan: ..."}` |

Stok bisa menjadi negatif bila barang sudah terpakai setelah dicatat masuk — tidak ada pengecekan.

### 9.3 `GET /api/get-pembelian/{laporan_id}`

Pembelian pertama dengan `laporan_id` tsb, beserta `pembelian_barang.barang.kategori`.
Struktur seperti 8.3 dengan `pembelian_barang[].harga_beli`.

---

## 10. Telegram

Token bot diambil dari pengaturan aplikasi `settings('token_bot')` (diatur superadmin di menu
**Setting** web, tersimpan lewat paket `qcod/laravel-settings`).

### 10.1 `POST /api/send-message`

| Field | Wajib | Keterangan |
|---|---|---|
| `chat_id` | ya | Chat ID Telegram tujuan (user, grup, atau channel) |
| `message` | ya | Teks pesan; mendukung **HTML** Telegram (`<b>`, `<i>`, `<a href>`, `<code>`, …) |

```json
{ "chat_id": "123456789", "message": "<b>Laporan #5512</b> selesai dikerjakan." }
```

| Status | Body |
|---|---|
| 200 | `{"success": true, "message": "Pesan berhasil dikirim ke Telegram"}` |
| 400 | `{"error": "Pesan dan Chat ID diperlukan"}` — field kosong |
| 400 | `{"success": false, "error": "<description dari Telegram>"}` — Telegram menolak (chat_id salah, bot diblokir, HTML tidak valid, dll.) |

### 10.2 `POST /api/send-photo`

| Field | Wajib | Keterangan |
|---|---|---|
| `chat_id` | ya | |
| `file_path` | ya | **Path file di filesystem server gudang** (bukan URL, bukan upload) |
| `caption` | tidak | Caption, mendukung HTML |

`file_path` harus menunjuk **file gambar** (`jpg`, `jpeg`, `png`, `gif`, `webp`) yang ada di filesystem
server gudang — web teknisi di server yang sama mengirim `storage_path("app/public/...")`.

| Status | Body |
|---|---|
| 200 | `{"success": true, "message": "Pesan Foto berhasil dikirim"}` |
| 400 | `{"error": "File Path dan Chat ID diperlukan"}` — field kosong |
| 400 | `{"success": false, "error": "File harus berupa gambar (jpg, jpeg, png, gif, webp) yang ada di server."}` |
| 400 | `{"success": false, "error": "<description dari Telegram>"}` — Telegram menolak |

> Sejak v1.7: file non-gambar ditolak (dulu file apa pun, termasuk `.env`, bisa terbaca dan terkirim),
> dan hasil Telegram kini diperiksa (dulu selalu 200).

---

## 11. Format error

| Status | Penyebab | Contoh body |
|---|---|---|
| 401 | Token tidak ada/tidak valid (dengan `Accept: application/json`) | `{"message": "Unauthenticated."}` |
| 401 | Token milik akun tidak aktif | `{"success": false, "message": "Akun tidak aktif."}` |
| 403 | Akun `mitra` memanggil endpoint pengubah stok | `{"success": false, "status": "error", "message": "Akun mitra tidak diizinkan mengubah data gudang."}` |
| 409 | `laporan_id` sudah tercatat dengan isi berbeda (`penjualan`, `pembelian`) | `{"status": "error", "message": "Laporan #… sudah tercatat …"}` |
| 404 | `findOrFail` gagal / rute tidak ada | `{"message": "No query results for model [App\\Models\\User] 99"}` (detail tergantung `APP_DEBUG`) |
| 405 | Method HTTP salah | `{"message": "The GET method is not supported for route api/penjualan. Supported methods: POST."}` |
| 422 | Validasi gagal | lihat di bawah |
| 429 | Rate limit | `{"message": "Too Many Attempts."}` |
| 500 | Error server | dengan `APP_DEBUG=false`: `{"message": "Server Error"}` |

Format validasi (422):

```json
{
  "message": "The barang.0.id field is required. (and 1 more error)",
  "errors": {
    "barang.0.id": ["The barang.0.id field is required."],
    "laporan_id": ["The laporan id field is required."]
  }
}
```

Format sukses/gagal **tidak seragam** antar endpoint — perhatikan kunci yang dipakai masing-masing:

| Endpoint | Kunci status | Kunci pesan |
|---|---|---|
| `auth/*` | `success` (bool) | `message` |
| `penjualan`, `pembelian` (store) | `status` (`"success"`/`"error"`) | `message` |
| `*-destroy` | `success` (bool) | `message` |
| `send-message`, `send-photo` | `success` (bool) | `message` / `error` |
| endpoint `get-*` | – (data langsung) | – |

---

## 12. Objek data

### 12.1 Barang

| Field | Tipe | Keterangan |
|---|---|---|
| `id` | int | |
| `kode_barang` | string | Otomatis `K-` + ID berikutnya (3 digit), unik |
| `kategori_id` | int\|null | FK `kategori.id` |
| `nama_barang` | string | unik, maks 32 |
| `deskripsi` | string\|null | |
| `harga_beli` | decimal-string | harga modal terakhir |
| `harga_jual` | decimal-string | harga jual |
| `harga_lama` | decimal-string\|null | harga jual sebelum edit terakhir |
| `stok` | int | |
| `terjual` | int | akumulasi jumlah terjual |
| `stok_minimal` | int | ambang peringatan stok minim |
| `populer` | int | +1 setiap barang ini muncul di transaksi keluar |
| `status` | string | `aktif` / `arsip` |
| `retur` | int (0/1) | 1 = barang bisa dikembalikan (muncul di `get-barang-kembali`) |

### 12.2 Penjualan / Pembelian (header)

| Field | Penjualan | Pembelian |
|---|---|---|
| `id` | ✓ | ✓ |
| `user_id` | pencatat | pencatat |
| `customer_id` / `supplier_id` | `customer_id` | `supplier_id` |
| `tanggal_penjualan` / `tanggal_pembelian` | ✓ | ✓ |
| `total_harga` | ✓ | ✓ |
| `kegiatan` | ✓ | ✓ |
| `laporan_id` | ✓ | ✓ |
| `status` | – | ada di `$fillable` model tetapi tidak ada di migrasi |

### 12.3 Detail (`penjualan_barang` / `pembelian_barang`)

`id`, `penjualan_id`/`pembelian_id`, `barang_id`, `jumlah`, `harga_jual`/`harga_beli` (harga satuan saat
transaksi), `created_at`, `updated_at`.

### 12.4 User

| Field | Keterangan |
|---|---|
| `id`, `name`, `email` | |
| `role` | `superadmin`, `admin`, `operator`, `staff` (teknisi), `magang` (helper), `mitra` (akun customer) |
| `status` | `aktif` / `arsip` |
| `nohp`, `id_telegram`, `photo`, `alamat`, `tanggal_lahir` | biodata |
| `email_verified_at`, `last_login_at`, `created_at`, `updated_at` | timestamp |

### 12.5 Customer

`id`, `nama` (unik), `hp`, `mitra_id` (FK `users.id`, role `mitra`), timestamp.

---

## 13. Contoh alur integrasi aplikasi teknisi

```mermaid
sequenceDiagram
    participant T as App Teknisi
    participant G as API Gudang
    participant DB as MySQL
    participant TG as Telegram

    T->>G: POST /api/auth/login {email, password, application: "teknisi"}
    G->>DB: Auth::attempt + cek status aktif
    G->>DB: hapus token "teknisi" lama, buat token baru
    G-->>T: 200 {data.token, data.user}

    T->>G: GET /api/get-barang?search=kabel (Bearer)
    G-->>T: 200 [barang + kategori + galeri]

    T->>G: POST /api/penjualan {user_id, kegiatan, laporan_id, barang[]}
    G->>DB: BEGIN; insert penjualan + detail; stok -= jumlah; COMMIT
    G-->>T: 201 {data: penjualan}

    T->>G: GET /api/get-user-admin (Bearer)
    G-->>T: 200 [admin...]
    T->>G: POST /api/send-message {chat_id: admin.id_telegram, message}
    G->>TG: sendMessage (token bot dari settings)
    G-->>T: 200 {success: true}

    Note over T,G: Bila laporan dibatalkan
    T->>G: POST /api/penjualan-destroy {laporan_id}
    G->>DB: stok += jumlah; hapus detail & header
    G-->>T: 200 {success: true}
```

### Contoh cURL lengkap

```bash
APP_URL="http://localhost/gudang-by-claude/public"   # sesuaikan

TOKEN=$(curl -s -X POST "$APP_URL/api/auth/login" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"teknisi@example.com","password":"rahasia123","application":"teknisi"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')

curl -s "$APP_URL/api/get-barang?search=kabel" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"

curl -s -X POST "$APP_URL/api/penjualan" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"user_id":7,"kegiatan":"pemasangan","tanggal_penjualan":"2026-12-13","laporan_id":5512,"barang":[{"id":3,"jumlah":2}]}'
```

---

## 14. API tambahan v1.7

Semua endpoint di bawah **baru** dan tidak mengubah endpoint lama. Kecuali `/api/ping`, semuanya butuh
`Authorization: Bearer <token>`.

### 14.1 `GET /api/get-barang/{id}`

Satu barang (termasuk yang berstatus arsip) beserta `kategori` dan `galeri`. Struktur sama dengan satu
elemen di [§5.1](#51-get-apiget-barang). **404** bila tidak ada. `{id}` harus angka.

### 14.2 `GET /api/get-stok-minim`

Barang `aktif` dengan `stok <= stok_minimal`, tanpa barang yang namanya mengandung "second", diurutkan
dari stok terkecil, dengan relasi `kategori`. Kriteria sama dengan kartu "Stok Minim" di dashboard.

### 14.3 `GET /api/get-kategori`

```json
[ { "id": 1, "nama_kategori": "Kabel", "satuan": "meter", "created_at": "...", "updated_at": "..." } ]
```

### 14.4 `GET /api/get-supplier`

```json
[ { "id": 1, "nama": "ganzen_shop", "created_at": "...", "updated_at": "..." } ]
```

### 14.5 `GET /api/get-penjualan-by-ids?ids=13,14,22`

Beberapa penjualan sekaligus, tiap elemen sama dengan [§8.4](#84-get-apiget-penjualan-by-idid)
(detail barang + kategori). ID tidak valid/duplikat diabaikan, maksimal 200 ID, urutan mengikuti `id`.
ID yang tidak ada tidak muncul (tidak 404). Tanpa `ids` → `[]`.

Dibuat untuk menggantikan pola "loop `get-penjualan-by-id`" di halaman penagihan web teknisi
(1 request untuk N penjualan).

### 14.6 `GET /api/ping` (publik)

```json
{ "success": true, "app": "gudang", "time": "2026-12-13T17:35:58+07:00" }
```

Untuk health check dari teknisi/billing tanpa token. Tidak mengembalikan data apa pun.

---

## 15. Kondisi barang (v1.8)

Satu barang punya tiga angka stok: `stok` (normal/baru, perilaku lama), `stok_second` (bekas layak pakai) dan
`stok_rusak` (tidak bisa dijual/dipakai). Ketiganya dan `harga_second` **disembunyikan** dari JSON barang
(`Barang::$hidden`), begitu juga `kondisi` di detail (`PenjualanBarang`/`PembelianBarang::$hidden`), jadi respons
semua endpoint lama identik dengan v1.7 (dibuktikan dengan perbandingan 308 respons GET).

### 15.1 Field `barang.*.kondisi`

| Endpoint | Nilai boleh | Efek stok |
|---|---|---|
| `POST /api/pembelian` (barang kembali) | `normal` / `rusak` / `second` | normal → `stok +=`; rusak → `stok_rusak +=` (stok jual **tidak** bertambah); second → `stok_second +=` |
| `POST /api/penjualan` (barang keluar) | `normal` / `second` | normal → `stok -=`; second → `stok_second -=` (cek stok second) |

- Kosong/tidak dikirim = `normal`. Nilai lain → **422**.
- Stok second kurang → **400** `"Stok second barang X tidak mencukupi. ..."` (pesan stok normal tidak berubah).
- Harga detail barang keluar second: kegiatan `mitra` → `harga_second` (bila kosong, `harga_jual`); selain itu
  `harga_beli` seperti normal. `total_harga` header memakai harga yang sama.
- Cek "sekali per laporan" membandingkan jumlah per **barang + kondisi**; kiriman lama tanpa kondisi tetap
  cocok dengan data lama (semua tersimpan `normal`) → 200 `duplikat:true`.
- `penjualan-destroy` / `pembelian-destroy` mengembalikan stok ke kolom sesuai kondisi tiap detail.

```json
{
  "user_id": 7, "kegiatan": "pemasangan", "tanggal_pembelian": "2026-12-13", "laporan_id": 5512,
  "barang": [ { "id": 3, "jumlah": 2 }, { "id": 3, "jumlah": 1, "kondisi": "rusak" } ]
}
```

### 15.2 `GET /api/get-barang-second`

Barang `status != arsip` dengan `stok_second > 0`. Mendukung `order_by`/`direction` seperti §5. Struktur seperti
§5.3 (tanpa relasi) **ditambah** `stok_second` dan `harga_second` (null = pakai `harga_jual`).
Middleware `auth:sanctum`, `akun.aktif`.

