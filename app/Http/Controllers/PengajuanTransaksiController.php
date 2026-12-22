<?php

namespace App\Http\Controllers;

use App\Exceptions\StokTidakCukup;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\PengajuanTransaksi;
use App\Models\Supplier;
use App\Support\HakAksesGudang;
use App\Support\KondisiStok;
use App\Support\Pengajuan;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Pengajuan penjualan/pembelian (v1.13). Operator (izin *.ajukan) mengajukan memakai form yang sama
 * dengan admin; penyetuju (izin transaksi.setujui) menyetujui/menolak. Logika di Support/Pengajuan.
 */
class PengajuanTransaksiController extends Controller
{
    private const PER_PAGE = 100;

    public function index(Request $request)
    {
        $user = $request->user();
        $semua = Pengajuan::bolehSetujui($user);
        $status = in_array($request->query('status'), PengajuanTransaksi::STATUS, true) ? $request->query('status') : PengajuanTransaksi::MENUNGGU;

        $dasar = PengajuanTransaksi::query()->when(! $semua, fn ($q) => $q->where('user_id', $user->id));
        $jumlahPerStatus = (clone $dasar)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        $pengajuan = (clone $dasar)->with(['user', 'pemroses', 'komentar' => fn ($k) => $k->latest()->latest('id')->with('user:id,name,photo')])
            ->where('status', $status)
            ->orderBy($status === PengajuanTransaksi::MENUNGGU ? 'id' : 'updated_at', $status === PengajuanTransaksi::MENUNGGU ? 'asc' : 'desc')
            ->paginate(self::PER_PAGE)->withQueryString();

        // Nama customer/supplier dari kolom data (JSON), satu query per jenis.
        $koleksi = collect($pengajuan->items());
        $namaCustomer = Customer::whereIn('id', $koleksi->pluck('data.customer_id')->filter()->unique())->pluck('nama', 'id');
        $namaSupplier = Supplier::whereIn('id', $koleksi->pluck('data.supplier_id')->filter()->unique())->pluck('nama', 'id');

        return view('pengajuan.index', compact('pengajuan', 'status', 'jumlahPerStatus', 'semua', 'namaCustomer', 'namaSupplier'));
    }

    public function create(Request $request, string $jenis)
    {
        $this->bolehAjukan($request, $jenis);

        return $this->form($jenis);
    }

    public function store(Request $request, string $jenis)
    {
        $this->bolehAjukan($request, $jenis);
        $request->validate(Pengajuan::aturan($jenis));

        $data = Pengajuan::dataDariRequest($jenis, $request);
        if ($jenis === PengajuanTransaksi::PENJUALAN && ($pesan = Pengajuan::cekStok($data))) {
            return back()->withInput()->with('error', $pesan);
        }

        $p = Pengajuan::ajukan($jenis, $request->user(), $data, $request->catatan);

        return redirect()->route('pengajuan.show', $p->id)
            ->with('success', "Pengajuan {$p->labelJenis()} terkirim. Stok berubah setelah disetujui admin.");
    }

    public function show(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehLihat($request, $pengajuan);
        $pengajuan->load(['user', 'pemroses']);
        $d = $pengajuan->data;
        $barang = Barang::whereIn('id', array_column($d['barang'], 'barang_id'))->get()->keyBy('id');
        $pihak = $pengajuan->jenis === PengajuanTransaksi::PENJUALAN
            ? Customer::find($d['customer_id'] ?? null)?->nama
            : Supplier::find($d['supplier_id'] ?? null)?->nama;
        // Peringatan stok untuk penyetuju; dicek ulang saat Setujui.
        $peringatanStok = $pengajuan->menunggu() && $pengajuan->jenis === PengajuanTransaksi::PENJUALAN ? Pengajuan::cekStok($d) : null;
        $bolehProses = $pengajuan->menunggu() && Pengajuan::bolehSetujui($request->user())
            && ($pengajuan->user_id !== $request->user()->id || $request->user()->role === HakAksesGudang::SUPERADMIN);
        $milikSendiri = $pengajuan->menunggu() && $pengajuan->user_id === $request->user()->id;

        return view('pengajuan.show', compact('pengajuan', 'd', 'barang', 'pihak', 'peringatanStok', 'bolehProses', 'milikSendiri'));
    }

    public function edit(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehUbah($request, $pengajuan);

        return $this->form($pengajuan->jenis, $pengajuan);
    }

    public function update(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehUbah($request, $pengajuan);
        $request->validate(Pengajuan::aturan($pengajuan->jenis));

        $data = Pengajuan::dataDariRequest($pengajuan->jenis, $request);
        if ($pengajuan->jenis === PengajuanTransaksi::PENJUALAN && ($pesan = Pengajuan::cekStok($data))) {
            return back()->withInput()->with('error', $pesan);
        }
        Pengajuan::perbarui($pengajuan, $data, $request->catatan);

        return redirect()->route('pengajuan.show', $pengajuan->id)->with('success', 'Pengajuan diperbarui.');
    }

    public function batal(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehUbah($request, $pengajuan);

        return $this->jalankan(fn () => Pengajuan::batal($pengajuan), $pengajuan, 'Pengajuan dibatalkan.');
    }

    public function setujui(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehProses($request, $pengajuan);

        return $this->jalankan(fn () => Pengajuan::setujui($pengajuan, $request->user()), $pengajuan,
            "Pengajuan {$pengajuan->labelJenis()} disetujui, stok sudah diperbarui.");
    }

    public function tolak(Request $request, PengajuanTransaksi $pengajuan)
    {
        $this->bolehProses($request, $pengajuan);
        $request->validate(['alasan_tolak' => 'required|string|max:1000'], [], ['alasan_tolak' => 'alasan penolakan']);

        return $this->jalankan(fn () => Pengajuan::tolak($pengajuan, $request->user(), $request->alasan_tolak), $pengajuan, 'Pengajuan ditolak.');
    }

    /** Form penjualan/pembelian milik admin, diarahkan ke rute pengajuan. */
    private function form(string $jenis, ?PengajuanTransaksi $pengajuan = null)
    {
        $barang = Barang::where('status', 'aktif')->orderBy('nama_barang', 'asc')->get();
        $isian = [
            'formAksi' => $pengajuan ? route('pengajuan.update', $pengajuan->id) : route('pengajuan.store', $jenis),
            'formMetode' => $pengajuan ? 'PUT' : null,
            'tombolSimpan' => $pengajuan ? 'Simpan Perubahan Pengajuan' : 'Ajukan ' . ucfirst($jenis),
            'pengajuan' => $pengajuan,
        ];

        if ($jenis === PengajuanTransaksi::PENJUALAN) {
            $customers = Customer::aktif()->orderBy('nama')->get();
            $isian['barisAwal'] = $this->barisPenjualan($pengajuan, $barang);

            return view('penjualan.create_penjualan', compact('barang', 'customers') + $isian);
        }

        $suppliers = Supplier::all();
        $isian['barisAwal'] = $pengajuan ? collect($pengajuan->data['barang'])->map(fn ($b) => $b + [
            'nama' => optional(Barang::find($b['barang_id']))->nama_barang ?? 'Barang #' . $b['barang_id'],
        ])->all() : [];

        return view('pembelian.create_pembelian', compact('barang', 'suppliers') + $isian);
    }

    /** Baris tabel awal saat mengubah pengajuan penjualan (stok & harga terkini). */
    private function barisPenjualan(?PengajuanTransaksi $pengajuan, $barangAktif): array
    {
        if (! $pengajuan) {
            return [];
        }
        $barangs = Barang::whereIn('id', array_column($pengajuan->data['barang'], 'barang_id'))->get()->keyBy('id');

        return collect($pengajuan->data['barang'])->filter(fn ($b) => isset($barangs[$b['barang_id']]))->map(function ($b) use ($barangs) {
            $barang = $barangs[$b['barang_id']];

            return $b + [
                'nama' => $barang->nama_barang . ($b['kondisi'] === KondisiStok::SECOND ? ' [SECOND]' : ''),
                'harga' => KondisiStok::hargaJual($barang, $b['kondisi']),
                'stok' => max((int) $barang->{KondisiStok::kolom($b['kondisi'])}, (int) $b['jumlah']),
            ];
        })->values()->all();
    }

    private function jalankan(callable $aksi, PengajuanTransaksi $pengajuan, string $sukses)
    {
        try {
            $aksi();
        } catch (StokTidakCukup|RuntimeException $e) {
            return redirect()->route('pengajuan.show', $pengajuan->id)->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('pengajuan.show', $pengajuan->id)->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }

        return redirect()->route('pengajuan.show', $pengajuan->id)->with('success', $sukses);
    }

    private function bolehAjukan(Request $request, string $jenis): void
    {
        abort_unless(HakAksesGudang::boleh($request->user(), "{$jenis}.ajukan"), 403);
    }

    private function bolehLihat(Request $request, PengajuanTransaksi $p): void
    {
        abort_unless(Pengajuan::bolehLihat($request->user(), $p), 403);
    }

    private function bolehUbah(Request $request, PengajuanTransaksi $p): void
    {
        abort_unless($p->user_id === $request->user()->id && HakAksesGudang::boleh($request->user(), "{$p->jenis}.ajukan"), 403);
        if (! $p->menunggu()) {
            abort(redirect()->route('pengajuan.show', $p->id)->with('error', 'Pengajuan yang sudah diproses tidak bisa diubah.'));
        }
    }

    private function bolehProses(Request $request, PengajuanTransaksi $p): void
    {
        abort_unless(Pengajuan::bolehSetujui($request->user()), 403);
        // Pemisahan tugas: tidak menyetujui pengajuan sendiri, kecuali superadmin.
        abort_if($p->user_id === $request->user()->id && $request->user()->role !== HakAksesGudang::SUPERADMIN, 403,
            'Pengajuan sendiri harus disetujui orang lain.');
    }
}
