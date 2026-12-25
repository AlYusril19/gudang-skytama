<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranDitolak;
use App\Models\KatalogOrder;
use App\Models\Pembelian;
use App\Models\PembayaranTransaksi;
use App\Models\Penjualan;
use App\Support\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Pembayaran transaksi milik gudang & daftar Tagihan Gudang (v1.15). Aturan bisnis di App\Support\Pembayaran. */
class PembayaranController extends Controller
{
    private const PER_PAGE = 100;

    /** Piutang (penjualan) & hutang (pembelian) milik gudang. */
    public function tagihan(Request $request)
    {
        $jenis = $request->input('jenis') === Pembayaran::PEMBELIAN ? Pembayaran::PEMBELIAN : Pembayaran::PENJUALAN;
        $semua = $request->input('tampil') === 'semua';
        $search = trim((string) $request->input('search'));
        $pihak = $jenis === Pembayaran::PENJUALAN ? 'customer' : 'supplier';

        $daftar = ($semua ? Pembayaran::queryTagihan($jenis) : Pembayaran::belumLunas($jenis))
            ->with($pihak)
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereHas($pihak, fn ($p) => $p->where('nama', 'like', "%{$search}%"))
                ->orWhere("{$jenis}.id", ltrim($search, '#'))))
            ->orderByDesc("tanggal_{$jenis}")->orderByDesc("{$jenis}.id")
            ->paginate(self::PER_PAGE)->withQueryString();

        $sisa = [];
        foreach ([Pembayaran::PENJUALAN, Pembayaran::PEMBELIAN] as $j) {
            $baris = Pembayaran::belumLunas($j)->toBase()->get();
            $sisa[$j] = ['jumlah' => $baris->count(), 'total' => (int) $baris->sum(fn ($b) => $b->t_total - $b->t_dibayar)];
        }

        // Order mitra dari sebelum v1.15 yang memilih transfer: bisa sudah dibayar sekaligus ikut ditagih di teknisi.
        $orderMitraTransfer = KatalogOrder::whereNotNull('user_id')->where('metode_bayar', 'transfer')
            ->where('status', '!=', KatalogOrder::BATAL)->latest('id')->get();

        return view('pembayaran.tagihan', compact('jenis', 'semua', 'search', 'pihak', 'daftar', 'sisa', 'orderMitraTransfer'));
    }

    public function store(Request $request, string $jenis, int $id)
    {
        $subjek = match ($jenis) {
            'penjualan' => Penjualan::findOrFail($id),
            'pembelian' => Pembelian::findOrFail($id),
            'order' => KatalogOrder::findOrFail($id),
        };
        $data = $request->validate([
            'kunci_kirim' => 'required|uuid',
            'jenis' => 'required|in:bayar,pengembalian',
            'metode' => 'required|in:tunai,transfer',
            'kas_rekening_id' => 'required|integer|exists:kas_rekening,id',
            'nominal' => 'required|integer|min:1|max:999999999999',
            'waktu_bayar' => 'required|date|after:2000-01-01|before_or_equal:' . now()->addMinutes(5)->format('Y-m-d H:i:s'),
            'pihak_bank' => 'nullable|string|max:60',
            'pihak_rekening' => ['nullable', 'string', 'max:40', 'regex:/^[0-9*\-\s.]+$/'],
            'pihak_atas_nama' => 'nullable|string|max:100',
            'nomor_referensi' => 'nullable|string|max:64',
            'catatan' => 'nullable|string|max:255',
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ], [
            'kas_rekening_id.required' => 'Pilih kas atau rekening perusahaan.',
            'waktu_bayar.before_or_equal' => 'Waktu bayar tidak boleh di masa depan.',
            'pihak_rekening.regex' => 'Nomor rekening hanya angka, boleh disamarkan dengan *.',
        ]);

        try {
            Pembayaran::catat($subjek, $data, $request->user(), $request->file('bukti'), $request->boolean('pakai_bukti_order'));
        } catch (PembayaranDitolak $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $data['jenis'] === 'bayar' ? 'Pembayaran dicatat.' : 'Pengembalian uang dicatat.');
    }

    public function batal(Request $request, PembayaranTransaksi $pembayaran)
    {
        $alasan = $request->validate(['alasan_batal' => 'required|string|max:255'], ['alasan_batal.required' => 'Isi alasan pembatalan.'])['alasan_batal'];
        try {
            Pembayaran::batalkan($pembayaran, $alasan, $request->user());
        } catch (PembayaranDitolak $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pembayaran dibatalkan. Riwayatnya tetap tersimpan.');
    }

    public function bukti(PembayaranTransaksi $pembayaran)
    {
        abort_unless($pembayaran->bukti && Storage::disk('local')->exists($pembayaran->bukti), 404);

        return Storage::disk('local')->response($pembayaran->bukti);
    }
}
