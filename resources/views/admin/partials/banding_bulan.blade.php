{{-- Persen perubahan vs bulan sebelumnya. null = bulan sebelumnya 0/belum ada acuan, jadi persen tidak bisa dihitung.
     $netral: naik belum tentu baik (pembelian, perbaikan), jadi tidak diberi warna hijau/merah. --}}
@if (is_null($nilai))
    <small class="db-redup">{{ $kosong ?? 'Bulan lalu Rp 0' }}</small>
@else
    <small class="fw-semibold {{ ($netral ?? false) || $nilai == 0 ? 'db-redup' : ($nilai > 0 ? 'text-success' : 'text-danger') }}">
        @if ($nilai != 0)<i class="bx {{ $nilai > 0 ? 'bx-up-arrow-alt' : 'bx-down-arrow-alt' }}" aria-hidden="true"></i>@endif
        {{ $nilai == 0 ? 'Sama' : ($nilai > 0 ? 'Naik ' : 'Turun ') . number_format(abs($nilai), abs($nilai) < 10 ? 1 : 0, ',', '.') . '%' }}
    </small>
    <small class="db-redup">{{ $nilai == 0 ? 'dengan' : 'dari' }} {{ $acuan ?? 'bulan lalu' }}</small>
@endif
