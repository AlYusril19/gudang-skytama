{{-- CSS panel tampilan + tema user (v1.16). Harus paling akhir di <head>, setelah config.js; tema.css hanya dimuat bila user
     memilih selain bawaan (App\Support\Tema). --}}
<link rel="stylesheet" href="{{ asset('css/tampilan.css') }}?v={{ filemtime(public_path('css/tampilan.css')) }}" />
@if (\App\Support\Tema::dipakai())
@php $temaSaya = \App\Support\Tema::milik(); @endphp
<link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ filemtime(public_path('css/tema.css')) }}" id="temaCss" />
<script>
  // warna grafik (ApexCharts) mengikuti tema
  config.colors.primary = '{{ vsprintf('#%02x%02x%02x', \App\Support\Tema::turunan($temaSaya['warna'])['u']) }}';
  if ('{{ $temaSaya['tema'] }}' === 'gelap' || ('{{ $temaSaya['tema'] }}' === 'sistem' && matchMedia('(prefers-color-scheme: dark)').matches)) {
    Object.assign(config.colors, { white: '#2b2f42', headingColor: '#d9dfec', axisColor: '#95a1b7', borderColor: '#434960' });
  }
</script>
@endif
