@extends('layouts.app_sneat')

{{--
  Panduan pemakaian per role. Isi: config/panduan.php, hitungan role/izin: App\Support\Panduan.
  Semua topik dirender sekali; tab role & pencarian disaring di sisi klien (tanpa request baru).
--}}
@php
    use App\Support\Panduan;
    $semuaTopik = collect($perKategori)->flatten(1);
    $jumlahSaya = $semuaTopik->where('saya', true)->count();
    $roleSaya = $roles[$user->role] ?? ['label' => ucfirst($user->role), 'ikon' => 'bx-user', 'warna' => 'primary', 'ringkas' => ''];
    $polos = fn (string $s) => str_replace('**', '', $s);
@endphp

@section('content')
<style>
  /* Atribut hidden kalah oleh .d-flex/.card (display !important); paksa sembunyi untuk elemen yang disaring JS. */
  [data-info-tab][hidden], .pd-topik[hidden], .pd-kat[hidden], #pdKosong[hidden], #pdHapusCari[hidden], #pdCariSemua[hidden] { display: none !important; }
  .pd-hero { background: linear-gradient(135deg, rgb(var(--tm-u, 105, 108, 255)) 0%, rgba(var(--tm-u, 105, 108, 255), .8) 55%, #03c3ec 130%); color: #fff; border: 0; overflow: hidden; position: relative; }
  .pd-hero::after { content: ''; position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255,255,255,.08); }
  .pd-hero h4, .pd-hero p { color: #fff; }
  .pd-cari { position: relative; z-index: 1; }
  .pd-cari .form-control { height: 3.1rem; font-size: 1rem; padding-left: 2.8rem; padding-right: 5.5rem; border: 0; box-shadow: 0 .25rem 1rem rgba(0,0,0,.12); }
  .pd-cari .bx-search { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); font-size: 1.3rem; color: var(--tm-redup, #8592a3); }
  .pd-cari .pd-kanan { position: absolute; right: .6rem; top: 50%; transform: translateY(-50%); display: flex; gap: .35rem; align-items: center; }
  .pd-cari kbd { background: var(--tm-latar, #f0f2f4); color: var(--tm-teks, #697a8d); border: 1px solid var(--tm-garis, #d9dee3); font-size: .75rem; }
  .pd-tabs { display: flex; gap: .5rem; overflow-x: auto; padding-bottom: .25rem; scrollbar-width: thin; position: relative; z-index: 1; }
  .pd-tab { white-space: nowrap; border: 1px solid rgba(255,255,255,.45); background: rgba(255,255,255,.12); color: #fff; border-radius: 2rem; padding: .35rem .9rem; font-size: .875rem; display: inline-flex; align-items: center; gap: .35rem; cursor: pointer; transition: background .15s; }
  .pd-tab:hover { background: rgba(255,255,255,.25); }
  .pd-tab.active { background: #fff; color: var(--tm-ut, #696cff); border-color: #fff; font-weight: 600; }
  .pd-tab .badge { background: rgba(0,0,0,.12); color: inherit; }
  .pd-tab.active .badge { background: rgba(var(--tm-u, 105, 108, 255), .16); }
  .pd-toc { position: sticky; top: 5.5rem; }
  .pd-toc a { display: flex; align-items: center; gap: .5rem; padding: .45rem .75rem; border-radius: .375rem; color: var(--tm-teks, #697a8d); text-decoration: none; }
  .pd-toc a:hover { background: var(--tm-latar, #f5f5f9); color: var(--tm-utama-teks, #696cff); }
  .pd-toc a.kosong { opacity: .4; pointer-events: none; }
  .pd-toc .badge { margin-left: auto; }
  .pd-kat { scroll-margin-top: 6rem; }
  .pd-kat-judul { display: flex; align-items: center; gap: .6rem; margin: 1.5rem 0 .75rem; }
  .pd-kat-judul .pd-ikon { width: 2.2rem; height: 2.2rem; }
  .pd-ikon { width: 2.4rem; height: 2.4rem; flex: 0 0 auto; border-radius: .5rem; display: inline-flex; align-items: center; justify-content: center; background: rgba(var(--tm-u, 105, 108, 255), .16); color: var(--tm-utama-teks, #696cff); font-size: 1.25rem; }
  .pd-topik { scroll-margin-top: 6rem; border-radius: .5rem !important; margin-bottom: .6rem; border: 1px solid var(--tm-garis, #e9ecef) !important; overflow: hidden; }
  .pd-topik .accordion-button { gap: .85rem; padding: .85rem 1rem; box-shadow: none; }
  .pd-topik .accordion-button:not(.collapsed) { background: rgba(var(--tm-u, 105, 108, 255), .05); color: inherit; }
  .pd-topik .pd-judul { font-weight: 600; color: var(--tm-judul, #566a7f); display: block; }
  .pd-topik .pd-ringkas { font-size: .8125rem; color: var(--tm-redup, #a1acb8); display: block; margin-top: .1rem; }
  .pd-langkah { counter-reset: langkah; list-style: none; padding-left: 0; margin-bottom: 1rem; }
  .pd-langkah li { counter-increment: langkah; position: relative; padding: .15rem 0 .85rem 2.6rem; }
  .pd-langkah li::before { content: counter(langkah); position: absolute; left: 0; top: 0; width: 1.8rem; height: 1.8rem; border-radius: 50%; background: rgb(var(--tm-u, 105, 108, 255)); color: #fff; font-weight: 600; font-size: .85rem; display: flex; align-items: center; justify-content: center; }
  .pd-langkah li:not(:last-child)::after { content: ''; position: absolute; left: .88rem; top: 1.9rem; bottom: .1rem; width: 2px; background: rgba(var(--tm-u, 105, 108, 255), .16); }
  .pd-kotak { border-radius: .5rem; padding: .65rem .9rem; margin-bottom: .6rem; display: flex; gap: .6rem; font-size: .9rem; }
  .pd-kotak i { font-size: 1.2rem; margin-top: .05rem; }
  .pd-tip { background: #e8fadf; color: #3d7d1f; }
  .pd-awas { background: #fff2d6; color: #a36a00; }
  .pd-kotak ul { margin: 0; padding-left: 1rem; }
  mark.pd-cocok { background: #ffe08a; color: inherit; padding: 0 .1rem; border-radius: .2rem; }
  .pd-kosong-ikon { font-size: 3.5rem; color: var(--tm-garis, #d9dee3); }
  .pd-salin.tersalin { color: #71dd37 !important; border-color: #71dd37 !important; }
  @media (max-width: 991.98px) {
    .pd-toc { position: static; flex-direction: row !important; gap: .4rem; overflow-x: auto; padding: .5rem !important; }
    .pd-toc a.kosong { display: none; }
    .pd-toc a { white-space: nowrap; border: 1px solid var(--tm-garis, #d9dee3); border-radius: 2rem; padding: .3rem .75rem; background: var(--tm-kartu, #fff); }
    .pd-toc .pd-toc-judul { display: none; }
  }
  @media (max-width: 575.98px) {
    .pd-cari kbd { display: none; }
    .pd-topik .pd-ikon { display: none; }
  }
</style>

{{-- Kepala: sapaan, kotak cari, tab role --}}
<div class="card pd-hero mb-4">
  <div class="card-body p-4">
    <div class="d-flex align-items-center gap-2 mb-1 position-relative" style="z-index:1">
      <i class="bx bx-book-open fs-3"></i>
      <h4 class="mb-0">Panduan Pemakaian</h4>
    </div>
    <p class="mb-3 position-relative opacity-75" style="z-index:1">
      Hai <strong>{{ $user->name }}</strong>, Anda masuk sebagai <strong>{{ $roleSaya['label'] }}</strong>.
      Ada {{ $jumlahSaya }} topik yang bisa Anda kerjakan. Ketik kata kunci (mis. <em>rusak</em>, <em>ongkir</em>, <em>password</em>), lalu ikuti langkahnya.
    </p>

    <div class="pd-cari mb-3">
      <i class="bx bx-search"></i>
      <input type="text" inputmode="search" enterkeyhint="search" id="pdCari" class="form-control" placeholder="Cari panduan…" autocomplete="off" aria-label="Cari panduan">
      <div class="pd-kanan">
        <button type="button" id="pdHapusCari" class="btn btn-sm btn-icon btn-text-secondary rounded-pill" title="Kosongkan" hidden><i class="bx bx-x fs-4"></i></button>
        <kbd title="Tekan / untuk mencari">/</kbd>
      </div>
    </div>

    <div class="pd-tabs" role="tablist" aria-label="Pilih role">
      <button type="button" class="pd-tab" data-tab="saya" role="tab"><i class="bx bx-user-check"></i> Untuk saya <span class="badge rounded-pill" data-hitung-tab="saya"></span></button>
      <button type="button" class="pd-tab" data-tab="semua" role="tab"><i class="bx bx-grid-alt"></i> Semua <span class="badge rounded-pill" data-hitung-tab="semua"></span></button>
      @foreach ($roles as $kode => $r)
        <button type="button" class="pd-tab" data-tab="{{ $kode }}" role="tab"><i class="bx {{ $r['ikon'] }}"></i> {{ $r['label'] }} <span class="badge rounded-pill" data-hitung-tab="{{ $kode }}"></span></button>
      @endforeach
    </div>
  </div>
</div>

{{-- Info role (satu tampil sesuai tab) --}}
@foreach ($roles as $kode => $r)
  <div class="alert alert-{{ $r['warna'] }} d-flex gap-3 align-items-start mb-4" data-info-tab="{{ $kode }}" hidden>
    <i class="bx {{ $r['ikon'] }} fs-3"></i>
    <div>
      <strong>{{ $r['label'] }}</strong>{{ $kode === $user->role ? ' (role Anda)' : '' }}: {{ $r['ringkas'] }}
      @unless ($bisaPanel[$kode])
        <div class="mt-1 small">Saat ini role ini <strong>tidak bisa masuk panel gudang</strong>, karena belum punya izin panel. Topik di bawah menjelaskan apa yang bisa dilakukan di tempat lain.</div>
      @endunless
      @if ($user->role === 'superadmin' && $kode !== 'superadmin')
        <div class="mt-1 small">Daftar topik mengikuti centang di <a href="{{ route('hak-akses.index') }}">Hak Akses Role</a>.</div>
      @endif
    </div>
  </div>
@endforeach
<div class="alert alert-primary d-flex gap-3 align-items-start mb-4" data-info-tab="saya" hidden>
  <i class="bx {{ $roleSaya['ikon'] }} fs-3"></i>
  <div>Topik di bawah sesuai izin Anda sebagai <strong>{{ $roleSaya['label'] }}</strong>. Tombol <strong>Buka halaman</strong> langsung membawa Anda ke menunya. Menu yang belum ada? Minta superadmin memberi izinnya.</div>
</div>

<div class="row">
  {{-- Daftar isi --}}
  <div class="col-lg-3 mb-3">
    <nav class="pd-toc card card-body p-2 p-lg-3" aria-label="Daftar isi">
      <small class="text-uppercase text-muted fw-semibold px-2 mb-2 pd-toc-judul">Daftar isi</small>
      @foreach ($perKategori as $kodeKat => $daftar)
        <a href="#kat-{{ $kodeKat }}" data-toc="{{ $kodeKat }}">
          <i class="bx {{ $kategori[$kodeKat]['ikon'] }}"></i>
          <span>{{ $kategori[$kodeKat]['label'] }}</span>
          <span class="badge rounded-pill bg-label-primary" data-hitung-kat="{{ $kodeKat }}"></span>
        </a>
      @endforeach
    </nav>
  </div>

  {{-- Isi --}}
  <div class="col-lg-9">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span class="text-muted small" id="pdStatus" aria-live="polite"></span>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" id="pdBukaSemua"><i class="bx bx-expand-vertical"></i> Buka semua</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="pdTutupSemua"><i class="bx bx-collapse-vertical"></i> Tutup semua</button>
      </div>
    </div>

    @foreach ($perKategori as $kodeKat => $daftar)
      <section class="pd-kat" id="kat-{{ $kodeKat }}" data-kat="{{ $kodeKat }}">
        <div class="pd-kat-judul">
          <span class="pd-ikon"><i class="bx {{ $kategori[$kodeKat]['ikon'] }}"></i></span>
          <h5 class="mb-0">{{ $kategori[$kodeKat]['label'] }}</h5>
        </div>
        <div class="accordion">
          @foreach ($daftar as $t)
            @php
              $cari = implode(' ', array_merge(
                  [$t['judul'], $t['ringkas'] ?? '', $t['kata_kunci'] ?? '', $kategori[$kodeKat]['label']],
                  $t['langkah'] ?? [], $t['tips'] ?? [], $t['awas'] ?? []
              ));
            @endphp
            <div class="accordion-item card pd-topik" id="topik-{{ $t['id'] }}"
                 data-roles="{{ implode(' ', $t['roles']) }}" data-saya="{{ $t['saya'] ? 1 : 0 }}"
                 data-cari="{{ mb_strtolower($polos($cari)) }}">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                        data-bs-target="#isi-{{ $t['id'] }}" aria-expanded="false" aria-controls="isi-{{ $t['id'] }}">
                  <span class="pd-ikon"><i class="bx {{ $t['ikon'] ?? 'bx-help-circle' }}"></i></span>
                  <span class="flex-grow-1 pd-sorot">
                    <span class="pd-judul">{{ $t['judul'] }}</span>
                    @if (! empty($t['ringkas']))<span class="pd-ringkas">{{ $t['ringkas'] }}</span>@endif
                  </span>
                  @if ($t['saya'])
                    <span class="badge bg-label-success me-2 d-none d-sm-inline">Untuk Anda</span>
                  @endif
                </button>
              </h2>
              <div id="isi-{{ $t['id'] }}" class="accordion-collapse collapse">
                <div class="accordion-body pt-3 pd-sorot">
                  <ol class="pd-langkah">
                    @foreach ($t['langkah'] ?? [] as $l)
                      <li>{!! Panduan::teks($l) !!}</li>
                    @endforeach
                  </ol>

                  @if (! empty($t['tips']))
                    <div class="pd-kotak pd-tip">
                      <i class="bx bx-bulb"></i>
                      <div><strong>Tips</strong>
                        <ul>@foreach ($t['tips'] as $x)<li>{!! Panduan::teks($x) !!}</li>@endforeach</ul>
                      </div>
                    </div>
                  @endif
                  @if (! empty($t['awas']))
                    <div class="pd-kotak pd-awas">
                      <i class="bx bx-error"></i>
                      <div><strong>Perhatian</strong>
                        <ul>@foreach ($t['awas'] as $x)<li>{!! Panduan::teks($x) !!}</li>@endforeach</ul>
                      </div>
                    </div>
                  @endif

                  <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
                    @if ($t['tautan'])
                      <a href="{{ $t['tautan'] }}" class="btn btn-sm btn-primary" @if (! empty($t['rute_publik'])) target="_blank" rel="noopener" @endif>
                        <i class="bx bx-right-arrow-circle"></i> Buka halaman
                      </a>
                    @elseif (! empty($t['rute']) && ! $t['saya'])
                      <span class="badge bg-label-secondary"><i class="bx bx-lock-alt"></i> Belum ada izin untuk Anda</span>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-secondary pd-salin" data-id="{{ $t['id'] }}"><i class="bx bx-link"></i> Salin tautan</button>
                    <span class="small text-muted ms-sm-auto">
                      Berlaku untuk:
                      @forelse ($t['roles'] as $r)
                        <span class="badge bg-label-{{ $roles[$r]['warna'] ?? 'secondary' }}">{{ $roles[$r]['label'] ?? $r }}</span>
                      @empty
                        <span class="badge bg-label-secondary">—</span>
                      @endforelse
                    </span>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </section>
    @endforeach

    {{-- Tanpa hasil --}}
    <div class="card mt-4" id="pdKosong" hidden>
      <div class="card-body text-center py-5">
        <i class="bx bx-search-alt pd-kosong-ikon"></i>
        <h5 class="mt-2 mb-1">Panduan tidak ditemukan</h5>
        <p class="text-muted mb-3" id="pdKosongTeks">Coba kata lain yang lebih pendek, misalnya "stok", "jual", atau "akun".</p>
        <button type="button" class="btn btn-primary btn-sm" id="pdCariSemua" hidden></button>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="pdUlang">Kosongkan pencarian</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('js')
<script>
(function () {
  const cari = document.getElementById('pdCari');
  const hapusCari = document.getElementById('pdHapusCari');
  const topik = Array.from(document.querySelectorAll('.pd-topik'));
  const kategori = Array.from(document.querySelectorAll('.pd-kat'));
  const tabs = Array.from(document.querySelectorAll('.pd-tab'));
  const statusEl = document.getElementById('pdStatus');
  const kosong = document.getElementById('pdKosong');
  const tombolSemua = document.getElementById('pdCariSemua');
  let tab = @json($tabAwal);
  const dibukaCari = new Set(); // topik yang dibuka otomatis oleh pencarian

  // Simpan HTML asli bagian yang bisa disorot, supaya sorotan lama bisa dibersihkan.
  topik.forEach(t => t.querySelectorAll('.pd-sorot').forEach(el => { el.dataset.asli = el.innerHTML; }));

  const collapse = el => bootstrap.Collapse.getOrCreateInstance(el.querySelector('.accordion-collapse'), { toggle: false });
  const cocokTab = (t, nama) => nama === 'semua' || (nama === 'saya' ? t.dataset.saya === '1' : t.dataset.roles.split(' ').includes(nama));
  const kata = () => cari.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
  const cocokKata = (t, k) => k.every(w => t.dataset.cari.includes(w));
  const escRe = s => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

  function sorot(el, k) {
    el.innerHTML = el.dataset.asli;
    if (!k.length) return;
    const re = new RegExp('(' + k.map(escRe).join('|') + ')', 'gi');
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    const simpul = [];
    while (walker.nextNode()) simpul.push(walker.currentNode);
    simpul.forEach(n => {
      if (!re.test(n.nodeValue)) return;
      re.lastIndex = 0;
      const span = document.createElement('span');
      span.innerHTML = n.nodeValue.replace(/[&<>]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]))
        .replace(re, '<mark class="pd-cocok">$1</mark>');
      n.replaceWith(...span.childNodes);
    });
  }

  function hitungTab(k) {
    tabs.forEach(b => {
      const n = topik.filter(t => cocokTab(t, b.dataset.tab) && cocokKata(t, k)).length;
      b.querySelector('[data-hitung-tab]').textContent = n;
    });
  }

  function terapkan() {
    const k = kata();
    hapusCari.hidden = !cari.value;
    let tampil = 0;
    const cocok = [];
    topik.forEach(t => {
      const ok = cocokTab(t, tab) && cocokKata(t, k);
      t.hidden = !ok;
      t.querySelectorAll('.pd-sorot').forEach(el => sorot(el, ok ? k : []));
      if (ok) { tampil++; cocok.push(t); }
    });
    kategori.forEach(s => {
      const n = s.querySelectorAll('.pd-topik:not([hidden])').length;
      s.hidden = n === 0;
      const toc = document.querySelector('[data-toc="' + s.dataset.kat + '"]');
      toc.classList.toggle('kosong', n === 0);
      toc.querySelector('[data-hitung-kat]').textContent = n;
    });
    hitungTab(k);

    // Buka otomatis hasil pencarian bila sedikit; tutup lagi yang dibuka pencarian sebelumnya.
    dibukaCari.forEach(t => { if (!k.length || !cocok.includes(t)) { collapse(t).hide(); dibukaCari.delete(t); } });
    if (k.length && cocok.length <= 5) cocok.forEach(t => { collapse(t).show(); dibukaCari.add(t); });

    statusEl.textContent = k.length
      ? tampil + ' topik cocok dengan "' + cari.value.trim() + '"'
      : 'Menampilkan ' + tampil + ' topik';

    kosong.hidden = tampil > 0;
    if (!tampil) {
      const diSemua = topik.filter(t => cocokKata(t, k)).length;
      document.getElementById('pdKosongTeks').textContent = k.length
        ? 'Tidak ada panduan berisi "' + cari.value.trim() + '" di tab ini. Coba kata lain yang lebih pendek, misalnya "stok", "jual", atau "akun".'
        : 'Belum ada topik untuk role ini.';
      tombolSemua.hidden = !(k.length && tab !== 'semua' && diSemua);
      tombolSemua.textContent = 'Lihat ' + diSemua + ' hasil di semua role';
    }
  }

  // Di HP deretan tab bisa lebih lebar dari layar: geser supaya tab aktif terlihat.
  function geserKeTab() {
    const aktif = tabs.find(b => b.dataset.tab === tab);
    if (!aktif) return;
    const w = aktif.parentElement;
    w.scrollLeft += aktif.getBoundingClientRect().left - w.getBoundingClientRect().left - 16;
  }

  function pilihTab(nama, simpanUrl = true) {
    tab = nama;
    tabs.forEach(b => { const aktif = b.dataset.tab === nama; b.classList.toggle('active', aktif); b.setAttribute('aria-selected', aktif); });
    document.querySelectorAll('[data-info-tab]').forEach(el => { el.hidden = el.dataset.infoTab !== nama; });
    geserKeTab();
    if (simpanUrl) {
      const url = new URL(location.href);
      url.searchParams.set('role', nama);
      history.replaceState(null, '', url);
    }
    terapkan();
  }

  let jeda;
  cari.addEventListener('input', () => { clearTimeout(jeda); jeda = setTimeout(terapkan, 120); });
  hapusCari.addEventListener('click', () => { cari.value = ''; terapkan(); cari.focus(); });
  document.getElementById('pdUlang').addEventListener('click', () => { cari.value = ''; terapkan(); cari.focus(); });
  tombolSemua.addEventListener('click', () => pilihTab('semua'));
  tabs.forEach(b => b.addEventListener('click', () => pilihTab(b.dataset.tab)));
  document.getElementById('pdBukaSemua').addEventListener('click', () => topik.filter(t => !t.hidden).forEach(t => collapse(t).show()));
  document.getElementById('pdTutupSemua').addEventListener('click', () => topik.forEach(t => collapse(t).hide()));

  document.addEventListener('keydown', e => {
    const ketik = /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if (e.key === '/' && !ketik) { e.preventDefault(); cari.focus(); cari.select(); }
    if (e.key === 'Escape' && document.activeElement === cari) { cari.value = ''; terapkan(); }
  });

  // Tautan langsung ke topik (#topik-id) + salin tautan.
  topik.forEach(t => t.querySelector('.accordion-collapse').addEventListener('shown.bs.collapse', () => {
    if (!dibukaCari.has(t)) history.replaceState(null, '', location.pathname + location.search + '#' + t.id);
  }));
  document.querySelectorAll('.pd-salin').forEach(b => b.addEventListener('click', () => {
    const url = location.origin + location.pathname + '?role=' + encodeURIComponent(tab) + '#topik-' + b.dataset.id;
    const selesai = () => { b.classList.add('tersalin'); b.innerHTML = '<i class="bx bx-check"></i> Tersalin'; setTimeout(() => { b.classList.remove('tersalin'); b.innerHTML = '<i class="bx bx-link"></i> Salin tautan'; }, 1800); };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(url).then(selesai, () => prompt('Salin tautan ini:', url));
    else prompt('Salin tautan ini:', url);
  }));

  pilihTab(tab, false);
  window.addEventListener('load', geserKeTab);

  const target = location.hash.startsWith('#topik-') ? document.querySelector(location.hash) : null;
  if (target && target.classList.contains('pd-topik')) {
    if (target.hidden) pilihTab('semua');
    collapse(target).show();
    setTimeout(() => target.scrollIntoView({ behavior: 'smooth', block: 'start' }), 250);
  }
})();
</script>
@endsection
