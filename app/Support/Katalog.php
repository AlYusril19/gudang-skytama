<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\KatalogDiskonMitra;
use App\Models\KatalogOrder;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Logika bersama katalog B2B (v1.9): stok semu, diskon mitra, kode order, notifikasi,
 * dan pencatatan order menjadi penjualan biasa saat admin mengonfirmasi.
 *
 * Stok semu: order berstatus `baru` belum memotong stok gudang, tetapi jumlahnya "ditahan"
 * sehingga stok yang tampil di katalog = stok gudang − jumlah di order baru. Stok gudang tetap
 * acuan: bila admin mengubah stok lewat panel/teknisi, angka di katalog ikut berubah.
 */
class Katalog
{
    public const GUARD = 'katalog';
    public const KERANJANG = 'katalog_keranjang';   // session: [barang_id => jumlah]
    public const AKSES_ORDER = 'katalog_akses';     // session: kode order yang boleh dibuka tamu ini
    public const MAKS_JUMLAH = 9999;

    /** Akun mitra aktif yang sedang login di katalog; akun lain/arsip dikeluarkan. */
    public static function mitra(): ?User
    {
        $guard = Auth::guard(self::GUARD);
        $user = $guard->user();
        if ($user && ($user->role !== 'mitra' || ! HakAksesGudang::akunAktif($user) || ResetPassword::sesiUsang(self::GUARD, ResetPassword::terakhir($user->id)))) {
            $guard->logout();
            return null;
        }

        return $user;
    }

    /** Customer aktif milik akun mitra (customers.mitra_id), bila ada. */
    public static function customerMitra(?User $user): ?Customer
    {
        return $user ? Customer::aktif()->where('mitra_id', $user->id)->orderBy('id')->first() : null;
    }

    public static function setting(string $kunci, $bawaan = null)
    {
        try {
            $nilai = settings($kunci);
        } catch (\Throwable $e) {
            return $bawaan;
        }

        return ($nilai === null || $nilai === '') ? $bawaan : $nilai;
    }

    /**
     * Jumlah yang ditahan order `baru` per barang. Di dalam transaksi checkout, panggil SETELAH
     * baris barang dikunci (lockForUpdate) supaya membaca order yang sudah di-commit transaksi lain.
     *
     * @return array<int,int> barang_id => jumlah
     */
    public static function dipesan(?array $barangIds = null, ?int $kecualiOrderId = null): array
    {
        return DB::table('katalog_order_barang as ob')
            ->join('katalog_order as o', 'o.id', '=', 'ob.order_id')
            ->where('o.status', KatalogOrder::BARU)
            ->whereNotNull('ob.barang_id')
            ->when($barangIds !== null, fn ($q) => $q->whereIn('ob.barang_id', $barangIds))
            ->when($kecualiOrderId, fn ($q) => $q->where('o.id', '!=', $kecualiOrderId))
            ->groupBy('ob.barang_id')
            ->selectRaw('ob.barang_id, SUM(ob.jumlah) as jumlah')
            ->pluck('jumlah', 'barang_id')
            ->map(fn ($j) => (int) $j)
            ->all();
    }

    /** Stok yang bisa dipesan = stok gudang − stok semu (tidak pernah minus). */
    public static function tersedia(Barang $barang, array $dipesan): int
    {
        return max(0, (int) $barang->stok - ($dipesan[$barang->id] ?? 0));
    }

    /** Label stok untuk tamu (tanpa angka). */
    public static function labelStok(int $tersedia, int $stokMinimal): array
    {
        if ($tersedia <= 0) {
            return ['Habis', 'secondary'];
        }
        $batas = $stokMinimal > 0 ? $stokMinimal : 5;

        return $tersedia <= $batas ? ['Stok terbatas', 'warning'] : ['Tersedia', 'success'];
    }

    /** Diskon (%) untuk pembeli: mitra → custom per mitra, bila tidak ada → global; tamu → 0. */
    public static function diskonUntuk(?User $user): float
    {
        if (! $user || $user->role !== 'mitra') {
            return 0.0;
        }
        $khusus = KatalogDiskonMitra::where('user_id', $user->id)->value('diskon_persen');
        $persen = $khusus !== null ? (float) $khusus : (float) self::setting('katalog_diskon_mitra', 0);

        return max(0.0, min(100.0, $persen));
    }

    public static function harga($hargaJual, float $diskon): int
    {
        $harga = (float) $hargaJual;

        return (int) round($diskon > 0 ? $harga * (100 - $diskon) / 100 : $harga);
    }

    /** Kode order acak (sulit ditebak), mis. SKY-261214-7K3Q. */
    public static function buatKode(): string
    {
        do {
            $acak = strtr(Str::upper(Str::random(4)), ['0' => 'X', 'O' => 'Y', '1' => 'Z', 'I' => 'W', 'L' => 'V']); // hindari karakter mirip
            $kode = 'SKY-' . now()->format('ymd') . '-' . $acak;
        } while (KatalogOrder::where('kode', $kode)->exists());

        return $kode;
    }

    /** Nomor HP disamakan (hanya angka, awalan 62 → 0) supaya pelacakan tidak gagal karena format. */
    public static function normalisasiHp(?string $hp): string
    {
        $angka = preg_replace('/\D+/', '', (string) $hp);
        if (str_starts_with($angka, '62')) {
            $angka = '0' . substr($angka, 2);
        }

        return $angka;
    }

    public static function linkWa(?string $nomor, string $pesan): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if ($angka === '') {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }

        return 'https://wa.me/' . $angka . '?text=' . rawurlencode($pesan);
    }

    /** Kirim pesan ke chat Telegram admin katalog (boleh beberapa ID dipisah koma). Gagal kirim tidak menggagalkan order. */
    public static function kabariAdmin(string $pesan): void
    {
        $chatIds = array_filter(array_map('trim', explode(',', (string) self::setting('katalog_chat_id', ''))));
        if (! $chatIds || ! self::setting('token_bot')) {
            return;
        }
        foreach ($chatIds as $chatId) {
            try {
                sendTelegramMessage($pesan, $chatId);
            } catch (\Throwable $e) {
                Log::warning('Telegram katalog gagal: ' . $e->getMessage());
            }
        }
    }

    public static function pesanOrderBaru(KatalogOrder $order): string
    {
        $order->loadMissing('barang');
        $baris = $order->barang->map(fn ($b) => "• {$b->nama_barang} × {$b->jumlah}")->implode("\n");
        $ongkir = $order->ongkir === null ? 'dikonfirmasi admin' : formatRupiah($order->ongkir);
        $pembeli = e($order->nama) . ($order->perusahaan ? ' (' . e($order->perusahaan) . ')' : '');

        return "<b>Order katalog baru</b> {$order->kode}\n"
            . ($order->user_id ? 'Mitra: ' : 'Tamu: ') . $pembeli . "\nHP: " . e($order->hp) . "\n"
            . 'Kirim: ' . $order->labelPengiriman() . ' — ' . e($order->kota ?? '-') . "\n"
            . e($baris) . "\n"
            . 'Subtotal: ' . formatRupiah($order->subtotal) . ($order->pakaiOngkir() ? " | Ongkir: {$ongkir}" : '') . "\n"
            . 'Bayar: ' . (KatalogOrder::METODE_BAYAR[$order->metode_bayar] ?? $order->metode_bayar);
    }

    /**
     * Catat order sebagai penjualan biasa ke customer (alur sama dengan PenjualanController@store:
     * stok normal berkurang, terjual & populer bertambah, harga = harga order setelah diskon).
     * Harus dipanggil di dalam transaksi. Melempar RuntimeException bila stok gudang tidak cukup.
     *
     * @param array<int,int> $jumlah order_barang_id => jumlah final (0 = dihapus dari order)
     */
    public static function catatPenjualan(KatalogOrder $order, Customer $customer, array $jumlah, User $admin): Penjualan
    {
        $order->load('barang');
        $baris = $order->barang->filter(fn ($b) => ($jumlah[$b->id] ?? $b->jumlah) > 0);
        if ($baris->isEmpty()) {
            throw new RuntimeException('Order tidak punya barang (semua jumlah 0).');
        }
        if ($baris->contains(fn ($b) => $b->barang_id === null)) {
            throw new RuntimeException('Ada barang di order yang sudah dihapus dari gudang. Ubah jumlahnya menjadi 0.');
        }

        // Kunci barang urut id (hindari deadlock dengan penjualan/teknisi yang berjalan bersamaan).
        $barangs = Barang::whereIn('id', $baris->pluck('barang_id')->unique()->sort()->values())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $perBarang = [];
        foreach ($baris as $b) {
            $perBarang[$b->barang_id] = ($perBarang[$b->barang_id] ?? 0) + (int) ($jumlah[$b->id] ?? $b->jumlah);
        }
        foreach ($perBarang as $barangId => $total) {
            $barang = $barangs[$barangId];
            if ($barang->stok < $total) {
                throw new RuntimeException("Stok barang {$barang->nama_barang} tidak mencukupi. Stok gudang: {$barang->stok}, diminta: {$total}.");
            }
        }

        $penjualan = Penjualan::create([
            'user_id' => $admin->id,
            'customer_id' => $customer->id,
            'tanggal_penjualan' => now()->toDateString(),
        ]);

        $subtotal = 0;
        $totalDiskon = 0;
        foreach ($order->barang as $b) {
            $jml = (int) ($jumlah[$b->id] ?? $b->jumlah);
            if ($jml <= 0) {
                $b->delete();
                continue;
            }
            $penjualan->penjualanBarang()->create([
                'barang_id' => $b->barang_id,
                'jumlah' => $jml,
                'kondisi' => KondisiStok::NORMAL,
                'harga_jual' => $b->harga_satuan,
            ]);
            $barang = $barangs[$b->barang_id];
            $barang->stok -= $jml;
            $barang->terjual += $jml;
            $barang->populer += 1;
            $barang->save();

            $b->update(['jumlah' => $jml, 'subtotal' => $b->harga_satuan * $jml]);
            $subtotal += $b->harga_satuan * $jml;
            $totalDiskon += ($b->harga_normal - $b->harga_satuan) * $jml;
        }

        $penjualan->total_harga = $subtotal;
        $penjualan->save();

        $order->subtotal = $subtotal;
        $order->total_diskon = $totalDiskon;
        $order->total = $subtotal + (int) $order->ongkir;

        return $penjualan;
    }
}
