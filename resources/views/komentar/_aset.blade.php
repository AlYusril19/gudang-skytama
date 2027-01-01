{{-- v1.14: gaya + skrip diskusi, sekali per halaman. window.Diskusi.siapkan(root) dipanggil lagi untuk isi popup. --}}
@include('komentar._gaya_tabel')
@once
<style>
  .diskusi-isi { white-space: normal; word-break: break-word; color: var(--tm-judul, #566a7f); }
  .diskusi-daftar .diskusi-item { padding: .75rem 0; }
  .diskusi-daftar .diskusi-item + .diskusi-item { border-top: 1px solid var(--tm-garis, #eceef1); }
  .diskusi-daftar .diskusi-item:first-child { padding-top: 0; }
  .diskusi-composer:focus-within { border-color: rgb(var(--tm-u, 105, 108, 255)) !important; box-shadow: 0 0 .25rem .05rem rgba(var(--tm-u, 105, 108, 255), .1); }
  .diskusi-composer textarea { resize: vertical; }
  .badge-nama { text-transform: none; font-size: .8rem; cursor: pointer; }
  .komentar-mention { color: var(--tm-utama-teks, #696cff); font-weight: 600; background: rgba(var(--tm-u, 105, 108, 255), .1); border-radius: .25rem; padding: 0 .2rem; }
  .diskusi-saran { z-index: 1050; width: 280px; max-height: 240px; overflow-y: auto; top: 80px; left: .75rem; }
  :target { animation: sorotKomentar 2.5s ease-out; }
  @keyframes sorotKomentar { from { background: rgba(255, 171, 0, .25); } to { background: transparent; } }
</style>
<script>
  // Autocomplete @mention, tag cepat, saklar Privat; form ber-data-ajax (popup) dikirim lewat fetch.
  (function () {
    function siapkanForm(form) {
      if (form.dataset.siap) return;
      form.dataset.siap = '1';
      var area = form.querySelector('textarea');
      var saran = form.querySelector('.diskusi-saran');
      var wadahId = form.querySelector('[data-mention-terpilih]');
      var url = form.getAttribute('data-url-pengguna');
      var timer = null, awal = -1, pilihan = [], aktif = 0, pernahFokus = false;
      area.addEventListener('focus', function () { pernahFokus = true; });

      function tutup() { saran.hidden = true; saran.innerHTML = ''; awal = -1; pilihan = []; }
      function tandai() {
        Array.prototype.forEach.call(saran.children, function (el, i) { el.classList.toggle('active', i === aktif); });
      }
      function pilih(u) {
        var pos = area.selectionStart;
        if (awal < 0) {
          // Dari tombol tag cepat: sisipkan di posisi kursor (akhir teks bila belum pernah diklik), beri spasi bila menempel kata lain.
          if (!pernahFokus) { pos = area.value.length; }
          awal = pos;
          if (awal > 0 && !/\s/.test(area.value.charAt(awal - 1))) { area.value = area.value.slice(0, awal) + ' ' + area.value.slice(awal); awal++; pos++; }
        }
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
      // Publik/Privat: ubah tombol & keterangan supaya jelas ke mana komentar pergi.
      var tombol = form.querySelector('[data-tombol-kirim]');
      var ket = form.querySelector('[data-keterangan-kirim]');
      function aturMode() {
        var privat = form.querySelector('input[name="privat"]').checked;
        tombol.className = 'btn btn-sm ' + (privat ? 'btn-warning' : 'btn-primary');
        tombol.innerHTML = privat ? '<i class="bx bx-lock-alt me-1"></i> Kirim privat' : '<i class="bx bx-send me-1"></i> Kirim';
        ket.textContent = ket.getAttribute(privat ? 'data-privat' : 'data-publik');
        area.placeholder = privat ? 'Tag penerima dengan @nama, lalu tulis pesan pribadi…' : 'Tulis komentar… ketik @ untuk menandai user';
      }
      form.querySelectorAll('input[name="privat"]').forEach(function (r) { r.addEventListener('change', aturMode); });
      aturMode();
      form.querySelectorAll('.diskusi-tag-cepat').forEach(function (b) {
        b.addEventListener('click', function () {
          tutup();
          pilih({ id: b.getAttribute('data-id'), name: b.getAttribute('data-name') });
        });
      });
      if (form.hasAttribute('data-ajax')) {
        form.addEventListener('submit', function (e) { e.preventDefault(); kirimAjax(form); });
      }
    }

    function galat(form, teks) {
      var el = form.querySelector('.diskusi-galat');
      if (el) { el.textContent = teks; el.hidden = !teks; } else if (teks) { alert(teks); }
    }

    // Kirim lewat AJAX: sukses → event 'diskusi:segar' (popup mengganti isinya); privat → pindah ke chat pribadi.
    function kirimAjax(form) {
      var tombol = form.querySelector('[type="submit"]');
      if (tombol) tombol.disabled = true;
      galat(form, '');
      fetch(form.action, {
        method: 'POST', body: new FormData(form), credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; });
      }).then(function (res) {
        if (!res.ok) {
          var pesan = res.d.errors ? Object.values(res.d.errors).reduce(function (a, b) { return a.concat(b); }, []).join(' ') : (res.d.message || 'Gagal mengirim. Coba lagi.');
          galat(form, pesan);
          if (tombol) tombol.disabled = false;
          return;
        }
        if (res.d.redirect) { window.location.href = res.d.redirect; return; }
        form.dispatchEvent(new CustomEvent('diskusi:segar', { bubbles: true, detail: res.d }));
      }).catch(function () {
        galat(form, 'Koneksi terputus. Periksa jaringan lalu coba lagi.');
        if (tombol) tombol.disabled = false;
      });
    }

    function siapkanHapus(form) {
      if (form.dataset.siap) return;
      form.dataset.siap = '1';
      form.addEventListener('submit', function (e) {
        if (!confirm('Hapus komentar ini?')) { e.preventDefault(); return; }
        if (form.hasAttribute('data-ajax')) { e.preventDefault(); kirimAjax(form); }
      });
    }

    window.Diskusi = {
      siapkan: function (root) {
        root.querySelectorAll('.diskusi-form').forEach(siapkanForm);
        root.querySelectorAll('.diskusi-hapus').forEach(siapkanHapus);
        if (window.bootstrap && bootstrap.Tooltip) {
          root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { bootstrap.Tooltip.getOrCreateInstance(el); });
        }
      }
    };
    document.addEventListener('DOMContentLoaded', function () { window.Diskusi.siapkan(document); });
  })();
</script>
@endonce
