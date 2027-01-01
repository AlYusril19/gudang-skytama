{{--
  v1.16.3: kotak cari bar atas, dipakai layouts.app_sneat dan app_sneat_client. Hasil muncul saat mengetik (public/js/cari-global.js);
  Enter = halaman semua hasil. Halaman yang mengirim $route (Penjualan, Customer, dst.) tetap bisa disaring lewat baris
  "Saring daftar ini" (?search= seperti sebelumnya).
--}}
@php
    $cariSaring = $route ?? null;
    $cariNilai = \Route::is('cari.*') ? request('q') : ($cariSaring ? request('search') : '');
@endphp
<form action="{{ route('cari.index') }}" method="GET" role="search" class="cari-global" data-cari-global
      data-url="{{ route('cari.cepat') }}" data-saring="{{ $cariSaring }}" data-tersaring="{{ $cariSaring && request('search') ? 1 : '' }}">
  <i class="bx bx-search fs-4 lh-0" aria-hidden="true"></i>
  <input type="text" name="q" class="form-control border-0 shadow-none" value="{{ is_string($cariNilai) ? $cariNilai : '' }}"
         placeholder="Cari barang, transaksi, customer, menu…" aria-label="Cari di seluruh gudang" maxlength="80"
         autocomplete="off" autocapitalize="off" spellcheck="false" inputmode="search" enterkeyhint="search"
         role="combobox" aria-expanded="false" aria-autocomplete="list" aria-controls="cariHasil" />
  <kbd class="cari-pintas" title="Tekan Ctrl + K untuk mencari">Ctrl K</kbd>
  <div class="cari-panel" hidden>
    <div id="cariHasil" role="listbox" aria-label="Hasil pencarian" class="cari-daftar"></div>
    <div class="cari-kaki"><span data-cari-status role="status"></span><span class="cari-tombol"><kbd>↑</kbd> <kbd>↓</kbd> pilih, <kbd>Enter</kbd> buka, <kbd>Esc</kbd> tutup</span></div>
  </div>
</form>
<script src="{{ asset('js/cari-global.js') }}?v={{ filemtime(public_path('js/cari-global.js')) }}" defer></script>
