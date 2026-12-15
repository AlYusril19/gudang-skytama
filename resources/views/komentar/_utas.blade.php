{{--
  Diskusi terbuka pada satu data (v1.10). Param: $subjek (model), $utas (Diskusi::utas), $jenis (kunci Diskusi::JENIS).
  Dipakai di detail barang dan halaman komentar.show. Siapa pun yang boleh melihat datanya boleh menulis di sini.
--}}
@php($saya = auth()->user())
<div class="diskusi" id="diskusi">
  <div class="diskusi-daftar mb-3">
    @forelse ($utas as $k)
      <div class="d-flex gap-2 mb-3" id="komentar-{{ $k->id }}">
        @include('pesan._avatar', ['orang' => $k->user, 'ukuran' => 34])
        <div class="flex-grow-1">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <span class="fw-semibold">{{ $k->user->name ?? 'User terhapus' }}</span>
              <small class="text-muted ms-1">{{ $k->user->role ?? '' }}</small>
              <small class="text-muted ms-1" title="{{ $k->created_at->format('d/m/Y H:i') }}">· {{ $k->created_at->diffForHumans() }}</small>
            </div>
            @if (! $k->trashed() && $k->user_id === $saya->id)
              <form method="POST" action="{{ route('komentar.destroy', $k->id) }}" onsubmit="return confirm('Hapus komentar ini?');" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus komentar saya"><i class="bx bx-trash"></i></button>
              </form>
            @endif
          </div>
          @if ($k->trashed())
            <div class="text-muted fst-italic small">Komentar ini sudah dihapus penulisnya.</div>
          @else
            <div class="diskusi-isi">{!! $k->isiHtml() !!}</div>
          @endif
        </div>
      </div>
    @empty
      <div class="text-muted small">Belum ada diskusi. Tulis catatan untuk rekan, misalnya soal harga jual/beli atau stok; ketik <b>@</b> untuk menandai user.</div>
    @endforelse
  </div>

  <form method="POST" action="{{ route('komentar.store', [$jenis, $subjek->getKey()]) }}" class="diskusi-form position-relative"
        data-url-pengguna="{{ route('komentar.pengguna', [$jenis, $subjek->getKey()]) }}">
    @csrf
    <textarea name="isi" class="form-control mb-2" rows="3" maxlength="{{ \App\Models\Komentar::MAKS_PANJANG }}" required
              placeholder="Tulis komentar… ketik @ untuk menandai user" aria-label="Komentar">{{ old('isi') }}</textarea>
    <div class="list-group position-absolute shadow diskusi-saran" hidden></div>
    <div data-mention-terpilih></div>
    <div class="d-flex justify-content-between align-items-center">
      <small class="text-muted">User yang ditandai mendapat notifikasi (dan Telegram bila ID Telegram terisi).</small>
      <button type="submit" class="btn btn-primary btn-sm"><i class="bx bx-send me-1"></i> Kirim</button>
    </div>
  </form>
</div>

@once
<style>
  .diskusi-isi { white-space: normal; word-break: break-word; }
  .komentar-mention { color: #696cff; font-weight: 600; background: rgba(105,108,255,.1); border-radius: .25rem; padding: 0 .2rem; }
  .diskusi-saran { z-index: 1050; width: 280px; max-height: 240px; overflow-y: auto; top: 88px; left: 0; }
  :target { animation: sorotKomentar 2.5s ease-out; }
  @keyframes sorotKomentar { from { background: rgba(255, 171, 0, .25); } to { background: transparent; } }
</style>
<script>
  // Autocomplete @mention: cari user yang boleh melihat data ini, sisipkan "@Nama " + input tersembunyi mention[].
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.diskusi-form').forEach(function (form) {
      var area = form.querySelector('textarea');
      var saran = form.querySelector('.diskusi-saran');
      var wadahId = form.querySelector('[data-mention-terpilih]');
      var url = form.getAttribute('data-url-pengguna');
      var timer = null, awal = -1, pilihan = [], aktif = 0;

      function tutup() { saran.hidden = true; saran.innerHTML = ''; awal = -1; pilihan = []; }
      function tandai() {
        Array.prototype.forEach.call(saran.children, function (el, i) { el.classList.toggle('active', i === aktif); });
      }
      function pilih(u) {
        var pos = area.selectionStart;
        area.value = area.value.slice(0, awal) + '@' + u.name + ' ' + area.value.slice(pos);
        var kursor = awal + u.name.length + 2;
        area.setSelectionRange(kursor, kursor);
        if (!wadahId.querySelector('input[value="' + u.id + '"]')) {
          var h = document.createElement('input');
          h.type = 'hidden'; h.name = 'mention[]'; h.value = u.id;
          wadahId.appendChild(h);
        }
        tutup(); area.focus();
      }
      function tampil(list) {
        saran.innerHTML = ''; pilihan = list; aktif = 0;
        if (!list.length) { saran.hidden = true; return; }
        list.forEach(function (u) {
          var b = document.createElement('button');
          b.type = 'button'; b.className = 'list-group-item list-group-item-action py-1';
          b.textContent = u.name + ' (' + u.role + ')';
          b.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(u); });
          saran.appendChild(b);
        });
        tandai(); saran.hidden = false;
      }
      area.addEventListener('input', function () {
        var sebelum = area.value.slice(0, area.selectionStart);
        // Nama boleh berspasi ("@Uji S"): ambil sampai 30 huruf setelah @ di baris yang sama.
        var m = sebelum.match(/(^|\s)@([^\n@]{0,30})$/);
        if (!m) { tutup(); return; }
        awal = sebelum.length - m[2].length - 1;
        clearTimeout(timer);
        timer = setTimeout(function () {
          fetch(url + '?q=' + encodeURIComponent(m[2]), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : []; }).then(tampil).catch(tutup);
        }, 200);
      });
      area.addEventListener('keydown', function (e) {
        if (saran.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); aktif = (aktif + 1) % pilihan.length; tandai(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); aktif = (aktif - 1 + pilihan.length) % pilihan.length; tandai(); }
        else if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); pilih(pilihan[aktif]); }
        else if (e.key === 'Escape') { tutup(); }
      });
      area.addEventListener('blur', function () { setTimeout(tutup, 150); });
    });
  });
</script>
@endonce
