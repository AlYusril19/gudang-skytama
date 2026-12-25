# Dokumentasi Web Gudang

Dokumentasi teknis Web Gudang (Laravel 10): pendataan barang masuk/keluar, penjualan, pembelian,
user teknisi, hak akses, dan notifikasi Telegram. Versi kode: `Beta-v1.7.0`.

**Agent AI:** mulai dari [../CLAUDE.md](../CLAUDE.md) (aturan + cara uji), lalu
[CODE_MAP.md](CODE_MAP.md) untuk menemukan file. Dokumen lain dibaca hanya bagian yang perlu.

## Dokumen dan perannya

Setiap fakta punya satu dokumen sumber. Bila mengubah kode, perbarui dokumen sumbernya.

| Dokumen | Sumber kebenaran untuk | Jenis |
|---|---|---|
| [../CLAUDE.md](../CLAUDE.md) | Aturan owner, pola kode, cara uji, dokumen wajib diperbarui | Panduan kerja |
| [CODE_MAP.md](CODE_MAP.md) | Fitur → rute/controller/view/model/izin; endpoint → pemakai (teknisi/billing); resep perubahan | Peta kode |
| [API.md](API.md) | Kontrak 33 endpoint REST: autentikasi, parameter, contoh request/response, format error | Referensi |
| [API-FINANCE-V1.md](API-FINANCE-V1.md) | Kontrak API baca untuk web finance (v1.15) | Referensi |
| [RANCANGAN_PEMBAYARAN.md](RANCANGAN_PEMBAYARAN.md) | Keputusan & rancangan pembayaran gudang, urutan deploy v1.15, sisa pekerjaan untuk finance (§14) | Riwayat |
| [WEB_ROUTES.md](WEB_ROUTES.md) | Rute panel, endpoint AJAX internal, pencarian & paginasi, perilaku tiap fitur | Referensi |
| [DATABASE.md](DATABASE.md) | ERD, kolom tiap tabel, index, relasi model, seeder | Referensi |
| [HAK_AKSES.md](HAK_AKSES.md) | Katalog izin & bawaan per role, menu, login web, profil user | Referensi |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Teknologi, siklus request, alur stok & harga, integrasi teknisi, menjalankan lokal | Penjelasan |
| [KESEHATAN_SERVER.md](KESEHATAN_SERVER.md) | Kebutuhan server produksi & cara memeriksanya (`server:cek`, menu Kesehatan Server) | Deploy / server bermasalah |
| [KNOWN_ISSUES.md](KNOWN_ISSUES.md) | Bug & risiko beserta status (terbuka / diperbaiki / dibiarkan) | Daftar kerja |
| [CHANGES_v1.7.md](CHANGES_v1.7.md) | Alasan, keputusan owner, hasil uji, dan urutan deploy v1.7 | Riwayat |
| [CHANGES_v1.9.md](CHANGES_v1.9.md) | Katalog online B2B: keputusan owner, desain stok semu/ongkir/diskon mitra, hasil uji, deploy | Riwayat |
| [../CHANGELOG.md](../CHANGELOG.md) | Ringkasan per versi | Riwayat |

## Jalur baca per tugas

| Tugas | Baca |
|---|---|
| Memperbaiki bug di panel | CODE_MAP §2 → file yang ditunjuk → WEB_ROUTES §6 fitur itu |
| Menambah/mengubah endpoint API | CLAUDE.md §2 → CODE_MAP §4–5 → API.md bagian endpoint itu |
| Menambah izin atau halaman | CODE_MAP §5 → HAK_AKSES §1–2 |
| Mengubah stok/harga | ARCHITECTURE §6 → CODE_MAP §5 "Mengubah logika stok" |
| Menambah kolom/tabel | DATABASE.md → CODE_MAP §5 |
| Integrasi aplikasi baru ke gudang | API.md §2 Autentikasi → §13 Contoh alur |
| Deploy | CHANGES_v1.7 §E |

## Dokumentasi web lain yang memakai API gudang

- Teknisi: `C:\xampp\htdocs\teknisi-by-claude\docs\DOKUMENTASI.md` (§1 sistem luar, §15 aturan production).
- Billing: `C:\xampp\htdocs\billing - by Claude\docs\AI_GUIDELINES.md` dan `docs/README.md`.

Graf kode interaktif: `graphify-out/graph.html`; ringkasan `graphify-out/GRAPH_REPORT.md`
(dibuat sebelum v1.7 selesai, jadi file baru seperti `HakAksesGudang` mungkin belum ada di graf).
