{{--
  v1.14: popup diskusi untuk halaman daftar. Dibuka tombol [data-diskusi-url] (komentar/_tombol); isi diambil JSON dari
  komentar.show, kirim/hapus lewat AJAX tanpa pindah halaman. Privat → diarahkan ke Pesan pribadi oleh server.
--}}
<div class="modal fade" id="modalDiskusi" tabindex="-1" aria-labelledby="modalDiskusiJudul" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header border-bottom gap-3">
        <span class="avatar flex-shrink-0"><span class="avatar-initial rounded bg-label-primary"><i class="bx bx-message-rounded-dots fs-4"></i></span></span>
        <div class="flex-grow-1" style="min-width: 0">
          <h5 class="modal-title mb-0" id="modalDiskusiJudul">Diskusi</h5>
          <small class="text-muted d-block text-truncate" data-diskusi-label></small>
        </div>
        <a href="#" class="btn btn-sm btn-outline-primary flex-shrink-0" data-diskusi-detail><i class="bx bx-show me-1"></i> Detail</a>
        <button type="button" class="btn-close ms-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" data-diskusi-isi aria-live="polite"></div>
    </div>
  </div>
</div>

<template id="diskusiMemuat">
  <div class="placeholder-glow" aria-label="Memuat diskusi">
    @for ($i = 0; $i < 3; $i++)
      <div class="d-flex gap-3 mb-4">
        <span class="placeholder rounded-circle flex-shrink-0" style="width: 36px; height: 36px"></span>
        <div class="flex-grow-1"><span class="placeholder col-4 mb-2"></span><br><span class="placeholder col-9"></span></div>
      </div>
    @endfor
    <span class="placeholder col-12 rounded" style="height: 110px"></span>
  </div>
</template>

@include('komentar._aset')
@once
<script>
  // Popup diskusi: buka, muat, segarkan setelah kirim/hapus, perbarui badge jumlah di tombol baris.
  document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalDiskusi');
    if (!modalEl || !window.bootstrap) return;
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    var isi = modalEl.querySelector('[data-diskusi-isi]');
    var label = modalEl.querySelector('[data-diskusi-label]');
    var detail = modalEl.querySelector('[data-diskusi-detail]');
    var pemicu = null, urlAktif = null;

    function pasang(d) {
      isi.innerHTML = d.html;
      label.textContent = d.label;
      detail.href = d.url_data;
      window.Diskusi.siapkan(isi);
      isi.scrollTop = isi.scrollHeight;
      if (pemicu) {
        var b = pemicu.querySelector('.aksi-jumlah');
        if (b) { b.textContent = d.jumlah; b.hidden = !d.jumlah; }
        pemicu.classList.toggle('aksi-btn-aktif', d.jumlah > 0);
        var tip = bootstrap.Tooltip.getInstance(pemicu);
        var teks = d.jumlah ? d.jumlah + ' komentar' : 'Mulai diskusi';
        pemicu.setAttribute('aria-label', d.jumlah ? 'Buka diskusi (' + d.jumlah + ' komentar)' : 'Mulai diskusi');
        // Bootstrap 5.1: ganti teks tooltip dengan membuat ulang instance-nya.
        if (tip) tip.dispose();
        pemicu.setAttribute('title', teks);
        new bootstrap.Tooltip(pemicu);
      }
    }

    function muat() {
      isi.innerHTML = document.getElementById('diskusiMemuat').innerHTML;
      fetch(urlAktif, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (d) {
          pasang(d);
          var area = isi.querySelector('textarea');
          if (area) area.focus({ preventScroll: true });
        })
        .catch(function () {
          isi.innerHTML = '<div class="text-center py-5"><p class="mb-3">Diskusi gagal dimuat.</p>'
            + '<button type="button" class="btn btn-sm btn-primary" data-diskusi-ulang>Coba lagi</button></div>';
        });
    }

    document.addEventListener('click', function (e) {
      var t = e.target.closest('[data-diskusi-url]');
      if (!t) return;
      e.preventDefault();
      var tip = bootstrap.Tooltip.getInstance(t);
      if (tip) tip.hide();
      pemicu = t.classList.contains('aksi-btn') ? t : null;
      urlAktif = t.getAttribute('data-diskusi-url');
      label.textContent = t.getAttribute('data-diskusi-label') || '';
      detail.href = t.getAttribute('data-diskusi-detail') || '#';
      muat();
      modal.show();
    });
    isi.addEventListener('click', function (e) { if (e.target.closest('[data-diskusi-ulang]')) muat(); });
    isi.addEventListener('diskusi:segar', function (e) { pasang(e.detail); });
    // Fokus ke kotak tulis setelah animasi buka selesai (Bootstrap memindahkan fokus ke modal saat 'shown').
    modalEl.addEventListener('shown.bs.modal', function () {
      var area = isi.querySelector('textarea');
      if (area) area.focus({ preventScroll: true });
    });
  });
</script>
@endonce
