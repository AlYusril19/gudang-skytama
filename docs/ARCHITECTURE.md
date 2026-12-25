# Arsitektur & Alur Program — Web Gudang

Web Gudang adalah aplikasi Laravel untuk mencatat barang masuk/keluar (pembelian, penjualan, dan
pemakaian barang oleh teknisi), mengelola user teknisi, dan mengirim notifikasi Telegram. Aplikasi ini
punya dua "pintu":

- **Panel web admin** (Blade + session) untuk admin/superadmin di gudang.
- **REST API** (Sanctum token) untuk aplikasi teknisi/mobile yang terpisah — lihat [API.md](API.md).

Dokumen ini disusun dari pembacaan kode dan graf pengetahuan yang dibangun dengan **graphify**
(`graphify-out/`: 724 node, 1016 edge, 119 komunitas dari 166 file kode; tema `public/sneat`
dikecualikan karena merupakan template pihak ketiga).

---

## 1. Teknologi

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP ^8.1 |
| Framework | Laravel ^10.10 |
| Auth web | `laravel/ui` ^4.5 (session) + `LoginController` kustom |
| Auth API | `laravel/sanctum` ^3.3 (personal access token, tanpa kedaluwarsa) |
| Pengaturan | `qcod/laravel-settings` ^1.2 (tabel `settings`, helper `settings()`) |
| View | Blade + tema **Sneat** (Bootstrap 5) di `public/sneat`, jQuery untuk AJAX |
| Asset build | Vite (`vite.config.js`, `resources/js`, `resources/sass`) |
| Database | MySQL/MariaDB (XAMPP) |
| Integrasi | Telegram Bot API (`https://api.telegram.org/bot{token}/…`) |
| Test | PHPUnit/Pest (hanya contoh bawaan) |

## 2. Struktur direktori penting

```
app/
├── Console/Kernel.php              # scheduler: token:prune-idle 02:30
├── Console/Commands/PruneIdleTokens.php
├── Exceptions/Handler.php
├── Helpers/helpers.php             # formatRupiah(), sendTelegramMessage() — autoload "files"
├── Http/
│   ├── Kernel.php                  # alias role, izin, akun.web, akun.aktif, bukan.mitra
│   ├── Middleware/                 # RoleMiddleware, IzinMiddleware, AkunWebAktif, EnsureAccountActive, DenyMitraWrite
│   └── Controllers/
│       ├── Auth/LoginController.php      # login web + API v1
│       ├── Auth/LoginApiController.php   # API v2 (auth/login, me, logout)
│       ├── Concerns/RecordsOncePerLaporan.php # kunci stok + cek kiriman ulang
│       ├── AdminBerandaController.php    # dashboard
│       ├── BarangController.php          # barang + API barang
│       ├── KategoriController.php
│       ├── PembelianController.php       # barang masuk + API
│       ├── PenjualanController.php       # barang keluar + API
│       ├── CustomerController.php        # + API customer
│       ├── SupplierController.php
│       ├── UserController.php            # + API user
│       ├── SettingController.php         # token bot Telegram
│       ├── SendMessageTelegram.php       # API Telegram
│       ├── HakAksesController.php        # panel izin per role (superadmin)
│       ├── ProfilController.php          # /profil + halaman awal operator
│       └── OperatorBerandaController.php # halaman staff
├── Models/                         # 12 model Eloquent (lihat DATABASE.md)
├── Support/HakAksesGudang.php      # katalog & pengecekan izin
└── Providers/RouteServiceProvider.php    # prefix api, rate limit 60/menit
routes/
├── web.php                         # panel admin (session + CSRF)
└── api.php                         # REST API (Sanctum)
resources/views/
├── layouts/app_sneat*.blade.php    # layout utama, client, error
├── admin/ barang/ pembelian/ penjualan/ operator/ profil/ auth/
database/migrations/                # migrasi 2014 → 2026 (v1.7: 2026_12_13_*)
```

## 3. Peta komunitas (hasil graphify)

Graphify mengelompokkan kode menjadi komunitas berdasarkan keterhubungan. Komunitas utama:

| Komunitas | Isi | Peran |
|---|---|---|
| Models & Route Wiring | semua model + `web.php` | inti data; `Barang` adalah model paling terhubung |
| Barang (Item) CRUD | `BarangController` | master barang, galeri, API katalog |
| Penjualan (Outbound) Flow | `PenjualanController` | barang keluar (web + API) |
| Pembelian (Inbound) Flow | `PembelianController` | barang masuk (web + API) |
| User Management & User API | `UserController` | user panel + API user |
| Helpers, Pricing & Telegram Settings | `helpers.php`, `SettingController`, `getHargaJual` | format rupiah, bot Telegram |
| Telegram Messaging | `SendMessageTelegram` | API Telegram |
| API Token Auth (Sanctum) | `LoginApiController`, `api.php` | auth v2 |
| Web Login & Stok API Wiring | `LoginController`, `web.php` | auth web + API v1 |
| Auth & Role Middleware | `RoleMiddleware`, `RedirectIfAuthenticated`, `RouteServiceProvider` | otorisasi |
| Admin Dashboard / Operator Dashboard | `AdminBerandaController`, `OperatorBerandaController` | beranda |

**God nodes** (paling banyak koneksi): `Controller` (30), `PenjualanController` (19), `UserController` (19),
`BarangController` (17), `PembelianController` (16), `CustomerController` (12), `Barang` (12).
Tidak ada import cycle. Semua controller mewarisi `App\Http\Controllers\Controller` — itulah jembatan
antarkomunitas.

Membuka graf: buka `graphify-out/graph.html` di browser, atau tanya lewat CLI:

```powershell
graphify query "bagaimana stok barang berubah saat penjualan"
```

## 4. Siklus request

```mermaid
flowchart TD
    REQ[HTTP Request] --> PUB[public/index.php]
    PUB --> HK[Http Kernel<br/>middleware global:<br/>TrustProxies, HandleCors,<br/>Maintenance, ValidatePostSize,<br/>TrimStrings, EmptyToNull]
    HK --> RSP{RouteServiceProvider}
    RSP -->|/api/*| APIG[grup api<br/>throttle:api 60/menit<br/>SubstituteBindings]
    RSP -->|lainnya| WEBG[grup web<br/>cookies, session,<br/>CSRF, bindings]
    APIG --> SAN{auth:sanctum?}
    SAN -->|publik| CTRL
    SAN -->|Bearer token valid| CTRL
    SAN -->|tidak valid| E401[401 JSON]
    WEBG --> AUTH{auth}
    AUTH -->|belum login| LOGIN[redirect /login]
    AUTH -->|login| ROLE{izin:kode per rute<br/>HakAksesGudang (v1.7)}
    ROLE -->|tidak cocok| UNAUTH[403 Forbidden]
    ROLE -->|cocok| CTRL[Controller]
    CTRL --> MODEL[Model Eloquent] --> DB[(MySQL)]
    CTRL -->|web| VIEW[Blade view / redirect + flash]
    CTRL -->|api / AJAX| JSON[JSON response]
    CTRL -.->|Telegram| TG[api.telegram.org]
```

## 5. Peran (role) user

| Role | Web panel | API | Catatan |
|---|---|---|---|
| `superadmin` | penuh + hapus user/customer/transaksi orang lain + menu Setting | ya | tidak bisa dibuat dari panel |
| `admin` | penuh kecuali hapus user/customer & Setting | ya | |
| `operator` | login → `/operator/dashboard` → halaman pertama yang diizinkan, atau `/profil` (v1.7) | ya | |
| `staff` | teknisi; login web hanya ke `/staff` (sejak v1.7 login normal) | ya | `get-teknisi` |
| `magang` | helper teknisi | ya | `get-helper` |
| `mitra` | akun customer (`customers.mitra_id`); tidak bisa login web | baca saja (+ Telegram, `user/update`) | `get-penjualan-mitra` |

API tidak memakai izin per role. Pembatasan API sejak v1.7 hanya dua: token akun berstatus selain `aktif`
ditolak 401 (`akun.aktif`), dan role `mitra` tidak boleh mencatat/membatalkan stok (403, `bukan.mitra`).

Sejak v1.7 akses halaman web ditentukan **izin per role** (tabel `permissions`/`role_permissions`, diatur
superadmin di `/admin/hak-akses`). Kolom "Web panel" di atas adalah izin bawaan. Detail: [HAK_AKSES.md](HAK_AKSES.md).

## 6. Alur bisnis inti

### 6.1 Stok

Stok hanya berubah lewat transaksi. Ringkasan dampak setiap aksi:

| Aksi | `stok` | `terjual` | `populer` | Harga barang |
|---|---|---|---|---|
| Penjualan web (`penjualan.store`) | − jumlah | + jumlah | +1 | – |
| Barang keluar API (`POST /api/penjualan`) | − jumlah | + jumlah | +1 | – |
| Hapus penjualan (web/API) | + jumlah | − jumlah (min. 0) | – | – |
| Pembelian web (`pembelian.store`) | + jumlah | – | – | `harga_beli` baru; `harga_jual` disesuaikan dengan margin lama |
| Edit pembelian web | − jumlah lama, + jumlah baru | – | – | seperti store |
| Barang masuk API (`POST /api/pembelian`) | + jumlah | – | – | tidak berubah |
| Hapus pembelian (web/API) | − jumlah | – | – | tidak dikembalikan |

**v1.8 — kondisi stok.** Barang punya `stok` (normal), `stok_second`, `stok_rusak`. Baris di atas berlaku untuk
kondisi normal (dan semua kiriman lama tanpa kondisi). Kondisi lain memakai kolomnya sendiri:

| Aksi | Kolom yang berubah |
|---|---|
| Barang kembali API kondisi `rusak` / `second` | `stok_rusak +=` / `stok_second +=` (stok jual tidak bertambah) |
| Barang keluar API / penjualan web kondisi `second` | `stok_second −=` (cek cukup), `terjual +`, `populer +1`; harga `harga_second` (null = `harga_jual`) |
| Hapus penjualan/pembelian | dikembalikan ke kolom sesuai `kondisi` detail |
| Mutasi panel (`KondisiStok::JENIS`) | tambah second (+second), perbaikan (rusak→second), tandai rusak (normal→rusak), afkir (−rusak), kurangi second (−second) |
| Barang hilang (panel) | − kolom asal yang dipilih; hapus catatan → kembali |

```mermaid
sequenceDiagram
    autonumber
    participant C as Klien (form / API)
    participant P as PenjualanController
    participant DB as Database
    C->>P: barang[] + jumlah
    P->>DB: BEGIN TRANSACTION
    P->>DB: INSERT penjualan (header)
    loop setiap barang
        P->>DB: SELECT barang
        alt stok < jumlah
            P-->>C: error stok tidak cukup
        else cukup
            P->>DB: INSERT penjualan_barang
            P->>DB: UPDATE barang (stok-, terjual+, populer+1)
        end
    end
    P->>DB: UPDATE penjualan.total_harga
    P->>DB: COMMIT
    P-->>C: sukses
```

### 6.2 Harga

- **Tambah/edit barang**: input `harga_jual` di form adalah **persen margin**.
  `harga_jual = harga_beli × (1 + margin/100)`. Saat edit, form menampilkan margin saat ini
  `((harga_jual − harga_beli) / harga_beli) × 100`, dan `harga_lama` menyimpan harga jual sebelumnya.
- **Pembelian web**: margin dipertahankan saat harga beli berubah.
  `harga_jual_baru = harga_beli_baru × (harga_jual_lama / harga_beli_lama)`.
- **Barang keluar API**: harga detail = `harga_jual` jika `kegiatan = "mitra"`, selain itu `harga_beli`
  (biaya modal untuk pemakaian internal). `total_harga` header tetap dihitung dari `harga_jual`.

### 6.3 Pemisahan jenis transaksi

| Tabel | Penanda | Menu |
|---|---|---|
| `penjualan` | `customer_id` terisi | Penjualan |
| `penjualan` | `customer_id` null & `kegiatan` terisi | Barang Keluar |
| `pembelian` | `kegiatan` null | Pembelian |
| `pembelian` | `kegiatan` terisi | Barang Masuk |

`laporan_id` menghubungkan transaksi dengan laporan kerja di aplikasi teknisi; transaksi dari API dibaca
dan dibatalkan berdasarkan nilai ini.

### 6.4 Notifikasi Telegram

1. Superadmin menyimpan token bot di **Setting** (`settings()->set(['token_bot' => …])`).
2. `sendTelegramMessage()` (helper) dan `SendMessageTelegram` membaca `settings('token_bot')`.
3. Aplikasi teknisi memanggil `POST /api/send-message` dengan `chat_id` (mis. `users.id_telegram` dari
   `GET /api/get-user-admin`) — pesan dikirim dengan `parse_mode=HTML`.

### 6.5 Pembayaran dan web finance (v1.15)

- Gudang mencatat uang hanya untuk tagihannya sendiri: penjualan non-mitra, order katalog tamu, dan pembelian supplier. Penjualan
  ke mitra dan barang laporan ditagih serta dibayar di teknisi.
- Aturannya di `Support/Pembayaran::queryTagihan`, dipakai panel dan API. Tabel `penjualan`/`pembelian` tidak berubah.
- Web finance membaca `/api/finance/v1` di gudang dan teknisi, serta `/api/v1/finance` di billing. Kontrak:
  [API-FINANCE-V1.md](API-FINANCE-V1.md). Sisa pekerjaan: [RANCANGAN_PEMBAYARAN.md §14](RANCANGAN_PEMBAYARAN.md#14-sisa-pekerjaan-untuk-menunjang-finance).

## 7. Integrasi aplikasi teknisi

```mermaid
flowchart LR
    subgraph Teknisi["Aplikasi Teknisi / Mobile"]
        L[Login]
        LAP[Laporan kerja<br/>laporan_id]
    end
    subgraph Gudang["Web Gudang API"]
        A1[/auth/login/]
        B[/get-barang<br/>get-barang-kembali/]
        PJ[/penjualan<br/>penjualan-destroy/]
        PB[/pembelian<br/>pembelian-destroy/]
        U[/get-teknisi<br/>get-helper<br/>get-user-admin/]
        T[/send-message/]
    end
    L --> A1
    LAP -->|pilih barang| B
    LAP -->|barang dipakai| PJ
    LAP -->|barang kembali/sisa| PB
    LAP -->|pilih rekan| U
    LAP -->|notifikasi| T
```

## 8. Konfigurasi & menjalankan lokal

```powershell
composer install
```

```powershell
copy .env.example .env
```

```powershell
php artisan key:generate
```

Atur `DB_*` dan `APP_URL` di `.env`, lalu:

```powershell
php artisan migrate --seed
```

```powershell
php artisan storage:link
```

```powershell
npm install; npm run build
```

Di XAMPP aplikasi biasanya diakses lewat `http://localhost/gudang-by-claude/public` (atau virtual host
ke folder `public`). `php artisan serve` juga bisa dipakai. Setelah login sebagai superadmin, buka
**Setting** untuk mengisi token bot Telegram.

Variabel `.env` penting: `APP_URL` (dipakai untuk URL gambar `storage`), `DB_*`, `MAIL_*`
(reset password), `SANCTUM_STATEFUL_DOMAINS` (hanya bila SPA memakai cookie).

## 9. Dokumen terkait

- [CODE_MAP.md](CODE_MAP.md) — peta fitur → file, endpoint → pemakai, resep perubahan
- [HAK_AKSES.md](HAK_AKSES.md) — izin per role, login web, profil user
- [API.md](API.md) — referensi REST API lengkap
- [WEB_ROUTES.md](WEB_ROUTES.md) — rute panel admin & endpoint AJAX
- [DATABASE.md](DATABASE.md) — skema tabel & relasi
- [KNOWN_ISSUES.md](KNOWN_ISSUES.md) — temuan beserta status perbaikannya
- [CHANGES_v1.7.md](CHANGES_v1.7.md) — riwayat keputusan & hasil uji v1.7
