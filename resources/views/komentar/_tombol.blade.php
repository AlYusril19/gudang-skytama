{{--
  v1.14: tombol diskusi di kolom Aksi (membuka popup). Param: $jenis, $subjek, $komentar (Collection terbaru dulu,
  eager-load user), $detail (URL detail, opsional). Ada komentar → ikon berwarna + badge jumlah; tooltip = komentar terbaru.
--}}
@php($n = $komentar->count())
@php($terbaru = $komentar->first())
<button type="button" class="aksi-btn {{ $n ? 'aksi-btn-aktif' : '' }}"
        data-diskusi-url="{{ route('komentar.show', [$jenis, $subjek->getKey()]) }}"
        data-diskusi-label="{{ \App\Support\Diskusi::label($subjek) }}"
        data-diskusi-detail="{{ $detail ?? \App\Support\Diskusi::urlData($subjek) }}"
        data-bs-toggle="tooltip" data-bs-placement="top"
        title="{{ $n ? $n . ' komentar · ' . ($terbaru->user->name ?? 'User') . ': ' . \Illuminate\Support\Str::limit($terbaru->isi, 70) : 'Mulai diskusi' }}"
        aria-label="{{ $n ? 'Buka diskusi (' . $n . ' komentar)' : 'Mulai diskusi' }}">
  <i class="bx bx-message-rounded-dots"></i>
  <span class="aksi-jumlah" @if (! $n) hidden @endif>{{ $n }}</span>
</button>
