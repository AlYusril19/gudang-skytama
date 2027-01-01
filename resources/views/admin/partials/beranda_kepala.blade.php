{{-- Salam + aksi cepat; dipakai dashboard dan Beranda Staff (v1.16.1). --}}
<div class="db-kepala">
    <div>
        <h1>{{ \App\Support\Beranda::salam() }}, {{ auth()->user()->name }}</h1>
        <span class="db-redup">{{ now()->translatedFormat('l, j F Y') }} · {{ ucfirst(auth()->user()->role) }}</span>
    </div>
    @if ($aksiCepat)
    <div class="db-aksi">
        @foreach ($aksiCepat as [$nama, $ikon, $url])
            <a href="{{ $url }}" class="btn {{ $loop->first ? 'btn-primary' : 'btn-outline-primary' }}"><i class="bx {{ $ikon }} me-1"></i>{{ $nama }}</a>
        @endforeach
    </div>
    @endif
</div>
