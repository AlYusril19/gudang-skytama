@extends('layouts.katalog')
@section('judul', 'Checkout')
@section('kelasBody', 'kt-ada-aksi')
@section('isi')
    <h1 class="h4 mb-3">Checkout</h1>
    <form action="{{ route('katalog.checkout.simpan') }}" method="POST" id="formCheckout">
        @csrf
        {{-- honeypot anti-bot: disembunyikan dari manusia --}}
        <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="card mb-3">
                    <div class="card-header"><h6 class="mb-0">Data pembeli</h6></div>
                    <div class="card-body">
                        @if (! $mitra)
                            <p class="small text-muted">Belanja tanpa daftar. Mitra Skytama? <a href="{{ route('katalog.masuk') }}">Masuk</a> untuk harga mitra & bayar nanti.</p>
                        @endif
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label" for="nama">Nama penerima *</label>
                                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required autocomplete="name" value="{{ old('nama', $customer->nama ?? $mitra?->name) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="perusahaan">Perusahaan / toko</label>
                                <input type="text" class="form-control" id="perusahaan" name="perusahaan" maxlength="100" autocomplete="organization" value="{{ old('perusahaan') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="hp">No HP / WhatsApp *</label>
                                <input type="tel" class="form-control" id="hp" name="hp" maxlength="20" required autocomplete="tel" placeholder="08…" value="{{ old('hp', $customer->hp ?? $mitra?->nohp) }}">
                                <div class="form-text">Dipakai untuk konfirmasi & melacak order.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="alamat">Alamat lengkap *</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3" autocomplete="street-address" maxlength="1000" required>{{ old('alamat', $mitra?->alamat) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header"><h6 class="mb-0">Pengiriman</h6></div>
                    <div class="card-body">
                        <label class="form-label" for="zona_id">Kota / wilayah tujuan *</label>
                        <select class="form-select mb-2" id="zona_id" name="zona_id">
                            <option value="">— Kota saya tidak ada di daftar —</option>
                            @foreach ($zonas as $z)
                                <option value="{{ $z->id }}" data-tarif="{{ (int) $z->tarif }}" data-mandiri="{{ $z->kirim_mandiri ? 1 : 0 }}"
                                        data-tarif-mandiri="{{ (int) $z->tarif_mandiri }}" data-estimasi="{{ $z->estimasi }}" @selected(old('zona_id') == $z->id)>{{ $z->nama }}</option>
                            @endforeach
                        </select>
                        <div id="kotaLain" class="mb-2">
                            <input type="text" class="form-control" name="kota" maxlength="100" placeholder="Tulis kota/kabupaten tujuan" value="{{ old('kota') }}">
                            <div class="form-text">Ongkir akan dikonfirmasi admin lewat WhatsApp.</div>
                        </div>
                        <div id="pilihKirim">
                            <div class="form-check border rounded-3 py-3 pe-3 ps-5 mb-2">
                                <input class="form-check-input" type="radio" name="pengiriman" value="kurir" id="kirimKurir" @checked(old('pengiriman', 'kurir') === 'kurir')>
                                <label class="form-check-label w-100" for="kirimKurir">Kurir / ekspedisi <span class="float-end fw-semibold" id="tarifKurir"></span>
                                    <div class="small text-muted" id="estimasi"></div></label>
                            </div>
                            <div class="form-check border rounded-3 py-3 pe-3 ps-5" id="opsiMandiri">
                                <input class="form-check-input" type="radio" name="pengiriman" value="mandiri" id="kirimMandiri" @checked(old('pengiriman') === 'mandiri')>
                                <label class="form-check-label w-100" for="kirimMandiri">Kirim mandiri tim Skytama <span class="float-end fw-semibold" id="tarifMandiri"></span>
                                    <div class="small text-muted">Diantar langsung oleh tim teknis Skytama.</div></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header"><h6 class="mb-0">Pembayaran</h6></div>
                    <div class="card-body">
                        <div class="form-check border rounded-3 py-3 pe-3 ps-5 mb-2">
                            <input class="form-check-input" type="radio" name="metode_bayar" value="transfer" id="bayarTransfer" @checked(old('metode_bayar', 'transfer') === 'transfer')>
                            <label class="form-check-label" for="bayarTransfer">Transfer bank <span class="small text-muted">(rekening tampil setelah order dibuat)</span></label>
                        </div>
                        @if ($mitra)
                            <div class="form-check border rounded-3 py-3 pe-3 ps-5">
                                <input class="form-check-input" type="radio" name="metode_bayar" value="tempo" id="bayarTempo" @checked(old('metode_bayar') === 'tempo')>
                                <label class="form-check-label" for="bayarTempo">Bayar nanti <span class="small text-muted">(ditagih lewat portal mitra seperti biasa)</span></label>
                            </div>
                        @endif
                        <label class="form-label mt-3" for="catatan">Catatan untuk admin</label>
                        <textarea class="form-control" id="catatan" name="catatan" rows="2" maxlength="1000">{{ old('catatan') }}</textarea>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card position-sticky" style="top:84px">
                    <div class="card-header"><h6 class="mb-0">Ringkasan order</h6></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($baris as $r)
                            <li class="list-group-item d-flex justify-content-between small">
                                <span>{{ $r['barang']->nama_barang }} × {{ $r['jumlah'] }}</span><span>{{ formatRupiah($r['subtotal']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ formatRupiah($subtotal) }}</span></div>
                        <div class="d-flex justify-content-between"><span>Ongkir</span><span id="ringkasOngkir">—</span></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span class="kt-harga" id="ringkasTotal">{{ formatRupiah($subtotal) }}</span></div>
                        <button class="btn btn-primary w-100 mt-3 d-none d-md-block kt-tombol-order">Buat order</button>
                        <p class="small text-muted mt-2 mb-0">Stok tidak langsung dipotong; admin akan mengonfirmasi order Anda.</p>
                    </div>
                </div>
            </div>
        </div>
        {{-- Bar bawah HP: total + tombol selalu terlihat --}}
        <div class="kt-aksi d-md-none px-3 py-2 d-flex align-items-center justify-content-between gap-3">
            <div style="min-width:0">
                <div class="small text-muted">Total</div>
                <div class="fs-5 kt-harga text-truncate" id="ringkasTotalHp">{{ formatRupiah($subtotal) }}</div>
            </div>
            <button class="btn btn-primary px-4 kt-tombol-order" style="height:44px">Buat order</button>
        </div>
    </form>
@endsection
@push('script')
<script>
(function () {
    const subtotal = {{ (int) $subtotal }};
    const rp = n => 'Rp ' + n.toLocaleString('id-ID');
    const zona = document.getElementById('zona_id');
    function hitung() {
        const opt = zona.selectedOptions[0];
        const ada = !!zona.value;
        document.getElementById('kotaLain').style.display = ada ? 'none' : '';
        document.getElementById('pilihKirim').style.display = ada ? '' : 'none';
        let ongkir = null;
        if (ada) {
            const mandiri = opt.dataset.mandiri === '1';
            document.getElementById('opsiMandiri').style.display = mandiri ? '' : 'none';
            if (!mandiri && document.getElementById('kirimMandiri').checked) document.getElementById('kirimKurir').checked = true;
            const tk = parseInt(opt.dataset.tarif), tm = parseInt(opt.dataset.tarifMandiri);
            document.getElementById('tarifKurir').textContent = rp(tk);
            document.getElementById('tarifMandiri').textContent = tm > 0 ? rp(tm) : 'Gratis';
            document.getElementById('estimasi').textContent = opt.dataset.estimasi ? 'Estimasi ' + opt.dataset.estimasi : '';
            ongkir = document.getElementById('kirimMandiri').checked ? tm : tk;
        }
        document.getElementById('ringkasOngkir').textContent = ongkir === null ? 'dikonfirmasi admin' : (ongkir > 0 ? rp(ongkir) : 'Gratis');
        const teksTotal = rp(subtotal + (ongkir || 0)) + (ongkir === null ? ' + ongkir' : '');
        document.getElementById('ringkasTotal').textContent = teksTotal;
        document.getElementById('ringkasTotalHp').textContent = teksTotal;
    }
    zona.addEventListener('change', hitung);
    document.querySelectorAll('input[name=pengiriman]').forEach(e => e.addEventListener('change', hitung));
    document.getElementById('formCheckout').addEventListener('submit', () => {
        document.querySelectorAll('.kt-tombol-order').forEach(b => { b.disabled = true; b.textContent = 'Memproses…'; });
    });
    hitung();
})();
</script>
@endpush
