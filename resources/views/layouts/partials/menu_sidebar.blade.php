{{--
  Menu sidebar panel gudang, dipakai layouts.app_sneat dan layouts.app_sneat_client (Beranda Staff),
  supaya semua halaman menampilkan menu yang sama. Tiap item tampil sesuai izin role
  (HakAksesGudang, diatur superadmin di menu Hak Akses); judul kelompok hanya tampil bila ada isinya.
--}}
@php
    $u = auth()->user();
    $bisa = fn (string ...$izin) => collect($izin)->contains(fn ($k) => $u->can($k));

    $adaGudang = $bisa('barang.lihat', 'kategori.kelola', 'stok_kondisi.lihat', 'barang_hilang.lihat');
    $adaPengajuan = $bisa('penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'); // v1.13
    $adaTransaksi = $adaPengajuan || $bisa('pembelian.lihat', 'penjualan.lihat', 'barang_masuk.lihat', 'barang_keluar.lihat', 'order.lihat', 'katalog.atur', 'pembayaran.lihat');
    $adaMaster = $bisa('customer.kelola', 'supplier.kelola', 'kas_rekening.kelola');
    $bisaSettingBot = $u->can('setting.bot') && $u->can('setting.kelola');
    $adaSistem = $bisa('user.kelola', 'server.kesehatan') || $bisaSettingBot || $u->role === 'superadmin';
@endphp
<ul class="menu-inner py-1">
  {{-- Beranda --}}
  @can('dashboard.lihat')
  <li class="menu-item {{ \Route::is('dashboard.index') ? 'active' : '' }}">
    <a href="{{ route('dashboard.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-home-circle"></i>
      <div>Dashboard</div>
    </a>
  </li>
  @endcan
  {{-- Beranda Staff hanya untuk role yang dicentang izinnya (bawaan: staff); tidak tampil di superadmin. --}}
  @if (\App\Support\HakAksesGudang::diberikanKeRole($u, 'beranda.staff'))
  <li class="menu-item {{ \Route::is('operator.index') ? 'active' : '' }}">
    <a href="{{ route('operator.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-home"></i>
      <div>Beranda Staff</div>
    </a>
  </li>
  @endif

  {{-- Gudang --}}
  @if ($adaGudang)
  <li class="menu-header small text-uppercase"><span class="menu-header-text">Gudang</span></li>
  @if ($bisa('barang.lihat', 'kategori.kelola'))
  <li class="menu-item {{ \Route::is('barang.*') || \Route::is('kategori.*') ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
      <i class="menu-icon tf-icons bx bx-package"></i>
      <div>Data Barang</div>
    </a>
    <ul class="menu-sub">
      @can('barang.lihat')
      <li class="menu-item {{ \Route::is('barang.*') ? 'active' : '' }}">
        <a href="{{ route('barang.index') }}" class="menu-link"><div>Daftar Barang</div></a>
      </li>
      @endcan
      @can('kategori.kelola')
      <li class="menu-item {{ \Route::is('kategori.*') ? 'active' : '' }}">
        <a href="{{ route('kategori.index') }}" class="menu-link"><div>Kategori</div></a>
      </li>
      @endcan
    </ul>
  </li>
  @endif
  @if ($bisa('stok_kondisi.lihat', 'barang_hilang.lihat'))
  <li class="menu-item {{ \Route::is('stok-kondisi.*') || \Route::is('barang-hilang.*') ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
      <i class="menu-icon tf-icons bx bx-error-alt"></i>
      <div>Kondisi Stok</div>
    </a>
    <ul class="menu-sub">
      @can('stok_kondisi.lihat')
      <li class="menu-item {{ \Route::is('stok-kondisi.*') ? 'active' : '' }}">
        <a href="{{ route('stok-kondisi.index') }}" class="menu-link"><div>Stok Rusak &amp; Second</div></a>
      </li>
      @endcan
      @can('barang_hilang.lihat')
      <li class="menu-item {{ \Route::is('barang-hilang.*') ? 'active' : '' }}">
        <a href="{{ route('barang-hilang.index') }}" class="menu-link"><div>Barang Hilang</div></a>
      </li>
      @endcan
    </ul>
  </li>
  @endif
  @endif

  {{-- Transaksi --}}
  @if ($adaTransaksi)
  <li class="menu-header small text-uppercase"><span class="menu-header-text">Transaksi</span></li>
  @if ($bisa('penjualan.lihat', 'barang_keluar.lihat'))
  <li class="menu-item {{ \Route::is('penjualan.*') ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
      <i class="menu-icon tf-icons bx bx-upload"></i>
      <div>Penjualan</div>
    </a>
    <ul class="menu-sub">
      @can('penjualan.lihat')
      <li class="menu-item {{ \Route::is('penjualan.*') && ! \Route::is('penjualan.indexBarangKeluar') ? 'active' : '' }}">
        <a href="{{ route('penjualan.index') }}" class="menu-link"><div>Daftar Penjualan</div></a>
      </li>
      @endcan
      @can('barang_keluar.lihat')
      <li class="menu-item {{ \Route::is('penjualan.indexBarangKeluar') ? 'active' : '' }}">
        <a href="{{ route('penjualan.indexBarangKeluar') }}" class="menu-link"><div>Barang Keluar</div></a>
      </li>
      @endcan
    </ul>
  </li>
  @endif
  @if ($bisa('pembelian.lihat', 'barang_masuk.lihat'))
  <li class="menu-item {{ \Route::is('pembelian.*') ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
      <i class="menu-icon tf-icons bx bx-download"></i>
      <div>Pembelian</div>
    </a>
    <ul class="menu-sub">
      @can('pembelian.lihat')
      <li class="menu-item {{ \Route::is('pembelian.*') && ! \Route::is('pembelian.indexBarangMasuk') ? 'active' : '' }}">
        <a href="{{ route('pembelian.index') }}" class="menu-link"><div>Daftar Pembelian</div></a>
      </li>
      @endcan
      @can('barang_masuk.lihat')
      <li class="menu-item {{ \Route::is('pembelian.indexBarangMasuk') ? 'active' : '' }}">
        <a href="{{ route('pembelian.indexBarangMasuk') }}" class="menu-link"><div>Barang Masuk</div></a>
      </li>
      @endcan
    </ul>
  </li>
  @endif
  {{-- v1.13: pengajuan operator; penyetuju melihat semua, pengaju melihat miliknya --}}
  @if ($adaPengajuan)
  @php($pengajuanMenunggu = \App\Support\Pengajuan::jumlahMenunggu($u))
  <li class="menu-item {{ \Route::is('pengajuan.*') ? 'active' : '' }}">
    <a href="{{ route('pengajuan.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-check-shield"></i>
      <div>{{ $u->can('transaksi.setujui') ? 'Persetujuan Transaksi' : 'Pengajuan Saya' }}</div>
      @if ($pengajuanMenunggu)<span class="badge rounded-pill bg-warning ms-auto">{{ $pengajuanMenunggu }}</span>@endif
    </a>
  </li>
  @endif
  {{-- v1.15: piutang & hutang milik gudang --}}
  @can('pembayaran.lihat')
  <li class="menu-item {{ \Route::is('tagihan.*') ? 'active' : '' }}">
    <a href="{{ route('tagihan.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-wallet"></i>
      <div>Tagihan Gudang</div>
    </a>
  </li>
  @endcan
  {{-- v1.9: katalog online B2B --}}
  @if ($bisa('order.lihat', 'katalog.atur'))
  @php($orderBaru = $u->can('order.lihat') ? \App\Models\KatalogOrder::where('status', 'baru')->count() : 0)
  <li class="menu-item {{ \Route::is('katalog-order.*') || \Route::is('katalog-setting.*') ? 'active open' : '' }}">
    <a href="javascript:void(0);" class="menu-link menu-toggle">
      <i class="menu-icon tf-icons bx bx-store-alt"></i>
      <div>Katalog Online</div>
      @if ($orderBaru)<span class="badge rounded-pill bg-danger ms-auto">{{ $orderBaru }}</span>@endif
    </a>
    <ul class="menu-sub">
      @can('order.lihat')
      <li class="menu-item {{ \Route::is('katalog-order.*') ? 'active' : '' }}">
        <a href="{{ route('katalog-order.index') }}" class="menu-link"><div>Order Masuk</div></a>
      </li>
      @endcan
      @can('katalog.atur')
      <li class="menu-item {{ \Route::is('katalog-setting.*') ? 'active' : '' }}">
        <a href="{{ route('katalog-setting.index') }}" class="menu-link"><div>Setting Katalog</div></a>
      </li>
      @endcan
      <li class="menu-item">
        <a href="{{ route('katalog.index') }}" class="menu-link" target="_blank" rel="noopener">
          <div>Buka Katalog</div><i class="bx bx-link-external ms-auto"></i>
        </a>
      </li>
    </ul>
  </li>
  @endif
  @endif

  {{-- Master data: satu halaman per item, jadi tautan langsung (bukan dropdown berisi satu) --}}
  @if ($adaMaster)
  <li class="menu-header small text-uppercase"><span class="menu-header-text">Master Data</span></li>
  @can('customer.kelola')
  <li class="menu-item {{ \Route::is('customer.*') ? 'active' : '' }}">
    <a href="{{ route('customer.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-group"></i>
      <div>Customer</div>
    </a>
  </li>
  @endcan
  @can('supplier.kelola')
  <li class="menu-item {{ \Route::is('supplier.*') ? 'active' : '' }}">
    <a href="{{ route('supplier.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-store"></i>
      <div>Supplier</div>
    </a>
  </li>
  @endcan
  @can('kas_rekening.kelola')
  <li class="menu-item {{ \Route::is('kas-rekening.*') ? 'active' : '' }}">
    <a href="{{ route('kas-rekening.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-credit-card"></i>
      <div>Kas &amp; Rekening</div>
    </a>
  </li>
  @endcan
  @endif

  {{-- Pengaturan sistem --}}
  @if ($adaSistem)
  <li class="menu-header small text-uppercase"><span class="menu-header-text">Pengaturan</span></li>
  @can('user.kelola')
  <li class="menu-item {{ \Route::is('users.*') ? 'active' : '' }}">
    <a href="{{ route('users.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-user-circle"></i>
      <div>Daftar Akun</div>
    </a>
  </li>
  @endcan
  @if ($u->role === 'superadmin')
  <li class="menu-item {{ \Route::is('hak-akses.*') ? 'active' : '' }}">
    <a href="{{ route('hak-akses.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-key"></i>
      <div>Hak Akses Role</div>
    </a>
  </li>
  @endif
  @if ($u->role === 'superadmin')
  <li class="menu-item {{ \Route::is('integrasi-finance.*') ? 'active' : '' }}">
    <a href="{{ route('integrasi-finance.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-link"></i>
      <div>Integrasi Finance</div>
    </a>
  </li>
  @endif
  {{-- Setting Bot: izin setting.bot (bawaan hanya superadmin, sama seperti dulu). --}}
  @if ($bisaSettingBot)
  <li class="menu-item {{ \Route::is('setting.*') ? 'active' : '' }}">
    <a href="{{ route('setting.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-bot"></i>
      <div>Setting Bot</div>
    </a>
  </li>
  @endif
  {{-- Kesehatan Server: izin server.kesehatan (bawaan hanya superadmin). --}}
  @can('server.kesehatan')
  <li class="menu-item {{ \Route::is('kesehatan-server.*') ? 'active' : '' }}">
    <a href="{{ route('kesehatan-server.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-pulse"></i>
      <div>Kesehatan Server</div>
    </a>
  </li>
  @endcan
  @endif

  {{-- Akun sendiri: semua role --}}
  <li class="menu-header small text-uppercase"><span class="menu-header-text">Akun</span></li>
  <li class="menu-item {{ \Route::is('profil.*') ? 'active' : '' }}">
    <a href="{{ route('profil.edit') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-user"></i>
      <div>Profil Saya</div>
    </a>
  </li>
  {{-- v1.10: pesan pribadi (semua role yang login web) + notifikasi diskusi --}}
  @php($belumPesan = \App\Support\PesanPribadi::badge($u->id))
  <li class="menu-item {{ \Route::is('pesan.*') ? 'active' : '' }}">
    <a href="{{ route('pesan.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-chat"></i>
      <div>Pesan</div>
      <span class="badge rounded-pill bg-danger ms-auto" data-badge-pesan @if (! $belumPesan) hidden @endif>{{ $belumPesan > 99 ? '99+' : $belumPesan }}</span>
    </a>
  </li>
  <li class="menu-item {{ \Route::is('notifikasi.*') ? 'active' : '' }}">
    <a href="{{ route('notifikasi.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-bell"></i>
      <div>Notifikasi</div>
    </a>
  </li>
  {{-- v1.11: panduan pemakaian (semua role) --}}
  <li class="menu-item {{ \Route::is('panduan.*') ? 'active' : '' }}">
    <a href="{{ route('panduan.index') }}" class="menu-link">
      <i class="menu-icon tf-icons bx bx-book-open"></i>
      <div>Panduan</div>
    </a>
  </li>
</ul>
