# Perubahan v1.8 — kondisi barang (normal / rusak / second) & barang hilang

> Dokumen riwayat: permintaan, keputusan owner, dampak ke teknisi/billing, dan hasil uji. Kondisi kode saat ini:
> [API.md §15](API.md#15-kondisi-barang-v18), [ARCHITECTURE.md §6.1](ARCHITECTURE.md#61-stok), [DATABASE.md](DATABASE.md).

## A. Permintaan owner

Barang masuk/keluar berasal dari laporan web teknisi; barang kembali tidak membedakan rusak atau normal.
Owner minta kondisi barang kembali (normal/rusak) dan fitur barang hilang.

## B. Keputusan owner (2026-12-13)

| Pertanyaan | Keputusan |
|---|---|
| Barang kembali rusak | Dari laporan teknisi **tidak** menambah stok jual → `stok_rusak` |
| Barang second | Ditambahkan: stok second **per barang** (bukan barang terpisah). Bertambah lewat input manual admin dan barang rusak yang diperbaiki (rusak → second) |
| Pemakaian second | Dijual di panel Penjualan, dipakai teknisi sebagai barang keluar, dan dicatat/dikurangi manual |
| Barang hilang | Dicatat dari **panel gudang saja**, dan **mengurangi stok** |
| Izin | Bawaan admin + superadmin |
| Teknisi | Diubah sekarang, di belakang saklar |

## C. Dampak per aplikasi

| Aplikasi | Dampak |
|---|---|
| Teknisi | Tidak wajib berubah: kiriman tanpa `kondisi` = perilaku lama, respons semua endpoint identik. Perubahan teknisi (sudah dibuat) hanya aktif bila `.env` teknisi `GUDANG_KONDISI_BARANG=true` |
| Billing | Tidak terlibat |

**Urutan deploy:** (1) gudang: `php artisan migrate`, `php artisan db:seed --class=PermissionSeeder`;
(2) teknisi: deploy kode (saklar mati, tidak ada perubahan perilaku); (3) bila siap, set
`GUDANG_KONDISI_BARANG=true` di `.env` teknisi lalu `php artisan config:clear`.
Rollback: matikan saklar teknisi; migration gudang bisa di-`rollback` (data kondisi/mutasi hilang).

## D. Yang diubah

**Gudang**
- Migration `2026_12_15_000001_add_kondisi_stok` (kolom `barang.stok_rusak/stok_second/harga_second`,
  `pembelian_barang.kondisi`, `penjualan_barang.kondisi`, tabel `mutasi_stok`) dan
  `2026_12_15_000002_add_izin_kondisi_stok` (4 izin, diberikan ke admin).
- `Support/KondisiStok` (baru), `Models/MutasiStok` (baru); `$hidden` di `Barang`, `PenjualanBarang`, `PembelianBarang`
  agar JSON lama identik.
- `PembelianController@storeApi` / `kurangiStokDanHapusDetail`, `PenjualanController@store/storeApi/hapusDanKembalikanStok/getStok/getHargaJual`,
  `Concerns/RecordsOncePerLaporan@isiSama` (bandingkan barang + kondisi).
- `BarangController@getBarangsSecondApi` + rute `GET /api/get-barang-second`.
- `StokKondisiController`, `BarangHilangController`, view `barang/index_stok_kondisi`, `barang/index_barang_hilang`,
  menu Kondisi Stok di `layouts/app_sneat`, pilihan kondisi di `penjualan/create_penjualan`, badge kondisi di daftar
  penjualan, barang masuk, barang keluar. `HakAksesGudang::IZIN` grup "Kondisi stok", `HALAMAN_AWAL`.

**Teknisi** (`C:\xampp\htdocs\teknisi-by-claude`)
- `config/api.php`: `kondisi_barang` (env `GUDANG_KONDISI_BARANG`, default `false`).
- `KehadiranLaporan::barangDariForm` (parameter opsional kondisi), `barangUntukGudang` (kirim `kondisi` hanya bila bukan
  normal), `barangDenganPemilik`/`cekStok` (baris second dilewati; gudang yang mengecek), konstanta `KONDISI_KELUAR/KEMBALI`.
- `LaporanKerjaController@store/update` (`kondisiForm()`), `BarangHelper::processBarang` (kondisi + label nama),
  `LaporanKerjaAdminController` (label kondisi di pesan WA Accept).
- View `teknisi/partials/modal_laporan_kerja` (select kondisi bila saklar aktif) dan JS `daftarBarang` di
  `teknisi/laporan_kerja_form`. Form gabung laporan tidak diubah (selalu normal, [KNOWN_ISSUES B19](KNOWN_ISSUES.md)).

## E. Hasil uji (DB clone)

- 308 respons `GET /api/*` (semua akun: admin aktif & arsip, staff, magang, mitra, superadmin) **identik** sebelum/sesudah.
- 45 uji alur (dibungkus transaksi lalu rollback): kiriman lama pembelian/penjualan, kirim ulang (duplikat/409/422),
  kondisi campuran, rusak tidak menambah stok jual, barang keluar second (cukup/kurang, harga), destroy mengembalikan
  per kondisi, halaman panel 200 untuk superadmin/admin dan 403 untuk staff, mutasi panel (tambah second, perbaikan
  ditolak bila stok rusak kurang, tandai rusak, hilang, hapus), harga second, penjualan web second, `get-stok?kondisi=`.
  Stok barang uji kembali seperti semula.
- Teknisi `php artisan test`: **191 lulus** (saklar mati). Helper teknisi dicek: tanpa kondisi → payload identik format lama;
  dengan kondisi → `kondisi` hanya untuk rusak/second; modal dirender dengan saklar hidup/mati.

## F. v1.8.1 — Dashboard: aset stok normal, kunci aset bulanan, kerugian (2026-12-14)

Hanya panel gudang; tidak ada endpoint API yang berubah, teknisi & billing tidak terlibat.

- **Total Asset** = `Σ harga_beli × stok` (stok normal) barang aktif. Stok rusak, second, dan barang hilang tidak dihitung.
- **Kunci bulanan**: tabel baru `aset_bulanan` (migrasi `2026_12_16_000001`). `php artisan aset:kunci` mencatat bulan lalu
  (aset, second, rusak, hilang) satu kali; periode yang sudah terkunci tidak ditimpa. Terjadwal **tiap hari 00:05** (bukan
  hanya tanggal 1) supaya bila server mati saat pergantian bulan, kunci tetap dibuat saat server menyala (`dicatat_pada`
  menunjukkan kapan; angka stok = saat itu). Opsi `--periode=YYYY-MM` dan `--dry-run`.
- **Dashboard**: bulan lewat yang terkunci memakai angka kunci; bulan lewat tanpa kunci (semua bulan sebelum v1.8.1)
  memakai nilai saat ini dengan badge "Belum dikunci"; bulan berjalan = live. Kartu baru Barang Rusak dan Barang Hilang.
  Persen aset dibanding kunci bulan lalu. Perbaikan persen & validasi bulan/tahun ([KNOWN_ISSUES](KNOWN_ISSUES.md) B21–B23).
- Kode: `Support/AsetGudang`, `Console/Commands/KunciAsetBulanan`, `Models/AsetBulanan`, `AdminBerandaController@index`,
  `admin/beranda`, `admin/partials/banding_bulan`.

**Deploy:** `php artisan migrate` lalu pastikan cron server menjalankan `php artisan schedule:run` tiap menit (tanpa cron,
kunci bulanan tidak pernah terjadi — bisa juga dijalankan manual `php artisan aset:kunci` setiap awal bulan).
Opsional: `php artisan aset:kunci --periode=<bulan berjalan>` tidak disarankan (angka bukan akhir bulan).
Rollback: `php artisan migrate:rollback --step=1` (hanya tabel `aset_bulanan`) dan kembalikan file di atas.

**Uji (clone):** render dashboard untuk superadmin/admin/staff × bulan berjalan / bulan terkunci / bulan lewat tanpa kunci /
parameter tidak valid; `aset:kunci` dua kali → kedua kali "tidak diubah"; stok rusak & mutasi hilang uji tampil di kartu;
semua di dalam transaksi yang di-rollback (aset_bulanan, mutasi_stok, stok_rusak kembali 0). `:8000/login`, `/api/ping`,
`:8080/login`, `:8081/login` → 200.
