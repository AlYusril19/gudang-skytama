/*
 * Web gudang: logout otomatis saat diam + penanganan sesi habis (v1.12.0).
 *
 * - Aktivitas = gerak kursor, klik, ketik, gulir, sentuh. Dicatat di localStorage supaya semua tab gudang
 *   berbagi satu hitungan: aktif di satu tab menjaga tab lain tetap masuk, dan keluar di satu tab
 *   mengeluarkan semua tab.
 * - Peringatan muncul `data-peringatan` detik (30) sebelum batas; gerakan apa pun membatalkannya.
 * - Saat ada aktivitas, browser mengirim detak (paling sering tiap 60 detik) supaya sesi server ikut hidup
 *   dan token CSRF di halaman yang lama terbuka tetap baru.
 * - Respons 401/419 dari AJAX/fetch ke web ini (bukan /api) memunculkan pemberitahuan "sesi berakhir"
 *   alih-alih gagal diam-diam.
 * Pengaman sisi server: App\Http\Middleware\SesiDiam.
 */
(function () {
  'use strict';

  var skrip = document.currentScript;
  if (!skrip || window.__sesiDiam) return;
  window.__sesiDiam = true;

  var cfg = skrip.dataset;
  var BATAS = (parseInt(cfg.batas, 10) || 0) * 1000;
  var PERINGATAN = (parseInt(cfg.peringatan, 10) || 30) * 1000;
  var JEDA_DETAK = 60000;
  var KUNCI_AKTIF = 'gudang.sesi.aktif';
  var KUNCI_KELUAR = 'gudang.sesi.keluar';
  var dimuat = Date.now();

  var terakhir = Date.now();
  var terakhirTulis = 0;
  var detakTerakhir = Date.now(); // halaman baru dimuat = server baru saja melihat aktivitas
  var selesai = false;
  var judulAsli = document.title;
  var asliFetch = window.fetch ? window.fetch.bind(window) : null;

  // ------------------------------------------------------------------ utilitas

  function simpan(k, v) { try { localStorage.setItem(k, String(v)); } catch (e) {} }
  function baca(k) { try { return parseInt(localStorage.getItem(k), 10) || 0; } catch (e) { return 0; } }

  function token() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function pasangToken(t) {
    if (!t) return;
    var m = document.querySelector('meta[name="csrf-token"]');
    if (m) m.setAttribute('content', t);
    document.querySelectorAll('input[name="_token"]').forEach(function (i) { i.value = t; });
  }

  // Hanya web ini, bukan API (API memakai token Sanctum dan punya format error sendiri).
  function urlWebIni(url) {
    try {
      var u = new URL(url, location.href);
      return u.origin === location.origin && u.pathname.indexOf('/api/') !== 0;
    } catch (e) { return false; }
  }

  function el(html) {
    var d = document.createElement('div');
    d.innerHTML = html.trim();
    return d.firstChild;
  }

  // ------------------------------------------------------------------ tampilan

  var gaya = el('<style>' +
    '.sesi-lapis{position:fixed;inset:0;z-index:20000;background:rgba(34,48,62,.55);display:flex;align-items:center;justify-content:center;padding:1rem}' +
    '.sesi-kotak{background:var(--tm-kartu,#fff);border-radius:.5rem;box-shadow:0 .5rem 2rem rgba(0,0,0,.25);max-width:420px;width:100%;padding:1.5rem;text-align:center}' +
    '.sesi-angka{font-size:2.5rem;font-weight:700;line-height:1;color:#ff3e1d;font-variant-numeric:tabular-nums}' +
    '.sesi-bar{height:6px;background:var(--tm-garis,#eceef1);border-radius:3px;overflow:hidden;margin:1rem 0}' +
    '.sesi-bar>div{height:100%;background:#ffab00;transition:width 1s linear}' +
    '</style>');
  document.head.appendChild(gaya);

  var kotakPeringatan = null;

  function tampilkanPeringatan(sisa) {
    var detik = Math.max(0, Math.ceil(sisa / 1000));
    if (!kotakPeringatan) {
      kotakPeringatan = el(
        '<div class="sesi-lapis" role="alertdialog" aria-modal="true" aria-labelledby="sesiJudul" aria-describedby="sesiIsi">' +
          '<div class="sesi-kotak">' +
            '<i class="bx bx-time-five text-warning" style="font-size:2.5rem" aria-hidden="true"></i>' +
            '<h5 class="mt-2 mb-1" id="sesiJudul">Sesi akan berakhir</h5>' +
            '<p class="text-muted mb-2" id="sesiIsi">Tidak ada aktivitas selama ' + Math.round(BATAS / 60000) +
              ' menit. Anda akan keluar otomatis dalam</p>' +
            '<div class="sesi-angka" aria-live="polite"><span data-sesi-detik></span> <small class="fs-6 text-muted">detik</small></div>' +
            '<div class="sesi-bar"><div data-sesi-bar></div></div>' +
            '<p class="small text-muted mb-3">Gerakkan kursor atau tekan tombol apa saja untuk tetap masuk. Data yang belum disimpan akan hilang.</p>' +
            '<div class="d-flex gap-2 justify-content-center">' +
              '<button type="button" class="btn btn-primary" data-sesi-tetap>Tetap masuk</button>' +
              '<button type="button" class="btn btn-outline-secondary" data-sesi-keluar>Keluar sekarang</button>' +
            '</div>' +
          '</div>' +
        '</div>');
      kotakPeringatan.querySelector('[data-sesi-tetap]').addEventListener('click', function () { catat(true); });
      kotakPeringatan.querySelector('[data-sesi-keluar]').addEventListener('click', keluar);
      document.body.appendChild(kotakPeringatan);
      kotakPeringatan.querySelector('[data-sesi-tetap]').focus();
    }
    kotakPeringatan.querySelector('[data-sesi-detik]').textContent = detik;
    kotakPeringatan.querySelector('[data-sesi-bar]').style.width = Math.min(100, sisa / PERINGATAN * 100) + '%';
    document.title = '(' + detik + ' dtk) Sesi akan berakhir';
  }

  function sembunyikanPeringatan() {
    if (!kotakPeringatan) return;
    kotakPeringatan.remove();
    kotakPeringatan = null;
    document.title = judulAsli;
  }

  var kotakHabis = null;

  // Sesi sudah habis di server (mis. AJAX dapat 401/419): beri tahu, jangan biarkan aksi gagal diam-diam.
  function tampilkanHabis() {
    if (kotakHabis) return;
    selesai = true;
    sembunyikanPeringatan();
    kotakHabis = el(
      '<div class="sesi-lapis" role="alertdialog" aria-modal="true" aria-labelledby="sesiHabisJudul">' +
        '<div class="sesi-kotak">' +
          '<i class="bx bx-log-out-circle text-danger" style="font-size:2.5rem" aria-hidden="true"></i>' +
          '<h5 class="mt-2 mb-1" id="sesiHabisJudul">Sesi Anda sudah berakhir</h5>' +
          '<p class="text-muted mb-3">Aksi terakhir mungkin belum tersimpan. Login lagi untuk melanjutkan.</p>' +
          '<a class="btn btn-primary" href="' + cfg.login + '">Login lagi</a>' +
        '</div>' +
      '</div>');
    document.body.appendChild(kotakHabis);
    kotakHabis.querySelector('a').focus();
  }

  // ------------------------------------------------------------------ alur

  function keluar() {
    if (selesai) return;
    selesai = true;
    simpan(KUNCI_KELUAR, Date.now());
    // Form biasa (bukan fetch) supaya redirect + pesan di halaman login ditangani browser.
    var f = document.createElement('form');
    f.method = 'POST';
    f.action = cfg.habis;
    f.style.display = 'none';
    var t = document.createElement('input');
    t.type = 'hidden'; t.name = '_token'; t.value = token();
    f.appendChild(t);
    document.body.appendChild(f);
    f.submit();
  }

  function detak() {
    if (!asliFetch || !cfg.detak) return;
    detakTerakhir = Date.now();
    asliFetch(cfg.detak, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) {
        if (r.status === 401 || r.status === 419) { tampilkanHabis(); return null; }
        return r.ok ? r.json() : null;
      })
      .then(function (d) { if (d && d.token) pasangToken(d.token); })
      .catch(function () {}); // jaringan putus: coba lagi pada aktivitas berikutnya
  }

  function catat(paksa) {
    if (selesai) return;
    var kini = Date.now();
    terakhir = kini;
    if (paksa || kini - terakhirTulis > 1000) { terakhirTulis = kini; simpan(KUNCI_AKTIF, kini); }
    sembunyikanPeringatan();
    if (kini - detakTerakhir > JEDA_DETAK) detak();
  }

  function periksa() {
    if (selesai || !BATAS) return;
    terakhir = Math.max(terakhir, baca(KUNCI_AKTIF)); // tab lain mungkin aktif
    var sisa = BATAS - (Date.now() - terakhir);
    if (sisa <= 0) keluar();
    else if (sisa <= PERINGATAN) tampilkanPeringatan(sisa);
    else sembunyikanPeringatan();
  }

  // ------------------------------------------------------------------ AJAX: token & sesi habis

  if (window.jQuery) {
    var $ = window.jQuery;
    $.ajaxPrefilter(function (opsi, asli, xhr) {
      if (!opsi.crossDomain && token()) {
        try { xhr.setRequestHeader('X-CSRF-TOKEN', token()); } catch (e) {}
      }
    });
    $(document).ajaxError(function (e, xhr, opsi) {
      if ((xhr.status === 401 || xhr.status === 419) && urlWebIni(opsi.url)) tampilkanHabis();
    });
  }

  if (asliFetch) {
    window.fetch = function (masukan) {
      return asliFetch.apply(window, arguments).then(function (r) {
        if ((r.status === 401 || r.status === 419) && urlWebIni(r.url || (masukan && masukan.url) || masukan)) tampilkanHabis();
        return r;
      });
    };
  }

  if (!BATAS) return; // logout otomatis dimatikan (SESSION_BATAS_DIAM=0)

  // ------------------------------------------------------------------ pasang

  ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart', 'pointerdown'].forEach(function (n) {
    document.addEventListener(n, function () { catat(false); }, { passive: true, capture: true });
  });
  document.addEventListener('scroll', function () { catat(false); }, { passive: true, capture: true });

  window.addEventListener('storage', function (e) {
    if (e.key === KUNCI_KELUAR && !selesai) { selesai = true; location.href = cfg.login; return; }
    if (e.key === KUNCI_AKTIF) { terakhir = Math.max(terakhir, parseInt(e.newValue, 10) || 0); periksa(); }
  });

  document.addEventListener('visibilitychange', function () { if (!document.hidden) periksa(); });

  // Kembali lewat tombol Back setelah keluar (halaman dari cache browser): cek ke server.
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    if (baca(KUNCI_KELUAR) > dimuat) { selesai = true; location.href = cfg.login; return; }
    detak();
  });

  catat(true); // membuka halaman = aktivitas
  setInterval(periksa, 1000);
})();
