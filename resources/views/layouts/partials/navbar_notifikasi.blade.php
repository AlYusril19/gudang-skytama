{{--
  v1.10: ikon Pesan (badge belum dibaca) + lonceng notifikasi diskusi, dipakai layouts.app_sneat
  dan layouts.app_sneat_client. Badge diperbarui berkala (60 detik) lewat rute pesan.jumlah.
  Bila tabel belum dimigrasi, ikon tetap tampil tanpa angka (halaman tidak error).
--}}
@php
    $navUser = auth()->user();
    $navPesan = \App\Support\PesanPribadi::badge($navUser->id);
    try {
        $navNotifJumlah = $navUser->unreadNotifications()->count();
        $navNotif = $navUser->notifications()->limit(8)->get();
    } catch (\Throwable $e) {
        $navNotifJumlah = 0;
        $navNotif = collect();
    }
@endphp
<li class="nav-item me-2">
  <a class="nav-link position-relative px-1" href="{{ route('pesan.index') }}" title="Pesan"
     aria-label="Pesan{{ $navPesan ? ", {$navPesan} belum dibaca" : '' }}">
    <i class="bx bx-chat bx-sm"></i>
    <span class="badge rounded-pill bg-danger badge-notif-nav" data-badge-pesan @if (! $navPesan) hidden @endif>{{ $navPesan > 99 ? '99+' : $navPesan }}</span>
  </a>
</li>
<li class="nav-item dropdown me-3">
  <a class="nav-link position-relative px-1 hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown"
     data-bs-auto-close="outside" title="Notifikasi" aria-label="Notifikasi{{ $navNotifJumlah ? ", {$navNotifJumlah} belum dibaca" : '' }}">
    <i class="bx bx-bell bx-sm"></i>
    <span class="badge rounded-pill bg-danger badge-notif-nav" data-badge-notif @if (! $navNotifJumlah) hidden @endif>{{ $navNotifJumlah > 99 ? '99+' : $navNotifJumlah }}</span>
  </a>
  <div class="dropdown-menu dropdown-menu-end p-0 lonceng-menu">
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
      <h6 class="mb-0">Notifikasi</h6>
      @if ($navNotifJumlah)
      <form method="POST" action="{{ route('notifikasi.bacaSemua') }}" class="m-0">
        @csrf
        <button type="submit" class="btn btn-link btn-sm p-0">Tandai semua dibaca</button>
      </form>
      @endif
    </div>
    <div class="lonceng-isi">
      @forelse ($navNotif as $n)
        <a href="{{ route('notifikasi.buka', $n->id) }}" class="dropdown-item d-flex gap-2 py-2 {{ $n->read_at ? '' : 'lonceng-baru' }}">
          <i class="bx {{ ($n->data['jenis'] ?? '') === 'mention' ? 'bx-at text-primary' : 'bx-message-rounded-dots text-info' }} mt-1"></i>
          <span class="flex-grow-1 text-wrap">
            <span class="d-block small fw-semibold">{{ $n->data['judul'] ?? 'Notifikasi' }}</span>
            <span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($n->data['isi'] ?? '', 90) }}</span>
            <span class="d-block small text-muted">{{ $n->created_at->diffForHumans() }}</span>
          </span>
        </a>
      @empty
        <div class="px-3 py-4 text-center text-muted small">Belum ada notifikasi.</div>
      @endforelse
    </div>
    <a href="{{ route('notifikasi.index') }}" class="d-block text-center small py-2 border-top">Lihat semua notifikasi</a>
  </div>
</li>
<style>
  .badge-notif-nav { position: absolute; top: 2px; right: -6px; font-size: .65rem; padding: .2em .45em; }
  .lonceng-menu { width: 340px; max-width: 92vw; }
  .lonceng-isi { max-height: 360px; overflow-y: auto; }
  .lonceng-baru { background: rgba(var(--tm-u, 105, 108, 255), .08); }
</style>
<script>
  // Perbarui badge tiap 60 detik saat tab terlihat (tanpa websocket).
  (function () {
    var url = @json(route('pesan.jumlah'));
    function pasang(sel, n) {
      document.querySelectorAll(sel).forEach(function (b) {
        b.hidden = !n; b.textContent = n > 99 ? '99+' : n;
      });
    }
    setInterval(function () {
      if (document.hidden) return;
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Sesi-Latar': '1' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) { if (!d) return; pasang('[data-badge-pesan]', d.pesan); pasang('[data-badge-notif]', d.notifikasi); })
        .catch(function () {});
    }, 60000);
  })();
</script>
