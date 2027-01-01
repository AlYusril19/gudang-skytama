{{-- v1.14: gaya bersama tabel data & diskusi. Warna mengikuti token Sneat (primary #696cff, teks #697a8d). --}}
@once
<style>
  /* Tombol aksi: kotak 32px sudut 8px, latar abu tipis — seragam untuk lihat, menu, diskusi. */
  .aksi-btn {
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px; border-radius: 8px; border: 0;
    background: rgba(133, 146, 163, .1); color: var(--tm-teks, #697a8d); font-size: 1.15rem;
    transition: background-color .15s, color .15s;
  }
  .aksi-btn:hover, .aksi-btn:focus-visible, .aksi-btn.show { background: rgba(var(--tm-u, 105, 108, 255), .14); color: var(--tm-utama-teks, #696cff); }
  .aksi-btn:focus-visible { outline: 2px solid rgb(var(--tm-u, 105, 108, 255)); outline-offset: 2px; }
  .aksi-btn-kecil { width: 28px; height: 28px; font-size: 1rem; background: transparent; }
  .aksi-btn.text-danger:hover { background: rgba(255, 62, 29, .12); color: #ff3e1d !important; }
  /* Rangkaian aksi per baris: [diskusi] [detail] [menu]. Diskusi berwarna + badge jumlah bila sudah ada komentar. */
  .aksi-grup { display: inline-flex; align-items: center; gap: .375rem; }
  .aksi-btn { position: relative; }
  .aksi-btn-aktif { background: rgba(var(--tm-u, 105, 108, 255), .14); color: var(--tm-utama-teks, #696cff); }
  .aksi-jumlah {
    position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; padding: 0 5px;
    border-radius: 999px; border: 2px solid var(--tm-kartu, #fff); background: rgb(var(--tm-u, 105, 108, 255)); color: #fff;
    font-size: .65rem; font-weight: 600; line-height: 14px; text-align: center;
  }

  /* Filter pencarian aktif yang bisa dihapus. */
  .chip-filter {
    display: inline-flex; align-items: center; gap: .35rem; padding: .35rem .5rem .35rem .75rem;
    border-radius: 999px; background: var(--tm-latar, #f5f5f9); color: var(--tm-judul, #566a7f); font-size: .875rem; text-decoration: none;
  }
  .chip-filter:hover { background: rgba(255, 62, 29, .1); color: #ff3e1d; }

  .badge-lainnya {
    display: inline-block; padding: .15rem .5rem; border-radius: 999px; background: var(--tm-latar, #f0f2f4);
    color: var(--tm-teks, #697a8d); font-size: .75rem; font-weight: 500; cursor: help;
  }
  .tabel-transaksi > :not(caption) > * > * { padding-top: .85rem; padding-bottom: .85rem; }
  .tabel-transaksi td { vertical-align: middle; }
  .tabel-transaksi .nama-barang { max-width: 220px; }
  /* Layar HP: No. transaksi sudah tautan ke detail, jadi tombol mata disembunyikan dan sel dirapatkan supaya Aksi tetap terlihat. */
  @media (max-width: 575.98px) {
    .tabel-transaksi > :not(caption) > * > * { padding-left: .5rem; padding-right: .5rem; }
    .tabel-transaksi .aksi-detail { display: none; }
    .tabel-transaksi .avatar-sm { display: none; }
  }
</style>
@endonce
