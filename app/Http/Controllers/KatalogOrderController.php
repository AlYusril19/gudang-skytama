<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\KatalogOrder;
use App\Support\Katalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Panel admin: order dari katalog online (v1.9). Konfirmasi = order dicatat sebagai penjualan
 * biasa ke customer (stok dipotong di sini), sehingga tagihan mitra tetap muncul di web teknisi
 * lewat API penjualan yang sudah ada. Pembatalan setelah konfirmasi: hapus dulu penjualannya di
 * menu Penjualan (stok kembali), lalu order bisa dibatalkan.
 */
class KatalogOrderController extends Controller
{
    private const PER_PAGE = 100;

    public function index(Request $request)
    {
        $status = array_key_exists($request->get('status'), KatalogOrder::STATUS) ? $request->get('status') : null;
        $search = trim((string) $request->input('search'));

        $orders = KatalogOrder::with('user')->withCount('barang')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('kode', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('perusahaan', 'like', "%{$search}%")
                  ->orWhere('hp', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $jumlahStatus = KatalogOrder::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('katalog_admin.order_index', compact('orders', 'status', 'search', 'jumlahStatus'));
    }

    public function show(KatalogOrder $order)
    {
        $order->load('barang.barang', 'user', 'customer', 'penjualan', 'zona', 'pemroses');
        $dipesanLain = Katalog::dipesan($order->barang->pluck('barang_id')->filter()->values()->all(), $order->id);
        $customers = Customer::aktif()->orderBy('nama')->get(['id', 'nama', 'hp', 'mitra_id']);
        $customerUsulan = $order->customer_id
            ?? ($order->user_id ? Customer::aktif()->where('mitra_id', $order->user_id)->value('id') : null)
            ?? Customer::aktif()->where('hp', $order->hp)->value('id');

        return view('katalog_admin.order_show', compact('order', 'dipesanLain', 'customers', 'customerUsulan'));
    }

    public function konfirmasi(Request $request, KatalogOrder $order)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', Customer::ARSIP))],
            'customer_baru' => 'required_without:customer_id|nullable|string|max:255|unique:customers,nama',
            'jumlah' => 'required|array',
            'jumlah.*' => 'integer|min:0|max:' . Katalog::MAKS_JUMLAH,
            'ongkir' => 'nullable|integer|min:0',
        ], ['customer_baru.required_without' => 'Pilih customer, atau isi nama customer baru.']);

        try {
            DB::transaction(function () use ($order, $data, $request) {
                $order = KatalogOrder::whereKey($order->id)->lockForUpdate()->first();
                if ($order->status !== KatalogOrder::BARU) {
                    throw new RuntimeException('Order ini sudah diproses.');
                }
                $customer = ! empty($data['customer_id'])
                    ? Customer::find($data['customer_id'])
                    : Customer::create([
                        'nama' => $data['customer_baru'],
                        'hp' => $order->hp,
                        // customer baru dari order mitra langsung terhubung ke akun mitranya
                        'mitra_id' => $order->user_id && ! Customer::where('mitra_id', $order->user_id)->exists() ? $order->user_id : null,
                    ]);
                if (array_key_exists('ongkir', $data) && $data['ongkir'] !== null) {
                    $order->ongkir = $data['ongkir'];
                }

                $penjualan = Katalog::catatPenjualan($order, $customer, array_map('intval', $data['jumlah']), $request->user());

                $order->fill([
                    'customer_id' => $customer->id,
                    'penjualan_id' => $penjualan->id,
                    'status' => KatalogOrder::DIKONFIRMASI,
                    'diproses_oleh' => $request->user()->id,
                    'dikonfirmasi_pada' => now(),
                ])->save();
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order dikonfirmasi dan dicatat sebagai penjualan. Stok gudang sudah berkurang.');
    }

    public function status(Request $request, KatalogOrder $order)
    {
        $ke = $request->validate(['ke' => 'required|in:dikirim,selesai'])['ke'];
        $boleh = [
            KatalogOrder::DIKIRIM => [KatalogOrder::DIKONFIRMASI],
            KatalogOrder::SELESAI => [KatalogOrder::DIKONFIRMASI, KatalogOrder::DIKIRIM],
        ];
        if (! in_array($order->status, $boleh[$ke], true)) {
            return back()->with('error', 'Status order tidak bisa diubah ke ' . KatalogOrder::STATUS[$ke] . '.');
        }
        $order->update([
            'status' => $ke,
            $ke === KatalogOrder::DIKIRIM ? 'dikirim_pada' : 'selesai_pada' => now(),
            'diproses_oleh' => $request->user()->id,
        ]);

        return back()->with('success', 'Status order: ' . KatalogOrder::STATUS[$ke] . '.');
    }

    public function batal(Request $request, KatalogOrder $order)
    {
        $alasan = $request->validate(['alasan' => 'required|string|max:500'])['alasan'];
        if (! $order->bolehBatal()) {
            return back()->with('error', $order->penjualan_id
                ? 'Order sudah menjadi penjualan. Hapus dulu penjualannya di menu Penjualan (stok kembali), lalu batalkan order.'
                : 'Order ini tidak bisa dibatalkan.');
        }
        $order->update([
            'status' => KatalogOrder::BATAL,
            'dibatalkan_pada' => now(),
            'diproses_oleh' => $request->user()->id,
            'catatan_admin' => trim(($order->catatan_admin ? $order->catatan_admin . "\n" : '') . 'Batal: ' . $alasan),
        ]);

        return back()->with('success', 'Order dibatalkan. Stok yang ditahan order ini kembali tersedia di katalog.');
    }

    /** Ubah ongkir, status bayar, dan catatan admin. */
    public function update(Request $request, KatalogOrder $order)
    {
        $data = $request->validate([
            'ongkir' => 'nullable|integer|min:0',
            'status_bayar' => 'required|in:belum,lunas',
            'catatan_admin' => 'nullable|string|max:2000',
        ]);
        $order->fill($data);
        $order->total = (int) $order->subtotal + (int) $order->ongkir;
        $order->save();

        return back()->with('success', 'Order diperbarui.');
    }

    public function bukti(KatalogOrder $order)
    {
        abort_unless($order->bukti_bayar && Storage::disk('local')->exists($order->bukti_bayar), 404);

        return Storage::disk('local')->response($order->bukti_bayar);
    }
}
