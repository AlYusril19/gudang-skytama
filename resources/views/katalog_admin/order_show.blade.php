@extends('layouts.app_sneat')

{{-- v1.9: detail order katalog; konfirmasi = dicatat sebagai penjualan biasa (stok dipotong) --}}
@section('content')
    @php($bolehKelola = auth()->user()->can('order.kelola'))
    @php($pakaiOngkir = $order->pakaiOngkir())
    @php($isiOngkir = ! $order->ditagihTeknisi())
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="mb-0"><a href="{{ route('katalog-order.index') }}" class="text-muted"><i class="bx bx-arrow-back"></i></a> Order {{ $order->kode }}
            <span class="badge bg-{{ $order->warnaStatus() }} align-middle">{{ $order->labelStatus() }}</span></h4>
        <div class="d-flex gap-2">
            @if ($bolehKelola && $order->status === 'dikonfirmasi')
                <form action="{{ route('katalog-order.status', $order->id) }}" method="POST">@csrf<input type="hidden" name="ke" value="dikirim">
                    <button class="btn btn-primary"><i class="bx bx-send"></i> Tandai dikirim</button></form>
            @endif
            @if ($bolehKelola && in_array($order->status, ['dikonfirmasi', 'dikirim']))
                <form action="{{ route('katalog-order.status', $order->id) }}" method="POST">@csrf<input type="hidden" name="ke" value="selesai">
                    <button class="btn btn-success"><i class="bx bx-check"></i> Selesai</button></form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">Barang</h6></div>
                @if ($order->status === 'baru' && $bolehKelola)
                <form action="{{ route('katalog-order.konfirmasi', $order->id) }}" method="POST" onsubmit="return confirm('Konfirmasi order dan catat sebagai penjualan? Stok gudang akan berkurang.')">
                    @csrf
                @endif
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Barang</th><th class="text-end">Harga</th><th style="width:120px">Jumlah</th><th class="text-end">Subtotal</th>
                            @if ($order->status === 'baru')<th class="text-end">Stok gudang</th>@endif</tr></thead>
                        <tbody>
                        @foreach ($order->barang as $b)
                            @php($stok = $b->barang?->stok)
                            @php($lain = $dipesanLain[$b->barang_id] ?? 0)
                            <tr>
                                <td>{{ $b->nama_barang }}@if (! $b->barang_id)<br><small class="text-danger">barang sudah dihapus dari gudang</small>@endif</td>
                                <td class="text-end">{{ formatRupiah($b->harga_satuan) }}@if ($b->diskon_persen > 0)<br><small class="text-muted"><s>{{ formatRupiah($b->harga_normal) }}</s> −{{ (float) $b->diskon_persen }}%</small>@endif</td>
                                <td>
                                    @if ($order->status === 'baru' && $bolehKelola)
                                        <input type="number" name="jumlah[{{ $b->id }}]" class="form-control form-control-sm" min="0" value="{{ old('jumlah.' . $b->id, $b->jumlah) }}">
                                    @else
                                        {{ $b->jumlah }} {{ $b->satuan }}
                                    @endif
                                </td>
                                <td class="text-end">{{ formatRupiah($b->subtotal) }}</td>
                                @if ($order->status === 'baru')
                                    <td class="text-end">
                                        @if ($stok === null) — @else
                                            <span class="{{ $stok < $b->jumlah ? 'text-danger fw-bold' : '' }}">{{ $stok }}</span>
                                            @if ($lain)<br><small class="text-muted" title="Ditahan order baru lain">dipesan lain: {{ $lain }}</small>@endif
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ formatRupiah($order->subtotal) }}</span></div>
                    @if ($order->total_diskon > 0)<div class="d-flex justify-content-between text-success"><span>Termasuk potongan mitra</span><span>{{ formatRupiah($order->total_diskon) }}</span></div>@endif
                    @if ($pakaiOngkir)
                    <div class="d-flex justify-content-between"><span>Ongkir — {{ $order->labelPengiriman() }}</span>
                        <span>{{ $order->ongkir === null ? 'belum diisi' : formatRupiah($order->ongkir) }}</span></div>
                    @else
                    <div class="d-flex justify-content-between"><span>Pengiriman</span><span>{{ $order->labelPengiriman() }}</span></div>
                    @endif
                    <div class="d-flex justify-content-between fw-bold fs-5"><span>Total</span><span>{{ formatRupiah($order->total) }}</span></div>
                    @if ($order->ditagihTeknisi() && $order->status !== 'batal' && (int) $order->ongkir > 0)
                        {{-- Hanya order lama: sejak v1.15 order mitra tanpa ongkir (B25) --}}
                        <div class="alert alert-warning small mt-2 mb-0">Ongkir {{ formatRupiah($order->ongkir) }} tidak ikut tagihan portal mitra (hanya barang). Tagih ongkir ini secara manual.</div>
                    @endif
                </div>
                @if ($order->status === 'baru' && $bolehKelola)
                    <div class="card-body border-top">
                        <h6>Konfirmasi order → catat penjualan</h6>
                        <p class="small text-muted">Jumlah boleh diubah (0 = barang dihapus dari order) bila stok gudang kurang. Penjualan dicatat atas nama Anda, tanggal hari ini, dengan harga order di atas.
                            @if ($order->ditagihTeknisi()) Order mitra: tagihannya muncul di portal mitra web teknisi lewat data penjualan ini. @endif</p>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label" for="customer_id">Customer</label>
                                <select name="customer_id" id="customer_id" class="form-control select2">
                                    <option value="">— Customer baru —</option>
                                    @foreach ($customers as $c)
                                        <option value="{{ $c->id }}" @selected(old('customer_id', $customerUsulan) == $c->id)>{{ $c->nama }}{{ $c->hp ? ' · ' . $c->hp : '' }}{{ $c->mitra_id ? ' (mitra)' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="customer_baru">Nama customer baru</label>
                                <input type="text" name="customer_baru" id="customer_baru" class="form-control" maxlength="255" value="{{ old('customer_baru', $order->perusahaan ?: $order->nama) }}">
                            </div>
                            @if ($isiOngkir)
                            <div class="col-md-3">
                                <label class="form-label" for="ongkir_k">Ongkir</label>
                                <input type="number" name="ongkir" id="ongkir_k" class="form-control" min="0" value="{{ old('ongkir', $order->ongkir) }}" placeholder="isi bila sudah pasti">
                                <div class="form-text">Customer mitra: ongkir jadi 0.</div>
                            </div>
                            @endif
                            <div class="col-12"><button class="btn btn-primary"><i class="bx bx-check-double"></i> Konfirmasi & catat penjualan</button></div>
                        </div>
                    </div>
                </form>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">Pembeli</h6></div>
                <div class="card-body small">
                    <div class="fw-semibold">{{ $order->nama }}</div>
                    @if ($order->perusahaan)<div>{{ $order->perusahaan }}</div>@endif
                    <div>{{ $order->hp }} @if ($wa = \App\Support\Katalog::linkWa($order->hp, "Halo {$order->nama}, terkait order {$order->kode} di " . config('katalog.nama_toko') . '.'))<a href="{{ $wa }}" target="_blank" rel="noopener" class="ms-1"><i class="bx bxl-whatsapp"></i> WA</a>@endif</div>
                    <div style="white-space:pre-line" class="mt-1">{{ $order->alamat }}</div>
                    <div>Kota: {{ $order->kota ?? '-' }}</div>
                    <div class="mt-2">Akun: {{ $order->user ? $order->user->name . ' (mitra)' : 'Tamu' }}</div>
                    @if ($order->customer)<div>Customer: {{ $order->customer->nama }}</div>@endif
                    @if ($order->penjualan_id)<div>Penjualan: #{{ $order->penjualan_id }} <a href="{{ route('penjualan.index', ['search' => $order->customer?->nama]) }}">lihat</a></div>
                    @elseif ($order->dikonfirmasi_pada)<div class="text-danger">Penjualan order ini sudah dihapus (stok sudah kembali).</div>@endif
                    @if ($order->catatan)<div class="mt-2"><b>Catatan pembeli:</b> {{ $order->catatan }}</div>@endif
                    <div class="mt-2 text-muted">Dibuat {{ $order->created_at->format('d/m/Y H:i') }}
                        @if ($order->dikonfirmasi_pada)<br>Dikonfirmasi {{ $order->dikonfirmasi_pada->format('d/m/Y H:i') }}@endif
                        @if ($order->dikirim_pada)<br>Dikirim {{ $order->dikirim_pada->format('d/m/Y H:i') }}@endif
                        @if ($order->selesai_pada)<br>Selesai {{ $order->selesai_pada->format('d/m/Y H:i') }}@endif
                        @if ($order->dibatalkan_pada)<br>Dibatalkan {{ $order->dibatalkan_pada->format('d/m/Y H:i') }}@endif
                        @if ($order->pemroses)<br>Diproses: {{ $order->pemroses->name }}@endif</div>
                </div>
            </div>

            @include('pembayaran._kartu', ['subjek' => $order, 'jenis' => 'order'])

            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">{{ $isiOngkir ? 'Ongkir & catatan' : 'Catatan' }}</h6></div>
                <div class="card-body">
                    <p class="small mb-2">Metode: <b>{{ \App\Models\KatalogOrder::METODE_BAYAR[$order->metode_bayar] ?? $order->metode_bayar }}</b>
                        @if ($order->bukti_bayar)<br><a href="{{ route('katalog-order.bukti', $order->id) }}" target="_blank"><i class="bx bx-paperclip"></i> Lihat bukti transfer</a>@endif</p>
                    @if ($bolehKelola)
                        <form action="{{ route('katalog-order.update', $order->id) }}" method="POST">
                            @csrf @method('PUT')
                            @if ($isiOngkir)
                            <div class="mb-2"><label class="form-label" for="ongkir">Ongkir</label>
                                <input type="number" name="ongkir" id="ongkir" class="form-control" min="0" value="{{ $order->ongkir }}" placeholder="kosong = belum diisi"></div>
                            @endif
                            <div class="mb-2"><label class="form-label" for="catatan_admin">Catatan admin</label>
                                <textarea name="catatan_admin" id="catatan_admin" class="form-control" rows="2">{{ $order->catatan_admin }}</textarea></div>
                            <button class="btn btn-outline-primary btn-sm">Simpan</button>
                        </form>
                    @elseif ($pakaiOngkir)
                        <p class="small mb-0">Ongkir: {{ $order->ongkir === null ? 'belum diisi' : formatRupiah($order->ongkir) }}</p>
                    @endif
                </div>
            </div>

            @if ($bolehKelola && $order->status !== 'batal' && $order->status !== 'selesai')
                <div class="card border-danger">
                    <div class="card-body">
                        @if ($order->bolehBatal())
                            <form action="{{ route('katalog-order.batal', $order->id) }}" method="POST" onsubmit="return confirm('Batalkan order ini?')">
                                @csrf
                                <label class="form-label" for="alasan">Batalkan order</label>
                                <input type="text" name="alasan" id="alasan" class="form-control mb-2" maxlength="500" placeholder="Alasan pembatalan" required>
                                <button class="btn btn-outline-danger btn-sm">Batalkan</button>
                            </form>
                        @else
                            <p class="small text-muted mb-0">Untuk membatalkan: hapus dulu penjualan #{{ $order->penjualan_id }} di menu Penjualan (stok kembali), lalu batalkan order di sini.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
