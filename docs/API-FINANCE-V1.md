# API Finance v1 — Web Gudang (v1.15)

API **hanya baca** untuk web finance. Isinya tagihan dan pembayaran **milik gudang** saja: penjualan ke customer
non-mitra, order katalog tamu, dan pembelian dari supplier. Penjualan ke mitra dan barang laporan teknisi tidak pernah
dikirim; ambil dari API finance web teknisi.

Kode: `routes/api.php` (prefix `finance/v1`), `Api/FinanceController`, `Support/ApiFinance`, `Middleware/TokenFinance`,
`config/finance.php`. Aturan kepemilikan: `Support/Pembayaran::queryTagihan`.

## 1. Akses

- Token dibuat superadmin di **Pengaturan → Integrasi Finance**. Tampil sekali, disimpan ter-hash, bisa dicabut.
- Kirim `Authorization: Bearer <token>`. Token ini tidak berlaku di API lain, dan token login user tidak berlaku di sini.
- Batas 120 permintaan per menit per token (`FINANCE_API_BATAS_PER_MENIT`).
- Di production wajib HTTPS (`FINANCE_API_WAJIB_HTTPS`). Token bisa dibatasi ke IP tertentu.
- Bila HTTPS berakhir di proxy, isi dulu `Middleware/TrustProxies` (sekarang kosong). Tanpa itu API menjawab `403` dan daftar IP
  memeriksa IP proxy.
- Tarikan yang lolos token dan parameternya valid dicatat di `log_api_finance`.

| Kode | Arti |
|---|---|
| 401 | Token salah atau dicabut (`{"pesan": ...}`) |
| 403 | IP tidak diizinkan, bukan HTTPS, atau tautan bukti kedaluwarsa |
| 404 | Id tidak ada, atau arah uangnya salah |
| 422 | Parameter tidak valid |
| 429 | Terlalu sering |

## 2. Endpoint

Awalan: `/api/finance/v1`

| Endpoint | Isi |
|---|---|
| `GET /tagihan/penjualan`, `GET /tagihan/pembelian` | Tagihan milik gudang + status bayar |
| `GET /tagihan/penjualan/aktif`, `GET /tagihan/pembelian/aktif` | Semua id yang masih milik gudang, tanpa paginasi |
| `GET /uang-masuk` | Pembayaran customer dan pengembalian dari supplier |
| `GET /uang-keluar` | Pembayaran ke supplier dan pengembalian ke customer |
| `GET /uang-masuk/{id}`, `GET /uang-keluar/{id}` | Satu baris + `url_bukti` (berlaku 10 menit, tanpa token) |
| `GET /rekening` | Kas dan rekening perusahaan |
| `GET /ringkasan` | Total uang masuk dan keluar per periode (`dari`, `sampai`) |

Parameter daftar (semua opsional): `dari`, `sampai` (`Y-m-d`; tanggal transaksi atau waktu bayar), `diubah_sejak`
(tanggal-waktu), `per_halaman` (1–500, bawaan 100), `kursor`.

Respons: `{"data": [...], "kursor_berikut": "..."}`. Ulangi dengan `kursor` sampai `kursor_berikut` = `null`.
`/aktif` hanya berisi `{"data": [id, ...]}`.
Urutan: `diubah_at`, lalu `id`. Uang dalam rupiah bulat, waktu ISO-8601 (WIB).

## 3. Bentuk data

Tagihan:

```json
{"id": 210, "jenis": "penjualan", "tanggal": "2026-12-23",
 "pihak": {"jenis": "customer", "id": 7, "nama": "Toko Maju"},
 "total_barang": 30000, "ongkir": 5000, "total_tagihan": 35000,
 "terbayar": 20000, "sisa": 15000, "status": "sebagian",
 "dibuat_at": "...", "diubah_at": "..."}
```

`status`: `belum`, `sebagian`, `lunas`, `lebih_bayar`, `tidak_dicatat`. `tidak_dicatat` = transaksi sebelum fitur ini;
`terbayar` dan `sisa` bernilai `null`. **Jangan dianggap piutang.** Bila pembayarannya kemudian dilengkapi, statusnya berubah
menjadi status biasa. `lebih_bayar`: `sisa` = 0; kelebihannya `terbayar - total_tagihan`.

Order katalog tamu baru muncul di `/tagihan/penjualan` setelah dikonfirmasi admin. Uangnya bisa muncul lebih dulu di `/uang-masuk`.

Uang masuk/keluar:

```json
{"id": 18, "jenis": "bayar", "status": "dikonfirmasi", "metode": "transfer",
 "transaksi": {"jenis": "penjualan", "id": 210, "katalog_order_id": null, "label": "...", "total_saat_dicatat": 35000},
 "rekening_tujuan": {"id": 3, "nama": "...", "jenis": "bank", "bank": "BCA", "kode_bank": "bca", "nomor": "...", "atas_nama": "..."},
 "pengirim": {"nama": "...", "bank": "...", "rekening": "...", "atas_nama": "..."},
 "nomor_referensi": "...", "waktu_bayar": "...", "jumlah": 20000, "catatan": null,
 "dicatat": {"oleh_id": 1, "oleh": "...", "pada": "..."}, "dibatalkan": null, "ada_bukti": true, "diubah_at": "..."}
```

- Uang keluar memakai `rekening_sumber` dan `penerima`.
- `jenis`: `bayar` atau `pengembalian`. `jumlah` selalu positif; arahnya dari endpoint.
- `status`: `dikonfirmasi` atau `dibatalkan`. Yang dibatalkan tetap dikirim dengan `dibatalkan.alasan`.
- `transaksi.id` kosong selama order tamu belum dikonfirmasi admin. Setelah dikonfirmasi, baris yang **sama** (id sama)
  dikirim lagi dengan `transaksi.id` terisi.
- `pengembalian` = uang benar-benar kembali, jadi **dihitung** di arah sebaliknya. `dibatalkan` = salah catat, uangnya tidak pernah
  berpindah.
- Isi baris uang tidak pernah diedit. Yang bisa berubah hanya `transaksi.id` (di atas) dan pembatalan.
- Nama di `dicatat.oleh` bisa `null` bila akunnya sudah dihapus; `oleh_id` tetap ada.

Ringkasan (`waktu_bayar`, angka rekaan):

```json
{"data": {"dari": "2026-12-01", "sampai": "2026-12-31",
 "uang_masuk": {"jumlah": 12, "total": 8500000,
  "per_rekening": [{"rekening_id": 3, "nama": "BCA", "jenis": "bank", "jumlah": 12, "total": 8500000}],
  "dibatalkan": {"jumlah": 1, "total": 250000}},
 "uang_keluar": {"jumlah": 0, "total": 0, "per_rekening": [], "dibatalkan": {"jumlah": 0, "total": 0}}}}
```

- `jumlah` = banyak baris, `total` = rupiah, sama dengan teknisi. Di billing `jumlah` = rupiah dan `banyak` = baris.
- `total` dan `per_rekening` hanya menghitung status `dikonfirmasi`. Pengembalian uang ikut dihitung di arahnya.
- Tanpa `dari`/`sampai` = semua data. Parameter lain tidak berpengaruh.
- Pemeriksaan dari sisi gudang: `php artisan finance:cek --dari=2026-12-01 --sampai=2026-12-31` (hanya baca). Galat bila ringkasan berbeda
  dengan daftar; peringatan untuk pembayaran yang mirip ganda.

## 4. Cara menarik yang benar

1. Simpan data berdasarkan **sumber + id** (timpa bila sudah ada), jangan selalu menambah baris.
2. Tarik berkala dengan `diubah_sejak` = waktu tarikan terakhir dikurangi beberapa menit. Baris ganda aman karena langkah 1.
3. Cocokkan dengan `/tagihan/{jenis}/aktif` secara berkala. Id yang hilang berarti transaksinya dihapus, atau
   customernya menjadi mitra sehingga ditagih di teknisi.
   Sebaliknya, id yang belum dimiliki finance (mis. customer tidak lagi mitra) tidak muncul lewat `diubah_sejak`: tarik
   ulang `/tagihan/{jenis}` tanpa `diubah_sejak`.
4. Yang menghitung kas adalah `uang-masuk` dan `uang-keluar` berstatus `dikonfirmasi`, bukan `tagihan`.
5. Cocokkan rekening antar web dengan bank + nomor rekening, bukan `id`. Kas tunai tidak punya nomor; petakan sekali secara manual.

## 5. Mulai memakai: tanggal mulai dan saldo awal

Sama dengan billing: finance menentukan **tanggal mulai** dan mengisi **saldo awal** sendiri. Data lama tidak dilengkapi.

1. Tarikan pertama `/uang-masuk` dan `/uang-keluar`: `dari=<tanggal mulai>`, ikuti `kursor` sampai habis. Catat waktu mulai tarikan.
2. Tarikan berikutnya memakai `diubah_sejak`, **tanpa `dari`**, supaya pembatalan transaksi lama tetap diterima.
3. Baris dengan `waktu_bayar` sebelum tanggal mulai: bila `dicatat.pada` atau `dibatalkan.pada` jatuh setelah tanggal mulai, putuskan
   di finance karena bisa mengubah saldo awal. Selain itu abaikan.
4. `/tagihan` ditarik tanpa `dari`, supaya piutang dan hutang yang masih terbuka ikut terbawa.

## 6. Beda dengan teknisi dan billing

Menurut kontrak masing-masing per 2026-12-25.

| Hal | Gudang | Teknisi | Billing |
|---|---|---|---|
| Alamat | `/api/finance/v1` | `/api/finance/v1` | `/api/v1/finance` |
| Header | `Authorization: Bearer` | `Authorization: Bearer` | `X-API-Key` |
| `id` | angka | angka | teks (`bayar-12`) |
| Tagihan | `/tagihan/{jenis}` | `/invoice` | tidak ada |
| Waktu uang | `waktu_bayar` | `tanggal_bayar` | `tanggal_bayar` |
| Status uang masuk yang dihitung | `dikonfirmasi` | `dikonfirmasi` (ada juga `menunggu`) | `dikonfirmasi` |
| Status uang keluar yang dihitung | `dikonfirmasi` | `dicairkan`, selain metode `sudah_dibayar` | `dibayar` |
| Nominal uang keluar | `jumlah` | `total` | `jumlah` |
| Kas tunai | di `/rekening`, `jenis: tunai` | `/kas` (cocokkan nama kas) | di `/rekening`, id `kas-1` |
| `/ringkasan` | ada | ada | ada (`jumlah` = rupiah) |
| `perlu_dicek` | tidak perlu | ada | ada |

`id` ketiga web bisa sama angkanya, jadi kunci di finance wajib memuat nama webnya.

## 7. Yang tidak ada di API ini

- **Penjualan ke mitra** dan barang laporan: ambil dari teknisi.
- **Ongkir order katalog mitra:** tidak ada. Order mitra tanpa ongkir ([RANCANGAN_PEMBAYARAN.md §15](RANCANGAN_PEMBAYARAN.md#15-ongkir-mitra-nonaktif)). `ongkir` di API ini hanya dari order tamu.
- **Pindah uang antar kas/rekening** (mis. Cash Finance ke Brankas, setor ke bank): catat di finance.
- **Biaya operasional** dan saldo kas: gudang tidak mencatatnya.
- Riwayat pekerjaan penunjang finance: [RANCANGAN_PEMBAYARAN.md §14](RANCANGAN_PEMBAYARAN.md#14-sisa-pekerjaan-untuk-menunjang-finance).
