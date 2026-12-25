<?php

namespace App\Http\Controllers\Katalog;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\KatalogOngkirZona;
use App\Models\KatalogOrder;
use App\Support\Katalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Checkout, halaman order, pelacakan, dan upload bukti transfer untuk pembeli katalog (v1.9). */
class OrderPembeliController extends Controller
{
    public function checkout()
    {
        $isi = KeranjangController::isi();
        if (! $isi['baris']) {
            return redirect()->route('katalog.keranjang')->with('error', 'Keranjang masih kosong.');
        }
        if ($isi['adaMasalah']) {
            return redirect()->route('katalog.keranjang')->with('error', 'Ada jumlah yang melebihi stok tersedia. Sesuaikan dulu.');
        }
        $zonas = KatalogOngkirZona::aktif()->orderBy('nama')->get();
        $customer = Katalog::customerMitra($isi['mitra']);

        return view('katalog.checkout', $isi + compact('zonas', 'customer'));
    }

    public function simpan(Request $request)
    {
        // Honeypot: kolom tersembunyi yang hanya diisi bot.
        if (filled($request->input('website'))) {
            return redirect()->route('katalog.index');
        }

        $mitra = Katalog::mitra();
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'perusahaan' => 'nullable|string|max:100',
            'hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'alamat' => 'required|string|max:1000',
            'zona_id' => ['nullable', 'integer', Rule::exists('katalog_ongkir_zona', 'id')->where('aktif', true)],
            'kota' => 'required_without:zona_id|nullable|string|max:100',
            'pengiriman' => 'required|in:kurir,mandiri',
            'metode_bayar' => ['required', Rule::in([$mitra ? 'tempo' : 'transfer'])], // v1.15: mitra selalu ditagih lewat web teknisi
            'catatan' => 'nullable|string|max:1000',
        ], [
            'kota.required_without' => 'Pilih kota/zona pengiriman, atau tulis kota bila tidak ada di daftar.',
            'hp.regex' => 'Nomor HP/WA tidak valid.',
            'metode_bayar.in' => 'Cara bayar berubah. Muat ulang halaman checkout, lalu kirim lagi.',
        ]);

        // Ongkir: zona terdaftar → tarif zona (kurir atau kirim mandiri); tidak terdaftar → dikonfirmasi admin.
        $zona = ! empty($data['zona_id']) ? KatalogOngkirZona::find($data['zona_id']) : null;
        $pengiriman = $data['pengiriman'];
        $ongkir = null;
        if (! $zona) {
            $pengiriman = 'konfirmasi';
        } elseif ($pengiriman === 'mandiri') {
            if (! $zona->kirim_mandiri) {
                return back()->withInput()->with('error', "Kirim mandiri tim Skytama belum melayani {$zona->nama}.");
            }
            $ongkir = (int) $zona->tarif_mandiri;
        } else {
            $ongkir = (int) $zona->tarif;
        }
        if ($mitra) {
            // Mitra tanpa ongkir (lihat KatalogOrder::pakaiOngkir), jadi tidak ada yang perlu dikonfirmasi admin.
            $ongkir = 0;
            $pengiriman = $pengiriman === 'konfirmasi' ? 'kurir' : $pengiriman;
        }

        $keranjang = session(Katalog::KERANJANG, []);
        if (! $keranjang) {
            return redirect()->route('katalog.keranjang')->with('error', 'Keranjang masih kosong.');
        }
        $diskon = Katalog::diskonUntuk($mitra);

        DB::beginTransaction();
        try {
            // Kunci barang urut id lebih dulu; stok semu dibaca SETELAH kunci didapat, jadi dua pembeli
            // yang memesan barang sama diproses bergantian dan pembeli kedua melihat pesanan pertama.
            $barangs = Barang::whereIn('id', collect(array_keys($keranjang))->map(fn ($i) => (int) $i)->sort()->values())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $dipesan = Katalog::dipesan($barangs->keys()->all());

            $kurang = [];
            foreach ($keranjang as $id => $jumlah) {
                $barang = $barangs[$id] ?? null;
                if (! $barang || $barang->status === Barang::STATUS_ARSIP) {
                    unset($keranjang[$id]);
                    $kurang[] = 'Ada barang yang sudah tidak dijual dan dihapus dari keranjang.';
                    continue;
                }
                $tersedia = Katalog::tersedia($barang, $dipesan);
                if ($jumlah > $tersedia) {
                    $kurang[] = $tersedia > 0
                        ? "Stok {$barang->nama_barang} tinggal {$tersedia} (baru saja dipesan pembeli lain)."
                        : "Stok {$barang->nama_barang} baru saja habis dipesan pembeli lain.";
                }
            }
            if ($kurang) {
                DB::rollBack();
                session([Katalog::KERANJANG => $keranjang]);

                return redirect()->route('katalog.keranjang')->with('error', implode(' ', array_unique($kurang)));
            }

            $order = KatalogOrder::create([
                'kode' => Katalog::buatKode(),
                'user_id' => $mitra?->id,
                'nama' => $data['nama'],
                'perusahaan' => $data['perusahaan'] ?? null,
                'hp' => Katalog::normalisasiHp($data['hp']),
                'alamat' => $data['alamat'],
                'zona_id' => $zona?->id,
                'kota' => $zona?->nama ?? $data['kota'],
                'pengiriman' => $pengiriman,
                'ongkir' => $ongkir,
                'metode_bayar' => $data['metode_bayar'],
                'status_bayar' => 'belum',
                'catatan' => $data['catatan'] ?? null,
                'status' => KatalogOrder::BARU,
                'ip' => $request->ip(),
            ]);

            $subtotal = 0;
            $totalDiskon = 0;
            foreach ($keranjang as $id => $jumlah) {
                $barang = $barangs[$id];
                $harga = Katalog::harga($barang->harga_jual, $diskon);
                $order->barang()->create([
                    'barang_id' => $barang->id,
                    'nama_barang' => $barang->nama_barang,
                    'satuan' => $barang->kategori?->satuan,
                    'jumlah' => $jumlah,
                    'harga_normal' => $barang->harga_jual,
                    'diskon_persen' => $diskon,
                    'harga_satuan' => $harga,
                    'subtotal' => $harga * $jumlah,
                ]);
                $subtotal += $harga * $jumlah;
                $totalDiskon += ((int) $barang->harga_jual - $harga) * $jumlah;
            }
            $order->update(['subtotal' => $subtotal, 'total_diskon' => $totalDiskon, 'total' => $subtotal + (int) $ongkir]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->with('error', 'Order gagal disimpan. Silakan coba lagi.');
        }

        session()->forget(Katalog::KERANJANG);
        session()->push(Katalog::AKSES_ORDER, $order->kode);
        Katalog::kabariAdmin(Katalog::pesanOrderBaru($order));

        return redirect()->route('katalog.order', $order->kode)->with('baru', true);
    }

    public function lacak()
    {
        return view('katalog.lacak');
    }

    public function cari(Request $request)
    {
        $data = $request->validate(['kode' => 'required|string|max:20', 'hp' => 'required|string|max:20']);
        $order = KatalogOrder::where('kode', strtoupper(trim($data['kode'])))
            ->where('hp', Katalog::normalisasiHp($data['hp']))->first();
        if (! $order) {
            return back()->withInput()->with('error', 'Order tidak ditemukan. Periksa kode order dan nomor HP.');
        }
        session()->push(Katalog::AKSES_ORDER, $order->kode);

        return redirect()->route('katalog.order', $order->kode);
    }

    public function show(string $kode)
    {
        $order = $this->orderMilikPembeli($kode);
        if (! $order) {
            return redirect()->route('katalog.lacak')->with('error', 'Masukkan kode order dan nomor HP untuk melihat order.');
        }
        $order->load('barang.barang.galeri');
        $rekening = Katalog::setting('katalog_rekening');
        $wa = Katalog::linkWa(Katalog::setting('katalog_wa'), "Halo Skytama, saya ingin menanyakan order {$order->kode}.");

        return view('katalog.order', compact('order', 'rekening', 'wa'));
    }

    public function bukti(Request $request, string $kode)
    {
        $order = $this->orderMilikPembeli($kode);
        abort_unless($order, 404);
        if ($order->status === KatalogOrder::BATAL || $order->status_bayar === 'lunas' || $order->ditagihTeknisi()) {
            return back()->with('error', 'Order ini tidak memerlukan bukti transfer.');
        }
        $request->validate(['bukti' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048']);

        $lama = $order->bukti_bayar;
        $order->update(['bukti_bayar' => $request->file('bukti')->store('katalog_bukti', 'local')]);
        if ($lama) {
            \Storage::disk('local')->delete($lama);
        }
        Katalog::kabariAdmin("<b>Bukti transfer masuk</b> untuk order {$order->kode} (" . e($order->nama) . ', ' . formatRupiah($order->total) . ').');

        return back()->with('success', 'Bukti transfer terkirim. Admin akan mengecek pembayaran Anda.');
    }

    /** Order hanya bisa dibuka oleh sesi yang membuat/melacaknya (kode + HP) atau akun mitra pemiliknya. */
    private function orderMilikPembeli(string $kode): ?KatalogOrder
    {
        $order = KatalogOrder::where('kode', strtoupper($kode))->first();
        if (! $order) {
            return null;
        }
        $mitra = Katalog::mitra();
        $bolehSesi = in_array($order->kode, session(Katalog::AKSES_ORDER, []), true);

        return ($bolehSesi || ($mitra && $order->user_id === $mitra->id)) ? $order : null;
    }
}
