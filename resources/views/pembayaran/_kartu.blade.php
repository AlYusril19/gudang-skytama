{{--
  v1.15: kartu pembayaran di detail penjualan / pembelian / order katalog.
  $subjek = model, $jenis = penjualan|pembelian|order. Catatan: jangan pakai kelas .alert (hilang sendiri 3,5 detik).
--}}
@can('pembayaran.lihat')
@php
    $r = \App\Support\Pembayaran::untuk($subjek);
    $riwayat = \App\Support\Pembayaran::riwayat($subjek);
    $masuk = $jenis !== 'pembelian';
    $aktif = $jenis !== 'order' || $subjek->status === 'baru' || $subjek->penjualan_id;
    $bolehCatat = $r && $aktif && auth()->user()->can('pembayaran.catat');
    $kasAktif = $bolehCatat ? \App\Models\KasRekening::where('aktif', true)->urut()->get() : collect();
    $buktiOrder = $jenis === 'order' && $subjek->bukti_bayar;
    $idStruk = match ($jenis) { 'penjualan' => $subjek->id, 'order' => $subjek->penjualan_id, default => null };
    $bolehStruk = $idStruk && ! \App\Support\Pembayaran::alasanTanpaStruk($r) && auth()->user()->can('penjualan.lihat');
@endphp
<div class="card mb-3" id="pembayaran">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bx bx-wallet me-1"></i> Pembayaran</h5>
        @if ($r)
            @php([$label, $warna] = \App\Support\Pembayaran::STATUS[$r['status']])
            <span class="badge bg-label-{{ $warna }}">{{ $label }}</span>
        @else
            <span class="badge bg-label-secondary">Di web teknisi</span>
        @endif
    </div>
    <div class="card-body">
        @if (! $r)
            <p class="mb-0">{{ $subjek->kegiatan ?? null ? 'Barang dari kegiatan teknisi. Bila ditagihkan, tagihan dan pembayarannya ada di web teknisi.' : 'Penjualan ke mitra. Tagihan dan pembayarannya ada di web teknisi.' }}</p>
        @else
            <dl class="row mb-2">
                <dt class="col-6 fw-normal">Total tagihan</dt><dd class="col-6 text-end mb-1">{{ formatRupiah($r['total']) }}</dd>
                @if ($r['ongkir'])<dt class="col-12 fw-normal small text-muted mb-1">Termasuk ongkir {{ formatRupiah($r['ongkir']) }}</dt>@endif
                <dt class="col-6 fw-normal">{{ $masuk ? 'Sudah diterima' : 'Sudah dibayar' }}</dt><dd class="col-6 text-end mb-1">{{ formatRupiah($r['dibayar']) }}</dd>
                <dt class="col-6">Sisa</dt><dd class="col-6 text-end fw-semibold mb-0">{{ formatRupiah($r['sisa']) }}</dd>
            </dl>
            @if ($r['status'] === 'lebih_bayar')
                <p class="small text-danger">Uang yang diterima lebih {{ formatRupiah($r['dibayar'] - $r['total']) }} dari tagihan. Catat pengembaliannya setelah uang dikirim kembali.</p>
            @elseif ($r['status'] === 'tidak_dicatat')
                <p class="small text-muted">Transaksi ini dibuat sebelum pencatatan pembayaran ada. Boleh dilengkapi bila datanya masih ada.</p>
            @endif
            @if ($bolehStruk)
                <a href="{{ route('penjualan.struk', $idStruk) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm mb-3"><i class="bx bx-printer me-1"></i> Cetak struk</a>
            @endif
        @endif

        @foreach ($riwayat as $b)
            <div class="border-top py-2 small">
                <div class="d-flex justify-content-between">
                    <span class="{{ $b->sah() ? '' : 'text-decoration-line-through text-muted' }}">{{ $b->jenis === 'bayar' ? 'Pembayaran' : 'Pengembalian' }} · {{ $b->metode === 'tunai' ? 'Tunai' : 'Transfer' }}</span>
                    <span class="fw-semibold {{ $b->sah() ? '' : 'text-decoration-line-through text-muted' }}">{{ $b->jenis === 'bayar' ? '' : '−' }}{{ formatRupiah($b->nominal) }}</span>
                </div>
                <div class="text-muted">{{ $b->waktu_bayar->format('d/m/Y H:i') }} · {{ $b->arah === 'masuk' ? 'ke' : 'dari' }} {{ $b->rekening->label() }}</div>
                @if ($b->pihak_bank || $b->pihak_rekening || $b->pihak_atas_nama)
                    <div class="text-muted">{{ $b->arah === 'masuk' ? 'Dari' : 'Ke' }} {{ trim("{$b->pihak_bank} {$b->pihak_rekening}") }}@if ($b->pihak_atas_nama) a.n. {{ $b->pihak_atas_nama }}@endif</div>
                @endif
                @if ($b->nomor_referensi)<div class="text-muted">Ref {{ $b->nomor_referensi }}</div>@endif
                @if ($b->catatan)<div>{{ $b->catatan }}</div>@endif
                <div class="text-muted">Dicatat {{ $b->pencatat->name ?? '-' }}, {{ $b->created_at->format('d/m/Y H:i') }}
                    @if ($b->bukti) · <a href="{{ route('pembayaran.bukti', $b->id) }}" target="_blank" rel="noopener">Lihat bukti</a>@endif</div>
                @if (! $b->sah())
                    <div class="text-danger">Dibatalkan {{ $b->pembatal->name ?? '-' }}, {{ $b->dibatalkan_pada?->format('d/m/Y H:i') }}: {{ $b->alasan_batal }}</div>
                @elseif (auth()->user()->can('pembayaran.batal'))
                    <details class="mt-1">
                        <summary class="text-danger">Batalkan karena salah catat</summary>
                        <form action="{{ route('pembayaran.batal', $b->id) }}" method="POST" class="input-group input-group-sm mt-1">
                            @csrf
                            <input type="text" name="alasan_batal" class="form-control" maxlength="255" placeholder="Alasan" aria-label="Alasan pembatalan" required>
                            <button class="btn btn-outline-danger">Batalkan</button>
                        </form>
                    </details>
                @endif
            </div>
        @endforeach

        @if ($bolehCatat && ($r['sisa'] > 0 || $r['dibayar'] > 0))
            <details class="border-top pt-3 mt-2" @if ($errors->any() || old('kunci_kirim')) open @endif>
                <summary class="btn btn-primary btn-sm"><i class="bx bx-plus"></i> Catat pembayaran</summary>
                <form action="{{ route('pembayaran.store', [$jenis, $subjek->id]) }}" method="POST" enctype="multipart/form-data" class="row g-2 mt-2" data-form-bayar>
                    @csrf
                    <input type="hidden" name="kunci_kirim" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <div class="col-12"><label class="form-label" for="byJenis">Jenis</label>
                        <select name="jenis" id="byJenis" class="form-select">
                            @if ($r['sisa'] > 0)<option value="bayar">{{ $masuk ? 'Uang masuk dari pembeli' : 'Uang keluar ke supplier' }}</option>@endif
                            @if ($r['dibayar'] > 0)<option value="pengembalian" @selected(old('jenis') === 'pengembalian')>{{ $masuk ? 'Pengembalian uang ke pembeli' : 'Pengembalian uang dari supplier' }}</option>@endif
                        </select></div>
                    <div class="col-sm-6"><label class="form-label" for="byNominal">Nominal (Rp)</label>
                        <input type="number" name="nominal" id="byNominal" class="form-control" min="1" step="1" value="{{ old('nominal', $r['sisa'] ?: null) }}" required></div>
                    <div class="col-sm-6"><label class="form-label" for="byWaktu">Waktu bayar</label>
                        <input type="datetime-local" name="waktu_bayar" id="byWaktu" class="form-control" value="{{ old('waktu_bayar', now()->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="col-sm-6"><label class="form-label" for="byMetode">Metode</label>
                        <select name="metode" id="byMetode" class="form-select">
                            <option value="transfer" @selected(old('metode', 'transfer') === 'transfer')>Transfer</option>
                            <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                        </select></div>
                    <div class="col-sm-6"><label class="form-label" for="byKas">Kas / rekening kita</label>
                        <select name="kas_rekening_id" id="byKas" class="form-select" required>
                            <option value="">Pilih</option>
                            @foreach ($kasAktif as $k)
                                <option value="{{ $k->id }}" data-metode="{{ $k->jenis === 'bank' ? 'transfer' : 'tunai' }}" @selected((int) old('kas_rekening_id') === $k->id)>{{ $k->label() }}</option>
                            @endforeach
                        </select></div>
                    @if (! $kasAktif->contains('jenis', 'bank'))
                        <div class="col-12 small text-danger">Belum ada rekening bank. Superadmin perlu menambahkannya di menu Kas &amp; Rekening.</div>
                    @endif
                    <div class="col-12 row g-2 m-0 p-0" data-transfer>
                        <div class="col-sm-6"><label class="form-label" for="byBank">Bank {{ $masuk ? 'pembeli' : 'supplier' }}</label>
                            <input type="text" name="pihak_bank" id="byBank" class="form-control" maxlength="60" value="{{ old('pihak_bank') }}"></div>
                        <div class="col-sm-6"><label class="form-label" for="byRek">No. rekening {{ $masuk ? 'pembeli' : 'supplier' }}</label>
                            <input type="text" name="pihak_rekening" id="byRek" class="form-control" maxlength="40" inputmode="numeric" value="{{ old('pihak_rekening') }}"></div>
                        <div class="col-sm-6"><label class="form-label" for="byAn">Atas nama</label>
                            <input type="text" name="pihak_atas_nama" id="byAn" class="form-control" maxlength="100" value="{{ old('pihak_atas_nama') }}"></div>
                        <div class="col-sm-6"><label class="form-label" for="byRef">No. referensi</label>
                            <input type="text" name="nomor_referensi" id="byRef" class="form-control" maxlength="64" value="{{ old('nomor_referensi') }}"></div>
                    </div>
                    <div class="col-12"><label class="form-label" for="byBukti">Foto bukti</label>
                        <input type="file" name="bukti" id="byBukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="form-text">jpg, png, atau pdf, maksimal 4 MB. Transfer wajib punya bukti atau nomor referensi.</div>
                        @if ($buktiOrder)
                            <div class="form-check mt-1"><input type="checkbox" name="pakai_bukti_order" value="1" id="byBuktiOrder" class="form-check-input" checked>
                                <label class="form-check-label" for="byBuktiOrder">Pakai bukti yang diunggah pembeli bila tidak memilih file</label></div>
                        @endif</div>
                    <div class="col-12"><label class="form-label" for="byCatatan">Catatan</label>
                        <input type="text" name="catatan" id="byCatatan" class="form-control" maxlength="255" value="{{ old('catatan') }}"></div>
                    <div class="col-12"><button class="btn btn-primary">Simpan</button></div>
                </form>
            </details>
            <script>
                // Hanya tampilkan kas yang cocok dengan metode; server tetap memeriksa ulang.
                (function () {
                    const f = document.querySelector('[data-form-bayar]'), kas = f.kas_rekening_id;
                    const sesuaikan = () => {
                        for (const o of kas.options) if (o.dataset.metode) o.hidden = o.disabled = o.dataset.metode !== f.metode.value;
                        if (kas.selectedOptions[0]?.disabled) kas.value = '';
                        f.querySelector('[data-transfer]').hidden = f.metode.value === 'tunai';
                    };
                    f.metode.addEventListener('change', sesuaikan);
                    sesuaikan();
                })();
            </script>
        @endif
    </div>
</div>
@endcan
