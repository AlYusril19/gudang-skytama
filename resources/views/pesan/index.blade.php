@extends('layouts.app_sneat')

@section('content')
@php($saya = auth()->user())
<div class="card pesan-wadah">
  <div class="row g-0 h-100">
    {{-- Kolom kiri: daftar percakapan --}}
    <div class="col-md-4 border-end d-flex flex-column pesan-kiri {{ $aktif ? 'd-none d-md-flex' : '' }}">
      <div class="p-3 border-bottom">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h5 class="mb-0">Pesan</h5>
          <span class="badge bg-label-secondary" title="Isi pesan disimpan terenkripsi; hanya Anda dan lawan bicara yang bisa membacanya di panel."><i class="bx bx-lock-alt"></i> Terenkripsi</span>
        </div>
        <form method="POST" id="formMulai" action="#" class="m-0">
          @csrf
          <label for="pilihKontak" class="form-label small text-muted mb-1">Pesan baru ke</label>
          <select id="pilihKontak" class="form-select form-select-sm">
            <option value="">Pilih user…</option>
            @foreach ($kontak as $k)
              <option value="{{ route('pesan.mulai', $k->id) }}">{{ $k->name }} ({{ $k->role }})</option>
            @endforeach
          </select>
        </form>
      </div>
      <div class="list-group list-group-flush flex-grow-1 overflow-auto">
        @forelse ($daftar as $d)
          @php($p = $d['percakapan'])
          <a href="{{ route('pesan.show', $p) }}" class="list-group-item list-group-item-action d-flex gap-2 align-items-center py-2 {{ $aktif && $aktif->id === $p->id ? 'active' : '' }}">
            @include('pesan._avatar', ['orang' => $d['lawan']])
            <span class="flex-grow-1 overflow-hidden">
              <span class="d-flex justify-content-between">
                <span class="fw-semibold text-truncate">{{ $d['lawan']->name ?? 'User terhapus' }}</span>
                <small class="text-nowrap ms-2 {{ $aktif && $aktif->id === $p->id ? '' : 'text-muted' }}">{{ $p->terakhir_at?->format('d/m H:i') }}</small>
              </span>
              <span class="d-flex justify-content-between">
                <small class="text-truncate {{ $aktif && $aktif->id === $p->id ? '' : 'text-muted' }}">{{ \App\Support\PesanPribadi::cuplikan($d['terakhir'], $saya->id) }}</small>
                @if ($d['belum'])<span class="badge rounded-pill bg-danger ms-2">{{ $d['belum'] }}</span>@endif
              </span>
            </span>
          </a>
        @empty
          <div class="p-4 text-center text-muted small">Belum ada percakapan. Pilih user di atas untuk mulai.</div>
        @endforelse
      </div>
    </div>

    {{-- Kolom kanan: isi percakapan --}}
    <div class="col-md-8 d-flex flex-column pesan-kanan {{ $aktif ? '' : 'd-none d-md-flex' }}">
      @if ($aktif)
        <div class="p-3 border-bottom d-flex align-items-center gap-2">
          <a href="{{ route('pesan.index') }}" class="btn btn-sm btn-icon btn-outline-secondary d-md-none" aria-label="Kembali"><i class="bx bx-chevron-left"></i></a>
          @include('pesan._avatar', ['orang' => $lawan])
          <div>
            <div class="fw-semibold">{{ $lawan->name ?? 'User terhapus' }}</div>
            <small class="text-muted">{{ $lawan->role ?? '' }}</small>
          </div>
        </div>
        <div class="flex-grow-1 overflow-auto p-3 pesan-isi" id="isiPesan">
          @if ($pesan->isEmpty())
            <div class="text-center text-muted small mt-4" data-kosong>Belum ada pesan. Tulis pesan pertama di bawah.</div>
          @endif
          @foreach ($pesan as $m)
            @php($milikSaya = $m->pengirim_id === $saya->id)
            <div class="d-flex mb-2 {{ $milikSaya ? 'justify-content-end' : '' }}" data-id="{{ $m->id }}">
              <div class="gelembung {{ $milikSaya ? 'gelembung-saya' : 'gelembung-lawan' }}">
                <div class="gelembung-teks">{!! \App\Support\PesanPribadi::isiHtml($m->isi) !!}</div>
                <div class="gelembung-waktu">{{ $m->created_at->format('d/m H:i') }}@if ($milikSaya) <i class="bx {{ $m->dibaca_at ? 'bx-check-double' : 'bx-check' }}" data-centang></i>@endif</div>
              </div>
            </div>
          @endforeach
          <div id="akhir"></div>
        </div>
        <form method="POST" action="{{ route('pesan.kirim', $aktif) }}" class="p-3 border-top d-flex gap-2 align-items-end" id="formKirim">
          @csrf
          <textarea name="isi" id="isiBaru" class="form-control" rows="2" maxlength="{{ \App\Models\Pesan::MAKS_PANJANG }}" placeholder="Tulis pesan… (Enter kirim, Shift+Enter baris baru)" required>{{ old('isi') }}</textarea>
          <button type="submit" class="btn btn-primary" aria-label="Kirim"><i class="bx bx-send"></i></button>
        </form>
      @else
        <div class="flex-grow-1 d-flex flex-column justify-content-center align-items-center text-muted p-4 text-center">
          <i class="bx bx-chat mb-2" style="font-size: 3rem;"></i>
          <div>Pilih percakapan di kiri, atau mulai pesan baru.</div>
          <small class="mt-2">Isi pesan disimpan terenkripsi di database. Admin pun tidak bisa membacanya dari panel.</small>
        </div>
      @endif
    </div>
  </div>
</div>

<style>
  .pesan-wadah { height: calc(100vh - 190px); min-height: 460px; overflow: hidden; }
  .pesan-kiri, .pesan-kanan { height: 100%; min-height: 0; }
  .pesan-isi { background: rgba(67, 89, 113, .03); }
  .gelembung { max-width: 75%; padding: .5rem .75rem; border-radius: .75rem; }
  .gelembung-saya { background: rgb(var(--tm-u, 105, 108, 255)); color: #fff; border-bottom-right-radius: .2rem; }
  .gelembung-lawan { background: var(--tm-kartu, #fff); border: 1px solid var(--tm-garis, #e4e6e8); border-bottom-left-radius: .2rem; }
  .gelembung-teks { white-space: pre-wrap; word-break: break-word; }
  .gelembung-waktu { font-size: .7rem; opacity: .75; text-align: right; margin-top: 2px; }
  .list-group-item.active small { color: inherit; }
</style>
@endsection

@section('js')
<script>
  (function () {
    var pilih = document.getElementById('pilihKontak');
    if (pilih) {
      pilih.addEventListener('change', function () {
        if (!pilih.value) return;
        var f = document.getElementById('formMulai');
        f.action = pilih.value;
        f.submit();
      });
    }

    var isi = document.getElementById('isiPesan');
    var form = document.getElementById('formKirim');
    if (!isi || !form) return;

    var urlBaru = @json($aktif ? route('pesan.baru', $aktif) : null);
    var akhir = document.getElementById('akhir');
    function gulirBawah() { isi.scrollTop = isi.scrollHeight; }
    function idTerakhir() {
      var semua = isi.querySelectorAll('[data-id]');
      return semua.length ? parseInt(semua[semua.length - 1].getAttribute('data-id'), 10) : 0;
    }
    // Teks lewat textNode (tidak pernah dirender sebagai HTML); hanya tautan panel relatif yang jadi <a>.
    function isiTeks(el, teks) {
      var pola = /(^|\s)(\/(?:admin|komentar)\/[A-Za-z0-9\/_\-]+(?:#[A-Za-z0-9_\-]+)?)/g, m, akhirPos = 0;
      while ((m = pola.exec(teks)) !== null) {
        var mulai = m.index + m[1].length;
        el.appendChild(document.createTextNode(teks.slice(akhirPos, mulai)));
        var a = document.createElement('a'); a.href = m[2]; a.textContent = m[2];
        el.appendChild(a);
        akhirPos = mulai + m[2].length;
      }
      el.appendChild(document.createTextNode(teks.slice(akhirPos)));
    }
    function tambah(m) {
      if (isi.querySelector('[data-id="' + m.id + '"]')) return;
      var kosong = isi.querySelector('[data-kosong]');
      if (kosong) kosong.remove();
      var baris = document.createElement('div');
      baris.className = 'd-flex mb-2' + (m.saya ? ' justify-content-end' : '');
      baris.setAttribute('data-id', m.id);
      var g = document.createElement('div');
      g.className = 'gelembung ' + (m.saya ? 'gelembung-saya' : 'gelembung-lawan');
      var t = document.createElement('div');
      t.className = 'gelembung-teks';
      isiTeks(t, m.isi);
      var w = document.createElement('div');
      w.className = 'gelembung-waktu';
      w.textContent = m.waktu + ' ';
      if (m.saya) {
        var c = document.createElement('i');
        c.className = 'bx ' + (m.dibaca ? 'bx-check-double' : 'bx-check');
        c.setAttribute('data-centang', '');
        w.appendChild(c);
      }
      g.appendChild(t); g.appendChild(w); baris.appendChild(g);
      isi.insertBefore(baris, akhir);
    }
    gulirBawah();

    var area = document.getElementById('isiBaru');
    area.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.submit(); }
    });
    area.focus();

    var mengirim = false;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (mengirim || !area.value.trim()) return;
      mengirim = true;
      fetch(form.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form),
        credentials: 'same-origin'
      }).then(function (r) {
        return r.json().then(function (d) { return { ok: r.ok, d: d }; });
      }).then(function (h) {
        if (!h.ok) { alert(h.d.message || 'Pesan gagal dikirim.'); return; }
        tambah(h.d.pesan); area.value = ''; gulirBawah();
        // Pesan pertama di percakapan baru: muat ulang supaya percakapan muncul di daftar kiri.
        if (!document.querySelector('.pesan-kiri .list-group-item.active')) location.reload();
      }).catch(function () { alert('Pesan gagal dikirim. Periksa koneksi.'); })
        .finally(function () { mengirim = false; area.focus(); });
    });

    // Polling 10 detik saat tab terlihat: pesan baru + centang dibaca.
    setInterval(function () {
      if (document.hidden) return;
      fetch(urlBaru + '?setelah=' + idTerakhir(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          var dekat = isi.scrollHeight - isi.scrollTop - isi.clientHeight < 80;
          d.pesan.forEach(tambah);
          if (d.pesan.length && dekat) gulirBawah();
          isi.querySelectorAll('[data-centang]').forEach(function (c) {
            var id = parseInt(c.closest('[data-id]').getAttribute('data-id'), 10);
            if (id <= d.dibaca_sampai) c.className = 'bx bx-check-double';
          });
          document.querySelectorAll('[data-badge-pesan]').forEach(function (b) {
            b.hidden = !d.belum_total; b.textContent = d.belum_total > 99 ? '99+' : d.belum_total;
          });
        }).catch(function () {});
    }, 10000);
  })();
</script>
@endsection
