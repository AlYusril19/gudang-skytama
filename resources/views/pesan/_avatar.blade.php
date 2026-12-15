{{-- Avatar kecil: foto profil atau inisial. Param: $orang (User|null), $ukuran (px, bawaan 38). --}}
@php($ukuran = $ukuran ?? 38)
<span class="avatar flex-shrink-0" style="width: {{ $ukuran }}px; height: {{ $ukuran }}px;">
  @if ($orang && $orang->photo)
    <img src="{{ \Illuminate\Support\Facades\Storage::url($orang->photo) }}" alt="" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
  @else
    <span class="avatar-initial rounded-circle bg-label-primary" style="font-size: {{ max(11, intdiv($ukuran, 3)) }}px;">{{ $orang ? mb_strtoupper(mb_substr(trim($orang->name), 0, 1)) : '?' }}</span>
  @endif
</span>
