{{--
  Diskusi terbuka pada satu data (v1.10). Param: $subjek (model), $utas (Diskusi::utas), $jenis (kunci Diskusi::JENIS).
  Dipakai di detail barang/penjualan/pembelian/pengajuan, halaman komentar.show, dan popup diskusi ($popup = true:
  kirim/hapus lewat AJAX, isi popup disegarkan tanpa pindah halaman). Siapa pun yang boleh melihat datanya boleh menulis.
--}}
@php($saya = auth()->user())
@php($popup = $popup ?? false)
@php($tagCepat = \App\Support\Diskusi::tagCepat($subjek, $saya))
<div class="diskusi" @unless ($popup) id="diskusi" @endunless>
  {{-- v1.14: tampilan gaya Sneat — daftar komentar + kotak tulis dengan Tag cepat dan saklar Privat --}}
  @if ($utas->isEmpty())
    <div class="text-center py-3 mb-3">
      <div class="avatar avatar-md mx-auto mb-2"><span class="avatar-initial rounded-circle bg-label-primary"><i class="bx bx-message-rounded-dots fs-4"></i></span></div>
      <h6 class="mb-1">Belum ada diskusi</h6>
      <small class="text-muted">Tulis catatan untuk rekan, ketik <b>@</b> untuk menandai user.</small>
    </div>
  @else
    <ul class="list-unstyled diskusi-daftar mb-3">
      @foreach ($utas as $k)
        <li class="d-flex gap-3 diskusi-item" id="komentar-{{ $k->id }}">
          @include('pesan._avatar', ['orang' => $k->user, 'ukuran' => 36])
          <div class="flex-grow-1" style="min-width: 0">
            <div class="d-flex align-items-start gap-2">
              <div class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
                <h6 class="mb-0">{{ $k->user->name ?? 'User terhapus' }}</h6>
                @if ($k->user?->role)<span class="badge bg-label-secondary">{{ $k->user->role }}</span>@endif
                <small class="text-muted" title="{{ $k->created_at->format('d/m/Y H:i') }}">{{ $k->created_at->diffForHumans() }}</small>
              </div>
              @if (! $k->trashed() && $k->user_id === $saya->id)
                <div class="dropdown flex-shrink-0" style="margin-top: -.25rem">
                  <button type="button" class="aksi-btn aksi-btn-kecil dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Aksi komentar">
                    <i class="bx bx-dots-horizontal-rounded"></i>
                  </button>
                  <div class="dropdown-menu dropdown-menu-end">
                    <form method="POST" action="{{ route('komentar.destroy', $k->id) }}" class="m-0 diskusi-hapus" @if ($popup) data-ajax @endif>
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="dropdown-item text-danger"><i class="bx bx-trash me-2"></i> Hapus komentar</button>
                    </form>
                  </div>
                </div>
              @endif
            </div>
            @if ($k->trashed())
              <div class="text-muted fst-italic small mt-1">Komentar ini sudah dihapus penulisnya.</div>
            @else
              <div class="diskusi-isi mt-1">{!! $k->isiHtml() !!}</div>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  @endif

  <form method="POST" action="{{ route('komentar.store', [$jenis, $subjek->getKey()]) }}" class="diskusi-form" @if ($popup) data-ajax @endif
        data-url-pengguna="{{ route('komentar.pengguna', [$jenis, $subjek->getKey()]) }}">
    @csrf
    <div class="alert alert-danger py-2 small mb-2 diskusi-galat" role="alert" hidden></div>
    <div class="diskusi-composer border rounded position-relative">
      <textarea name="isi" class="form-control border-0 shadow-none" rows="3" maxlength="{{ \App\Models\Komentar::MAKS_PANJANG }}" required
                placeholder="Tulis komentar… ketik @ untuk menandai user" aria-label="Komentar">{{ $popup ? '' : old('isi') }}</textarea>
      <div class="list-group position-absolute shadow diskusi-saran" hidden></div>
      @if ($tagCepat->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-1 px-3 pb-2">
          <small class="text-muted me-1">Tag cepat</small>
          @foreach ($tagCepat as $t)
            <button type="button" class="badge badge-nama rounded-pill border-0 {{ $t['peran'] === 'pembuat' ? 'bg-label-success' : 'bg-label-primary' }} diskusi-tag-cepat"
                    data-id="{{ $t['id'] }}" data-name="{{ $t['name'] }}"
                    data-bs-toggle="tooltip" title="Tandai {{ $t['name'] }} ({{ $t['peran'] === 'pembuat' ? 'pembuat data ini' : $t['peran'] }})">&#64;{{ $t['name'] }}</button>
          @endforeach
        </div>
      @endif
      <div data-mention-terpilih></div>
      <div class="d-flex justify-content-between align-items-center gap-2 border-top px-3 py-2">
        <div class="form-check form-switch mb-0" data-bs-toggle="tooltip" title="Privat: hanya user yang di-tag yang menerima, lewat Pesan pribadi">
          <input class="form-check-input" type="checkbox" role="switch" name="privat" value="1" id="privat-{{ $jenis }}-{{ $subjek->getKey() }}{{ $popup ? '-p' : '' }}" @checked(! $popup && old('privat'))>
          <label class="form-check-label small" for="privat-{{ $jenis }}-{{ $subjek->getKey() }}{{ $popup ? '-p' : '' }}"><i class="bx bx-lock-alt"></i> Privat</label>
        </div>
        <button type="submit" class="btn btn-primary btn-sm" data-tombol-kirim><i class="bx bx-send me-1"></i> Kirim</button>
      </div>
    </div>
    <small class="text-muted d-block mt-2" data-keterangan-kirim
           data-publik="Tampil di diskusi ini. User yang di-tag mendapat notifikasi (dan Telegram bila ID Telegram terisi)."
           data-privat="Tidak tampil di diskusi. Dikirim ke Pesan pribadi user yang di-tag, lengkap dengan perihal dan tautan ke data ini.">Tampil di diskusi ini. User yang di-tag mendapat notifikasi (dan Telegram bila ID Telegram terisi).</small>
  </form>
</div>

@unless ($popup)
  @include('komentar._aset')
@endunless
