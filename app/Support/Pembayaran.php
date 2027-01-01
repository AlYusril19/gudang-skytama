<?php

namespace App\Support;

use App\Exceptions\PembayaranDitolak;
use App\Models\KasRekening;
use App\Models\KatalogOrder;
use App\Models\Pembelian;
use App\Models\PembayaranTransaksi;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Tagihan & pembayaran milik gudang (v1.15). Keputusan owner 2026-12-23: semua yang terkait teknisi
 * (barang laporan dan seluruh penjualan ke mitra) ditagih & dibayar di web teknisi; gudang hanya mengolah
 * miliknya sendiri. queryTagihan() adalah satu-satunya tempat aturan "milik gudang" dan angka dibayar,
 * dipakai panel dan API finance.
 */
class Pembayaran
{
    public const PENJUALAN = 'penjualan';
    public const PEMBELIAN = 'pembelian';
    public const FOLDER_BUKTI = 'pembayaran_bukti';

    public const STATUS = [
        'belum' => ['Belum dibayar', 'warning'],
        'sebagian' => ['Dibayar sebagian', 'info'],
        'lunas' => ['Lunas', 'success'],
        'lebih_bayar' => ['Lebih bayar', 'danger'],
        'tidak_dicatat' => ['Tidak dicatat', 'secondary'],
    ];

    private const NILAI = "CASE WHEN jenis = 'bayar' THEN nominal ELSE -nominal END";

    /** Waktu fitur dipasang; transaksi sebelumnya tanpa pembayaran = "tidak dicatat". */
    public static function mulai(): string
    {
        return (string) (Katalog::setting('pembayaran_mulai') ?: '2026-12-23 00:00:00');
    }

    /**
     * Transaksi milik gudang + kolom hitungan: t_total, t_ongkir, t_dibayar, t_lama.
     * Penjualan ditagih teknisi bila berasal dari laporan/kegiatan, customernya terhubung ke akun mitra, atau
     * berasal dari order mitra — kecuali uangnya sudah diterima gudang (mis. customer baru jadi mitra belakangan).
     */
    public static function queryTagihan(string $jenis): Builder
    {
        $bayar = DB::table('pembayaran_transaksi')
            ->where('jenis_transaksi', $jenis)->where('status', PembayaranTransaksi::SAH)->whereNotNull('transaksi_id')
            ->groupBy('transaksi_id')
            ->selectRaw('transaksi_id, SUM(' . self::NILAI . ') as dibayar');
        $mulai = self::mulai();

        if ($jenis === self::PEMBELIAN) {
            return Pembelian::query()
                ->leftJoinSub($bayar, 'pb', 'pb.transaksi_id', '=', 'pembelian.id')
                ->whereNotNull('pembelian.supplier_id')->whereNull('pembelian.kegiatan')->whereNull('pembelian.laporan_id')
                ->select('pembelian.*')
                ->selectRaw('COALESCE(pembelian.total_harga, 0) as t_total, 0 as t_ongkir, COALESCE(pb.dibayar, 0) as t_dibayar')
                ->selectRaw("(pb.transaksi_id IS NULL AND COALESCE(pembelian.created_at, '2000-01-01') < ?) as t_lama", [$mulai]);
        }

        return Penjualan::query()
            ->leftJoinSub($bayar, 'pb', 'pb.transaksi_id', '=', 'penjualan.id')
            ->leftJoin('katalog_order as ko', 'ko.penjualan_id', '=', 'penjualan.id')
            ->leftJoin('customers as cu', 'cu.id', '=', 'penjualan.customer_id')
            ->whereNotNull('penjualan.customer_id')->whereNull('penjualan.kegiatan')->whereNull('penjualan.laporan_id')
            ->where(fn ($q) => $q->whereRaw('COALESCE(pb.dibayar, 0) <> 0')
                ->orWhere(fn ($q2) => $q2->whereNull('cu.mitra_id')->whereNull('ko.user_id')
                    ->where(fn ($q3) => $q3->whereNull('ko.id')->orWhere('ko.metode_bayar', '!=', 'tempo'))))
            ->select('penjualan.*')
            ->selectRaw('COALESCE(penjualan.total_harga, 0) + COALESCE(ko.ongkir, 0) as t_total, COALESCE(ko.ongkir, 0) as t_ongkir, COALESCE(pb.dibayar, 0) as t_dibayar')
            ->selectRaw('(ko.id IS NOT NULL AND ko.ongkir IS NULL) as t_ongkir_kosong')
            // Order lama yang sudah ditandai lunas sebelum fitur ini juga tidak boleh berubah jadi "belum dibayar".
            ->selectRaw("(pb.transaksi_id IS NULL AND (COALESCE(penjualan.created_at, '2000-01-01') < ? OR (ko.status_bayar = 'lunas' AND ko.created_at < ?))) as t_lama", [$mulai, $mulai]);
    }

    /** Hanya yang belum lunas (tanpa data lama yang tidak dicatat). */
    public static function belumLunas(string $jenis): Builder
    {
        return self::queryTagihan($jenis)->havingRaw('t_lama = 0 AND t_dibayar < t_total');
    }

    /** @return array{total:int, ongkir:int, dibayar:int, sisa:int, status:string, ongkir_kosong:bool} dari baris queryTagihan() */
    public static function ringkas(Model $baris): array
    {
        return self::hitung((int) $baris->t_total, (int) $baris->t_dibayar, (bool) $baris->t_lama) + ['ongkir' => (int) $baris->t_ongkir, 'ongkir_kosong' => (bool) $baris->t_ongkir_kosong];
    }

    /**
     * Alasan struk belum boleh dicetak; null = boleh (v1.16.4). Dipakai tombol dan server.
     *
     * @param  array|null  $r  hasil untuk() / untukBanyak()
     */
    public static function alasanTanpaStruk(?array $r): ?string
    {
        return match (true) {
            $r === null => 'Transaksi ini ditagih dan dibayar lewat web teknisi, jadi struknya tidak bisa dicetak di gudang.',
            $r['status'] === 'tidak_dicatat' => 'Pembayaran transaksi ini tidak dicatat, jadi struknya belum bisa dicetak. Catat dulu pembayarannya.',
            $r['status'] === 'lebih_bayar' => 'Uang yang diterima melebihi tagihan. Catat dulu pengembaliannya, lalu cetak struk.',
            $r['status'] !== 'lunas' => 'Struk hanya bisa dicetak bila penjualan sudah lunas. Sisa tagihan ' . formatRupiah($r['sisa']) . '.',
            // Sama dengan sinkron(): ongkir yang belum diisi berarti tagihannya belum final.
            $r['ongkir_kosong'] => 'Ongkir order katalognya belum diisi, jadi tagihannya belum final. Isi ongkirnya dulu, lalu cetak struk.',
            default => null,
        };
    }

    private static function hitung(int $total, int $dibayar, bool $lama): array
    {
        $status = match (true) {
            $lama => 'tidak_dicatat',
            $dibayar > $total => 'lebih_bayar',
            $dibayar >= $total => 'lunas',
            $dibayar > 0 => 'sebagian',
            default => 'belum',
        };

        return ['total' => $total, 'dibayar' => $dibayar, 'sisa' => max(0, $total - $dibayar), 'status' => $status];
    }

    /** Ringkasan satu transaksi/order; null = bukan tagihan gudang (ditagih lewat web teknisi). */
    public static function untuk(Model $subjek): ?array
    {
        if ($subjek instanceof KatalogOrder) {
            if ($subjek->penjualan_id && ($p = Penjualan::find($subjek->penjualan_id))) {
                return self::untuk($p);
            }
            if ($subjek->ditagihTeknisi()) {
                return null;
            }
            $punya = self::riwayat($subjek)->where('status', PembayaranTransaksi::SAH);
            $lama = $punya->isEmpty() && (string) $subjek->created_at < self::mulai();

            return self::hitung((int) $subjek->total, $punya->sum(fn ($b) => $b->nilai()), $lama) + ['ongkir' => (int) $subjek->ongkir, 'ongkir_kosong' => $subjek->ongkir === null];
        }
        $baris = self::queryTagihan(self::jenis($subjek))->whereKey($subjek->getKey())->first();

        return $baris ? self::ringkas($baris) : null;
    }

    /** Ringkasan untuk daftar (satu query): id => ringkasan; id yang tidak ada = ditagih teknisi. */
    public static function untukBanyak(string $jenis, $ids): array
    {
        return self::queryTagihan($jenis)->whereIn("{$jenis}.id", $ids)->get()
            ->mapWithKeys(fn ($b) => [$b->id => self::ringkas($b)])->all();
    }

    public static function riwayat(Model $subjek)
    {
        return self::queryRiwayat($subjek)->with('rekening', 'pencatat:id,name', 'pembatal:id,name')->orderBy('waktu_bayar')->orderBy('id')->get();
    }

    private static function queryRiwayat(Model $subjek): Builder
    {
        return $subjek instanceof KatalogOrder
            ? PembayaranTransaksi::where('katalog_order_id', $subjek->id)
            : PembayaranTransaksi::where('jenis_transaksi', self::jenis($subjek))->where('transaksi_id', $subjek->getKey());
    }

    private static function jenis(Model $subjek): string
    {
        return $subjek instanceof Pembelian ? self::PEMBELIAN : self::PENJUALAN;
    }

    /** Uang bersih yang sudah diterima/dibayar. Baris dikunci: panggil di dalam transaksi setelah subjeknya dikunci. */
    public static function dibayarTerkunci(Model $subjek): int
    {
        return (int) self::queryRiwayat($subjek)->where('status', PembayaranTransaksi::SAH)->lockForUpdate()->get()->sum(fn ($b) => $b->nilai());
    }

    /**
     * Catat pembayaran atau pengembalian.
     *
     * @param  array  $data  hasil validasi PembayaranController@store
     * @param  bool  $pakaiBuktiOrder  salin bukti yang diunggah tamu di order katalog
     *
     * @throws PembayaranDitolak
     */
    public static function catat(Model $subjek, array $data, User $user, ?UploadedFile $bukti = null, bool $pakaiBuktiOrder = false): PembayaranTransaksi
    {
        if ($ada = PembayaranTransaksi::where('kunci_kirim', $data['kunci_kirim'])->first()) {
            return $ada; // tombol tertekan dua kali / halaman dikirim ulang
        }
        $path = $bukti?->store(self::FOLDER_BUKTI, 'local') ?: null;

        try {
            return DB::transaction(function () use ($subjek, $data, $user, &$path, $pakaiBuktiOrder) {
                if ($subjek instanceof KatalogOrder && $subjek->penjualan_id) {
                    $subjek = Penjualan::findOrFail($subjek->penjualan_id);
                }
                // Urutan kunci: transaksi dulu, baru order (dua admin mencatat bersamaan diproses bergantian).
                $subjek = $subjek::query()->lockForUpdate()->findOrFail($subjek->getKey());
                $order = match (true) {
                    $subjek instanceof KatalogOrder => $subjek,
                    $subjek instanceof Penjualan => KatalogOrder::where('penjualan_id', $subjek->id)->lockForUpdate()->first(),
                    default => null,
                };
                if ($subjek instanceof KatalogOrder && $subjek->status !== KatalogOrder::BARU) {
                    throw new PembayaranDitolak('Order ini baru saja diproses atau sudah dibatalkan. Muat ulang halaman.');
                }

                $dibayar = self::dibayarTerkunci($subjek);
                $r = self::untuk($subjek);
                if (! $r) {
                    throw new PembayaranDitolak('Transaksi ini ditagih dan dibayar lewat web teknisi, jadi pembayarannya tidak dicatat di gudang.');
                }
                $nominal = (int) $data['nominal'];
                $bayar = $data['jenis'] === PembayaranTransaksi::BAYAR;
                if ($bayar && $nominal > $r['total'] - $dibayar) {
                    throw new PembayaranDitolak('Nominal melebihi sisa tagihan (' . formatRupiah(max(0, $r['total'] - $dibayar)) . ').');
                }
                if (! $bayar && $nominal > $dibayar) {
                    throw new PembayaranDitolak('Pengembalian melebihi uang yang sudah dibayar (' . formatRupiah($dibayar) . ').');
                }

                $kas = KasRekening::where('aktif', true)->find($data['kas_rekening_id']);
                if (! $kas || $kas->jenis !== ($data['metode'] === 'tunai' ? KasRekening::TUNAI : KasRekening::BANK)) {
                    throw new PembayaranDitolak('Pilih kas tunai untuk pembayaran tunai, atau rekening bank untuk transfer.');
                }
                if (! $path && $pakaiBuktiOrder && $order?->bukti_bayar && Storage::disk('local')->exists($order->bukti_bayar)) {
                    // Disalin, karena berkas aslinya terhapus bila tamu mengunggah ulang.
                    $path = self::FOLDER_BUKTI . '/' . uniqid('order', true) . '.' . pathinfo($order->bukti_bayar, PATHINFO_EXTENSION);
                    Storage::disk('local')->copy($order->bukti_bayar, $path);
                }
                if ($data['metode'] === 'transfer' && ! $path && blank($data['nomor_referensi'] ?? null)) {
                    throw new PembayaranDitolak('Transfer wajib punya bukti atau nomor referensi.');
                }

                $jenis = self::jenis($subjek);
                $p = PembayaranTransaksi::create([
                    'kunci_kirim' => $data['kunci_kirim'],
                    'jenis_transaksi' => $jenis,
                    'transaksi_id' => $subjek instanceof KatalogOrder ? null : $subjek->id,
                    'katalog_order_id' => $order?->id,
                    'arah' => ($jenis === self::PENJUALAN) === $bayar ? 'masuk' : 'keluar',
                    'jenis' => $data['jenis'],
                    'metode' => $data['metode'],
                    'kas_rekening_id' => $kas->id,
                    'nominal' => $nominal,
                    'waktu_bayar' => $data['waktu_bayar'],
                    'pihak_nama' => self::namaPihak($subjek),
                    'pihak_bank' => $data['pihak_bank'] ?? null,
                    'pihak_rekening' => $data['pihak_rekening'] ?? null,
                    'pihak_atas_nama' => $data['pihak_atas_nama'] ?? null,
                    'nomor_referensi' => $data['nomor_referensi'] ?? null,
                    'bukti' => $path,
                    'catatan' => $data['catatan'] ?? null,
                    'label_transaksi' => mb_substr(self::label($subjek), 0, 191),
                    'total_transaksi' => $r['total'],
                    'dicatat_oleh' => $user->id,
                    'status' => PembayaranTransaksi::SAH,
                ]);
                self::sinkron($subjek, $order);

                return $p;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            // Dua kiriman identik benar-benar bersamaan: yang kedua ditolak index unik, hasilnya sama.
            if ($e instanceof \Illuminate\Database\QueryException && ($ada = PembayaranTransaksi::where('kunci_kirim', $data['kunci_kirim'])->first())) {
                return $ada;
            }
            throw $e;
        }
    }

    /** Batalkan karena salah catat. Uang yang benar-benar dikembalikan dicatat sebagai pengembalian, bukan ini. */
    public static function batalkan(PembayaranTransaksi $pembayaran, string $alasan, User $user): void
    {
        DB::transaction(function () use ($pembayaran, $alasan, $user) {
            $order = null;
            $subjek = $pembayaran->transaksi_id
                ? ($pembayaran->jenis_transaksi === self::PEMBELIAN ? Pembelian::class : Penjualan::class)::lockForUpdate()->find($pembayaran->transaksi_id)
                : null;
            if ($pembayaran->katalog_order_id) {
                $order = KatalogOrder::lockForUpdate()->find($pembayaran->katalog_order_id);
            }
            $p = PembayaranTransaksi::lockForUpdate()->findOrFail($pembayaran->id);
            if (! $p->sah()) {
                throw new PembayaranDitolak('Pembayaran ini sudah dibatalkan.');
            }
            if ((int) $p->transaksi_id !== (int) $pembayaran->transaksi_id) {
                throw new PembayaranDitolak('Order ini baru saja dikonfirmasi. Muat ulang halaman, lalu coba lagi.');
            }
            $grup = PembayaranTransaksi::where('status', PembayaranTransaksi::SAH)
                ->when($p->transaksi_id, fn ($q) => $q->where('jenis_transaksi', $p->jenis_transaksi)->where('transaksi_id', $p->transaksi_id),
                    fn ($q) => $q->where('katalog_order_id', $p->katalog_order_id))
                ->lockForUpdate()->get();
            $sesudah = $grup->sum(fn ($b) => $b->nilai()) - $p->nilai();
            if ($sesudah < 0) {
                throw new PembayaranDitolak('Sebagian uang ini sudah dicatat dikembalikan. Batalkan dulu pengembaliannya.');
            }
            $berakhir = $p->transaksi_id ? ! $subjek : (! $order || $order->status === KatalogOrder::BATAL);
            if ($berakhir && $sesudah !== 0) {
                throw new PembayaranDitolak('Transaksinya sudah dihapus atau dibatalkan, jadi pengembalian ini tidak bisa dibatalkan.');
            }
            $p->update([
                'status' => PembayaranTransaksi::DIBATALKAN,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_pada' => now(),
                'alasan_batal' => $alasan,
            ]);
            self::sinkron($subjek ?? $order, $order);
        });
    }

    /** Order dikonfirmasi: pembayaran yang sama dihubungkan ke penjualannya (bukan dicatat ulang). Di dalam transaksi. */
    public static function hubungkanOrder(KatalogOrder $order, Penjualan $penjualan): void
    {
        PembayaranTransaksi::where('katalog_order_id', $order->id)->whereNull('transaksi_id')
            ->update(['transaksi_id' => $penjualan->id, 'updated_at' => now()]);
        self::sinkron($penjualan, $order);
    }

    /**
     * Tolak penghapusan selama masih ada uang. Di dalam transaksi, setelah transaksinya dikunci.
     *
     * @throws PembayaranDitolak
     */
    public static function pastikanTanpaUang(Model $subjek, string $aksi = 'dihapus'): void
    {
        $dibayar = self::dibayarTerkunci($subjek);
        if ($dibayar !== 0) {
            throw new PembayaranDitolak('Belum bisa ' . $aksi . ': masih ada pembayaran ' . formatRupiah($dibayar)
                . '. Catat pengembalian uangnya, atau batalkan pembayarannya bila salah catat.');
        }
    }

    /** Samakan status bayar order (dibaca halaman pembeli) dan tandai transaksi berubah untuk API finance. */
    public static function sinkron(?Model $subjek, ?KatalogOrder $order = null): void
    {
        if ($order && ! $order->ditagihTeknisi() && PembayaranTransaksi::where('katalog_order_id', $order->id)->exists()) {
            $dibayar = self::dibayarTerkunci($order);
            // Ongkir yang belum diisi berarti tagihannya belum final.
            $lunas = $dibayar > 0 && $order->ongkir !== null && $dibayar >= (int) $order->total;
            $order->update(['status_bayar' => $lunas ? 'lunas' : 'belum']);
        }
        if ($subjek && ! $subjek instanceof KatalogOrder) {
            $subjek->touch();
        }
    }

    public static function namaPihak(Model $subjek): ?string
    {
        return match (true) {
            $subjek instanceof KatalogOrder => $subjek->nama,
            $subjek instanceof Pembelian => $subjek->supplier?->nama,
            default => $subjek->customer?->nama,
        };
    }

    public static function label(Model $subjek): string
    {
        return $subjek instanceof KatalogOrder ? "Order {$subjek->kode} · {$subjek->nama}" : $subjek->labelDiskusi();
    }
}
