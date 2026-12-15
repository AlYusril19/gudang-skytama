{{-- Persen perubahan vs bulan sebelumnya. null = bulan sebelumnya 0/belum ada acuan, jadi persen tidak bisa dihitung. --}}
@if (is_null($nilai))
    <small class="text-muted fw-semibold">{{ $kosong ?? 'Bulan lalu Rp 0' }}</small>
@elseif ($nilai >= 0)
    <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> {{ $nilai }}%</small>
@else
    <small class="text-danger fw-semibold"><i class="bx bx-down-arrow-alt"></i> {{ $nilai }}%</small>
@endif
