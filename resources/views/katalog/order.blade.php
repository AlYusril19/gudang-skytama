@extends('layouts.katalog')
@section('judul', 'Order ' . $order->kode)
@section('isi')
    @if (session('baru'))
        <div class="card mb-3 border-success">
            <div class="card-body text-center">
                <i class="bx bx-check-circle text-success" style="font-size:3rem"></i>
                <h4 class="mb-1">Order berhasil dibuat</h4>
                <p class="mb-2">Simpan kode order Anda: <b class="fs-5">{{ $order->kode }}</b></p>
                <p class="small text-muted mb-0">Untuk melacak, buka menu <i>Lacak</i> lalu masukkan kode ini dan nomor HP {{ $order->hp }}.</p>
            </div>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Order {{ $order->kode }}</h1>
        <span class="badge bg-{{ $order->warnaStatus() }} fs-6">{{ $order->labelStatus() }}</span>
    </div>
    @if ($order->status !== \App\Models\KatalogOrder::BATAL)
        {{-- Progres order: urutan status memang berurutan, jadi ditampilkan sebagai langkah --}}
        @php($urutan = ['baru', 'dikonfirmasi', 'dikirim', 'selesai'])
        @php($posisi = array_search($order->status, $urutan, true))
        <ol class="kt-langkah mb-3">
            @foreach ($urutan as $i => $st)
                <li class="{{ $i <= $posisi ? 'lewat' : '' }} {{ $i === $posisi ? 'kini' : '' }}">{{ ['baru' => 'Dipesan', 'dikonfirmasi' => 'Dikonfirmasi', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'][$st] }}</li>
            @endforeach
        </ol>
    @endif
    @php($hariBatal = (int) config('katalog.batal_otomatis_hari'))
    @if ($order->status === \App\Models\KatalogOrder::BARU && $hariBatal > 0)
        <div class="alert alert-info small">Order ini menunggu konfirmasi admin. Bila belum dikonfirmasi sampai
            {{ $order->created_at->copy()->addDays($hariBatal)->format('d/m/Y H:i') }}, order batal otomatis.</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <ul class="list-group list-group-flush">
                    @foreach ($order->barang as $b)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $b->nama_barang }} <span class="text-muted">× {{ $b->jumlah }}</span>
                                <span class="d-block small text-muted">{{ formatRupiah($b->harga_satuan) }}@if ($b->diskon_persen > 0) <s>{{ formatRupiah($b->harga_normal) }}</s>@endif</span></span>
                            <span>{{ formatRupiah($b->subtotal) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ formatRupiah($order->subtotal) }}</span></div>
                    @if ($order->pakaiOngkir())
                    <div class="d-flex justify-content-between gap-3"><span>Ongkir <span class="d-block small text-muted">{{ $order->labelPengiriman() }}</span></span>
                        <span class="text-end">{{ $order->ongkir === null ? 'menunggu konfirmasi admin' : ($order->ongkir > 0 ? formatRupiah($order->ongkir) : 'Gratis') }}</span></div>
                    @else
                    <div class="d-flex justify-content-between gap-3"><span>Pengiriman</span><span class="text-end">{{ $order->labelPengiriman() }}</span></div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span class="kt-harga">{{ formatRupiah($order->total) }}{{ $order->ongkir === null && $order->pakaiOngkir() ? ' + ongkir' : '' }}</span></div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body small">
                    <div><b>{{ $order->nama }}</b>@if ($order->perusahaan), {{ $order->perusahaan }}@endif</div>
                    <div>{{ $order->hp }}</div>
                    <div style="white-space:pre-line">{{ $order->alamat }}</div>
                    <div>Kota: {{ $order->kota ?? '-' }}</div>
                    @if ($order->catatan)<div class="mt-1 text-muted">Catatan: {{ $order->catatan }}</div>@endif
                    <div class="mt-1 text-muted">Dibuat {{ $order->created_at->format('d/m/Y H:i') }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">Pembayaran</h6></div>
                <div class="card-body">
                    @if ($order->status === 'batal')
                        <p class="mb-0 text-muted">Order dibatalkan.</p>
                    @elseif ($order->ditagihTeknisi())
                        <p class="mb-0">Order ini masuk tagihan bulanan di portal mitra setelah dikonfirmasi.@if ($order->metode_bayar === 'transfer') Bila Anda sudah mentransfer, hubungi admin supaya tidak ditagih lagi.@endif</p>
                    @elseif ($order->status_bayar === 'lunas')
                        <p class="mb-0 text-success"><i class="bx bx-check-circle"></i> Pembayaran sudah diterima.</p>
                    @else
                        <p class="mb-2">Transfer sebesar <b>{{ formatRupiah($order->total) }}</b>{{ $order->ongkir === null ? ' + ongkir (tunggu konfirmasi admin)' : '' }} ke:</p>
                        <div class="bg-lighter rounded p-2 mb-3" style="white-space:pre-line">{{ $rekening ?: 'Nomor rekening akan dikirim admin lewat WhatsApp.' }}</div>
                        @if ($order->bukti_bayar)
                            <p class="small text-success mb-2"><i class="bx bx-check"></i> Bukti transfer sudah dikirim. Kirim ulang bila perlu:</p>
                        @endif
                        <form action="{{ route('katalog.order.bukti', $order->kode) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <label class="form-label small" for="bukti">Upload bukti transfer (jpg/png/pdf, maks 2 MB)</label>
                            <div class="input-group">
                                <input type="file" class="form-control" id="bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required>
                                <button class="btn btn-outline-primary">Kirim</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
            @if ($wa)
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-success w-100 py-2"><i class="bx bxl-whatsapp"></i> Tanya admin via WhatsApp</a>
            @endif
        </div>
    </div>
@endsection
