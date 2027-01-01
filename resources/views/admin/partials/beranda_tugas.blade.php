{{-- Pekerjaan yang menunggu user ini (Support/Beranda::perluTindakan). --}}
@if ($perluTindakan)
<div class="db-judul-bagian"><h2>Perlu ditindaklanjuti</h2></div>
<div class="db-tugas">
    @foreach ($perluTindakan as $t)
    <a href="{{ $t['url'] }}">
        <span class="avatar flex-shrink-0"><span class="avatar-initial rounded bg-label-{{ $t['warna'] }}"><i class="bx {{ $t['ikon'] }}"></i></span></span>
        <span><strong>{{ $t['judul'] }}</strong><span class="db-redup">{{ $t['ket'] }}</span></span>
        <span class="jumlah db-angka">{{ $t['jumlah'] }}</span>
    </a>
    @endforeach
</div>
@else
<div class="db-beres"><i class="bx bx-check-circle text-success fs-4"></i><span>Tidak ada pekerjaan yang menunggu Anda.</span></div>
@endif
