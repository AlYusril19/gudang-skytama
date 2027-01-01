/*
 * Kotak cari bar atas (v1.16.3): hasil dari semua data & menu muncul saat mengetik. Data: GET /cari/cepat (Support/Pencarian).
 * Semua teks hasil dipasang lewat textContent, bukan innerHTML, karena berisi data yang diketik user lain.
 */
(function () {
  'use strict';
  var form = document.querySelector('[data-cari-global]');
  if (!form) return;

  var input = form.querySelector('input[name=q]');
  var panel = form.querySelector('.cari-panel');
  var daftar = form.querySelector('#cariHasil');
  var status = form.querySelector('[data-cari-status]');
  var MIN = 2, JEDA = 160;
  var simpanan = new Map(); // hasil kata yang sudah dicari di halaman ini
  var jeda = null, permintaan = null, aktif = -1, tampil = null;

  function rapi() { return input.value.trim().replace(/\s+/g, ' '); }
  function el(tag, kelas, teks) {
    var e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks) e.textContent = teks;
    return e;
  }

  function sorot(induk, teks, kata) {
    var pola = kata.map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).sort(function (a, b) { return b.length - a.length; }).join('|');
    if (!pola) { induk.textContent = teks; return; }
    String(teks).split(new RegExp('(' + pola + ')', 'gi')).forEach(function (p, i) {
      if (p) induk.appendChild(i % 2 ? el('mark', '', p) : document.createTextNode(p));
    });
  }

  function pilihan() { return Array.prototype.slice.call(daftar.querySelectorAll('[role=option]')); }

  function tandai(i) {
    var semua = pilihan();
    semua.forEach(function (o) { o.setAttribute('aria-selected', 'false'); });
    aktif = i;
    if (i < 0 || !semua[i]) { input.removeAttribute('aria-activedescendant'); return; }
    semua[i].setAttribute('aria-selected', 'true');
    input.setAttribute('aria-activedescendant', semua[i].id);
    semua[i].scrollIntoView({ block: 'nearest' });
  }

  function buka() { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); }
  function tutup() { panel.hidden = true; input.setAttribute('aria-expanded', 'false'); tandai(-1); }

  function opsi(url, ikon) {
    var a = el('a', 'cari-opsi');
    a.href = url; a.setAttribute('role', 'option'); a.setAttribute('aria-selected', 'false'); a.tabIndex = -1;
    a.id = 'cariOpsi' + daftar.querySelectorAll('[role=option]').length;
    a.appendChild(el('i', 'bx ' + ikon)).setAttribute('aria-hidden', 'true');
    return a;
  }

  function urlSemua(q, jenis) { return form.action + '?q=' + encodeURIComponent(q) + (jenis ? '&jenis=' + encodeURIComponent(jenis) : ''); }

  function gambar(q, d) {
    daftar.textContent = '';
    tampil = q;
    var a, isi;
    if (form.dataset.saring) {
      a = opsi(form.dataset.saring + '?search=' + encodeURIComponent(q), 'bx-filter-alt');
      isi = a.appendChild(el('span', 'cari-teks'));
      isi.appendChild(el('span', 'cari-judul', 'Saring daftar di halaman ini: “' + q + '”'));
      daftar.appendChild(a);
    }
    var jumlah = 0;
    d.grup.forEach(function (g) {
      var kotak = el('div'); kotak.setAttribute('role', 'group'); kotak.setAttribute('aria-label', g.label);
      var kepala = kotak.appendChild(el('div', 'cari-grup'));
      kepala.appendChild(el('span', '', g.label));
      if (g.lebih) { var s = kepala.appendChild(el('a', '', 'Lihat semua')); s.href = urlSemua(q, g.jenis); s.tabIndex = -1; }
      daftar.appendChild(kotak);
      g.hasil.forEach(function (h) {
        jumlah++;
        var o = opsi(h.url, g.ikon), t = o.appendChild(el('span', 'cari-teks'));
        sorot(t.appendChild(el('span', 'cari-judul')), h.judul, d.kata);
        if (h.ket) sorot(t.appendChild(el('span', 'cari-ket')), h.ket, d.kata);
        if (h.lencana) o.appendChild(el('span', 'badge bg-label-' + h.warna, h.lencana));
        kotak.appendChild(o);
      });
    });
    if (!jumlah) {
      var kosong = daftar.appendChild(el('div', 'cari-kosong'));
      kosong.appendChild(el('strong', '', 'Tidak ada hasil untuk “' + q + '”'));
      kosong.appendChild(el('span', '', 'Coba kata yang lebih pendek, nomor transaksi (#12), atau tanggal (13/12/2026).'));
    } else {
      a = opsi(urlSemua(q), 'bx-search');
      a.classList.add('cari-semua');
      a.appendChild(el('span', 'cari-teks')).appendChild(el('span', 'cari-judul', 'Lihat semua hasil “' + q + '”'));
      daftar.appendChild(a);
    }
    status.textContent = jumlah ? jumlah + ' hasil teratas' : 'Tidak ada hasil';
    daftar.scrollTop = 0;
    tandai(-1);
    buka();
  }

  function pesan(teks) { daftar.textContent = ''; tampil = null; status.textContent = teks; tandai(-1); buka(); }

  function cari() {
    var q = rapi();
    if (permintaan) { permintaan.abort(); permintaan = null; }
    if (q.length < MIN) { q ? pesan('Ketik minimal ' + MIN + ' huruf') : tutup(); return; }
    if (simpanan.has(q)) { gambar(q, simpanan.get(q)); return; }
    status.textContent = 'Mencari…'; // hasil sebelumnya tetap tampil sampai yang baru datang, supaya tidak berkedip
    buka();
    var ini = permintaan = new AbortController();
    fetch(form.dataset.url + '?q=' + encodeURIComponent(q), { signal: ini.signal, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (r.ok) return r.json();
        throw new Error(r.status === 429 ? 'Terlalu banyak pencarian. Tunggu sebentar.' : 'Pencarian gagal. Coba lagi.');
      })
      .then(function (d) { simpanan.set(q, d); if (ini === permintaan) { permintaan = null; gambar(q, d); } })
      .catch(function (e) {
        if (e.name === 'AbortError' || ini !== permintaan) return;
        permintaan = null;
        pesan(e instanceof TypeError ? 'Tidak bisa terhubung ke server. Coba lagi.' : e.message);
      });
  }

  input.addEventListener('input', function () { clearTimeout(jeda); jeda = setTimeout(cari, JEDA); });
  input.addEventListener('focus', function () { if (rapi().length >= MIN) cari(); });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      var n = pilihan().length;
      if (panel.hidden || !n) return;
      e.preventDefault();
      tandai(e.key === 'ArrowDown' ? (aktif + 1) % n : (aktif <= 0 ? n : aktif) - 1);
    } else if (e.key === 'Escape') {
      if (!panel.hidden) { e.preventDefault(); tutup(); } else input.blur();
    }
  });
  form.addEventListener('submit', function (e) {
    var q = rapi(), dipilih = pilihan()[aktif];
    // Hasil yang disorot hanya dibuka bila memang milik kata yang sekarang tertulis.
    if (dipilih && !panel.hidden && tampil === q) { e.preventDefault(); dipilih.click(); return; }
    if (!q) { e.preventDefault(); if (form.dataset.tersaring) location.href = form.dataset.saring; return; } // kosong + Enter = lepas saringan
    clearTimeout(jeda);
  });
  // mousedown tidak memindahkan fokus, supaya panel tidak tertutup sebelum tautannya terklik
  panel.addEventListener('mousedown', function (e) { e.preventDefault(); });
  document.addEventListener('pointerdown', function (e) { if (!form.contains(e.target)) tutup(); });
  form.addEventListener('focusout', function (e) { if (e.relatedTarget && !form.contains(e.relatedTarget)) tutup(); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'k') { e.preventDefault(); input.focus(); input.select(); }
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) tutup(); });
})();
