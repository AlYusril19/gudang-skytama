/*
 * Daftar Barang: stok berubah sendiri tanpa muat ulang (v1.16.2).
 *
 * Tiap 5 detik (hanya saat tab terlihat) bertanya ke server memakai filter yang sedang dibuka. Bila sidik daftar masih sama,
 * jawabannya cuma {sama:true}. Bila berubah, hanya baris yang berbeda yang diminta dan diganti; urutan & jumlah tab ikut.
 * Pembaruan ditunda selama menu baris atau popup terbuka. Header X-Sesi-Latar: polling ini tidak memperpanjang sesi.
 */
(function () {
  'use strict';
  var kotak = document.getElementById('daftarBarang');
  if (!kotak || !window.fetch) return;

  var JEDA = 5000, JEDA_MAKS = 60000, MAKS_AMBIL = 200;
  var tbody = kotak.querySelector('tbody');
  var kosong = tbody.querySelector('[data-kosong]');
  var tanda = kotak.querySelector('[data-langsung]');
  var kabar = kotak.querySelector('[data-kabar]');
  var sidik = kotak.dataset.sidik;
  var gagal = 0, sibuk = false, berhenti = false, timer = null, menyimpan = 0;

  function minta(tambahan) {
    return fetch(kotak.dataset.url + '&' + tambahan, {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Sesi-Latar': '1' },
      credentials: 'same-origin', cache: 'no-store'
    }).then(function (r) {
      if (r.status === 401 || r.status === 403 || r.status === 419) berhenti = true;
      if (!r.ok) throw new Error(r.status);
      return r.json();
    });
  }

  function status(kelas, teks) {
    tanda.className = 'brg-langsung ' + kelas;
    tanda.querySelector('span').textContent = teks;
  }

  // Jangan mengganti baris yang sedang dipakai: menu terbuka, popup terbuka, atau saklar sedang disimpan.
  function sedangDipakai() {
    return menyimpan > 0 || kotak.querySelector('.dropdown-menu.show') || document.querySelector('.modal.show');
  }

  function baris(id) { return document.getElementById('barang-' + id); }
  function buangTooltip(root) {
    root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
      var t = window.bootstrap && bootstrap.Tooltip.getInstance(el);
      if (t) t.dispose();
    });
  }
  function bisaFokus(tr) { return Array.prototype.slice.call(tr.querySelectorAll('a, button, input')); }

  function buat(html) {
    var t = document.createElement('tbody');
    t.innerHTML = html.trim();
    var tr = t.firstElementChild;
    var token = document.querySelector('meta[name="csrf-token"]');
    var isian = tr.querySelector('input[name="_token"]');
    if (token && isian) isian.value = token.getAttribute('content');
    return tr;
  }

  function ganti(id, html, pesan) {
    var lama = baris(id), baru = buat(html);
    if (lama) {
      var beda = Number(baru.dataset.stok) - Number(lama.dataset.stok);
      if (beda) {
        var s = baru.querySelector('.brg-selisih');
        s.textContent = (beda > 0 ? '+' : '−') + Math.abs(beda).toLocaleString('id-ID');
        s.classList.add(beda > 0 ? 'naik' : 'turun');
        setTimeout(function () { s.textContent = ''; }, 15000);
        pesan.push('Stok ' + baru.dataset.nama + ' menjadi ' + Number(baru.dataset.stok).toLocaleString('id-ID'));
      }
      var fokus = bisaFokus(lama).indexOf(document.activeElement);
      buangTooltip(lama);
      lama.replaceWith(baru);
      if (fokus >= 0 && bisaFokus(baru)[fokus]) bisaFokus(baru)[fokus].focus({ preventScroll: true });
    } else {
      tbody.insertBefore(baru, kosong);
      pesan.push(baru.dataset.nama + ' masuk ke daftar');
    }
    baru.classList.add('brg-baru');
    if (window.Diskusi) window.Diskusi.siapkan(baru); // tooltip baris
  }

  function terapkan(d, html) {
    var pesan = [], ada = {};
    d.baris.forEach(function (b) { ada[b[0]] = true; });
    tbody.querySelectorAll('tr[data-id]').forEach(function (tr) {
      if (!ada[tr.dataset.id]) { buangTooltip(tr); tr.remove(); }
    });
    Object.keys(html).forEach(function (id) { if (ada[id]) ganti(id, html[id], pesan); });
    // Urutkan ulang; baris yang sudah di tempatnya tidak disentuh.
    var posisi = tbody.firstElementChild;
    d.baris.forEach(function (b) {
      var tr = baris(b[0]);
      if (!tr) return;
      if (tr === posisi) posisi = posisi.nextElementSibling;
      else tbody.insertBefore(tr, posisi);
    });
    kosong.hidden = d.baris.length > 0;
    document.querySelectorAll('[data-jumlah]').forEach(function (el) {
      var n = d.jumlah[el.dataset.jumlah];
      if (n !== undefined) el.textContent = n.toLocaleString('id-ID');
    });
    if (pesan.length) kabar.textContent = pesan.slice(0, 3).join('. ') + (pesan.length > 3 ? '. Dan ' + (pesan.length - 3) + ' lainnya.' : '.');
  }

  function periksa() {
    clearTimeout(timer);
    if (berhenti || sibuk) return;
    if (document.hidden || sedangDipakai()) return jadwalkan(JEDA);
    sibuk = true;
    minta('sidik=' + encodeURIComponent(sidik)).then(function (d) {
      if (d.sama) return;
      var beda = d.baris.filter(function (b) { var tr = baris(b[0]); return !tr || tr.dataset.sidik !== b[1]; }).map(function (b) { return b[0]; });
      var ambil = beda.slice(0, MAKS_AMBIL);
      return (ambil.length ? minta('ambil=' + ambil.join(',')) : Promise.resolve({ html: {} })).then(function (h) {
        if (sedangDipakai()) return; // user membuka menu selagi menunggu; sidik lama dipertahankan, dicoba lagi
        terapkan(d, h.html);
        if (ambil.length === beda.length) sidik = d.sidik; // sisanya diambil pada putaran berikutnya
      });
    }).then(function () {
      gagal = 0;
      status('', 'Stok diperbarui otomatis · dicek ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }));
    }).catch(function () {
      gagal++;
      if (berhenti) status('berhenti', 'Pembaruan otomatis berhenti. Muat ulang halaman ini.');
      else status('putus', 'Koneksi terputus, mencoba lagi. Angka stok mungkin belum terbaru.');
    }).then(function () {
      sibuk = false;
      jadwalkan(Math.min(JEDA * Math.pow(2, gagal), JEDA_MAKS));
    });
  }
  function jadwalkan(ms) { clearTimeout(timer); if (!berhenti) timer = setTimeout(periksa, ms); }

  document.addEventListener('visibilitychange', function () { if (!document.hidden) periksa(); });
  window.addEventListener('online', periksa);
  jadwalkan(JEDA);

  // ---------------------------------------------------------------- saklar status & retur

  function ubah(el, jenis, nilai) {
    var tr = el.closest('tr'), isi = new FormData();
    isi.append('id', tr.dataset.id);
    isi.append(jenis, nilai);
    menyimpan++;
    el.disabled = true;
    fetch(kotak.dataset.ubahUrl, {
      method: 'POST', body: isi, credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content') }
    }).then(function (r) { return r.ok ? r.json() : { success: false }; }).then(function (d) {
      if (!d.success) throw new Error();
    }).catch(function () {
      if (el.type === 'checkbox') el.checked = !el.checked;
      alert('Perubahan belum tersimpan. Coba lagi.');
    }).then(function () {
      menyimpan--;
      el.disabled = false;
      periksa(); // label, urutan, dan jumlah tab langsung mengikuti
    });
  }
  tbody.addEventListener('change', function (e) {
    var el = e.target.closest('input[data-ubah]');
    if (el) ubah(el, el.dataset.ubah, el.dataset.ubah === 'status' ? (el.checked ? 'aktif' : 'arsip') : (el.checked ? 1 : 0));
  });

  // ---------------------------------------------------------------- foto & menu di HP

  var modalEl = document.getElementById('imageModal'), besar = document.getElementById('modalImage');
  tbody.addEventListener('click', function (e) {
    var aksi = e.target.closest('button[data-ubah]');
    if (aksi) return ubah(aksi, aksi.dataset.ubah, aksi.dataset.nilai);
    var f = e.target.closest('[data-foto]');
    if (!f) return;
    var daftar = JSON.parse(f.dataset.foto), lain = modalEl.querySelector('[data-foto-lain]');
    lain.innerHTML = '';
    besar.src = daftar[0];
    besar.alt = 'Foto ' + f.closest('tr').dataset.nama;
    if (daftar.length > 1) daftar.forEach(function (url, i) {
      var b = document.createElement('button'), img = document.createElement('img');
      b.type = 'button'; b.className = i ? '' : 'aktif'; b.setAttribute('aria-label', 'Foto ' + (i + 1));
      img.src = url; img.alt = ''; b.appendChild(img);
      b.addEventListener('click', function () {
        besar.src = url;
        lain.querySelectorAll('button').forEach(function (x) { x.classList.toggle('aktif', x === b); });
      });
      lain.appendChild(b);
    });
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
  });
})();
