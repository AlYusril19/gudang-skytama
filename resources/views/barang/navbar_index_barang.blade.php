{{-- Tab Daftar Barang. Pencarian, kategori, dan urutan ikut terbawa; angkanya diperbarui barang-live.js. --}}
@php($tetap = request()->only('search', 'kategori', 'order_by', 'direction'))
@php($pilih = request()->has('stok_minimal') ? 'restok' : (request('status') ?: 'semua'))
<nav class="brg-tab" aria-label="Saring status barang">
    @foreach ([
        'semua' => ['Semua', []],
        'aktif' => ['Aktif', ['status' => 'aktif']],
        'arsip' => ['Arsip', ['status' => 'arsip']],
        'restok' => ['Re-Stok', ['stok_minimal' => 'stok_minimal']],
    ] as $kode => [$nama, $saring])
        <a href="{{ route('barang.index', $saring + $tetap) }}" class="{{ $pilih === $kode ? 'aktif' : '' }}" @if ($pilih === $kode) aria-current="page" @endif>
            {{ $nama }} <span data-jumlah="{{ $kode }}">{{ number_format($jumlah[$kode], 0, ',', '.') }}</span>
        </a>
    @endforeach
</nav>
