<?php

namespace App\Support;

use App\Models\KasRekening;
use App\Models\PembayaranTransaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Bentuk data API finance v1 (v1.15, hanya baca). Pola sama dengan API finance web teknisi: rupiah bulat, waktu
 * ISO-8601, urut updated_at + id dengan kursor. Hanya transaksi milik gudang (Pembayaran::queryTagihan).
 */
class ApiFinance
{
    public const PER_HALAMAN_MAKS = 500;

    /** @return array{data: array, kursor_berikut: ?string} */
    public static function halaman(Builder $query, Request $request, string $kolomTanggal, callable $bentuk): array
    {
        $p = self::parameter($request);
        $tabel = $query->getModel()->getTable();
        self::rentang($query, "$tabel.$kolomTanggal", $p)
            ->when($p['diubah_sejak'], fn ($q, $v) => $q->where("$tabel.updated_at", '>=', $v))
            ->when($p['kursor'], fn ($q, $k) => $q->where(fn ($w) => $w->where("$tabel.updated_at", '>', $k[0])
                ->orWhere(fn ($w2) => $w2->where("$tabel.updated_at", $k[0])->where("$tabel.id", '>', $k[1]))));

        $baris = $query->orderBy("$tabel.updated_at")->orderBy("$tabel.id")->limit($p['per_halaman'] + 1)->get();
        $lebih = $baris->count() > $p['per_halaman'];
        $baris = $baris->take($p['per_halaman']);
        $akhir = $baris->last();

        return [
            'data' => $baris->map($bentuk)->values()->all(),
            'kursor_berikut' => $lebih ? rtrim(strtr(base64_encode(json_encode(['u' => $akhir->updated_at->format('Y-m-d H:i:s'), 'i' => $akhir->id])), '+/', '-_'), '=') : null,
        ];
    }

    /** Daftar /uang-masuk dan /uang-keluar. */
    public static function halamanUang(string $arah, Request $request): array
    {
        return self::halaman(self::queryUang($arah), $request, 'waktu_bayar', fn ($b) => self::uang($b));
    }

    /**
     * Total uang per periode (waktu_bayar). `jumlah` = banyak baris, `total` = rupiah, seperti di teknisi.
     * Yang dibatalkan dipisah karena uangnya tidak pernah berpindah.
     */
    public static function ringkasan(Request $request): array
    {
        $p = self::parameter($request);
        $rekening = KasRekening::all()->keyBy('id');
        $hasil = ['dari' => $p['dari'], 'sampai' => $p['sampai']];
        foreach (['masuk', 'keluar'] as $arah) {
            $kelompok = self::rentang(self::queryUang($arah), 'waktu_bayar', $p)
                ->selectRaw('kas_rekening_id, status, COUNT(*) as jumlah, SUM(nominal) as total')
                ->groupBy('kas_rekening_id', 'status')->orderBy('kas_rekening_id')->toBase()->get();
            $jumlahkan = fn ($g) => ['jumlah' => (int) $g->sum('jumlah'), 'total' => (int) $g->sum('total')];
            $sah = $kelompok->where('status', PembayaranTransaksi::SAH);
            $hasil["uang_{$arah}"] = $jumlahkan($sah) + [
                'per_rekening' => $sah->map(fn ($g) => ['rekening_id' => (int) $g->kas_rekening_id,
                    'nama' => $rekening[$g->kas_rekening_id]?->nama, 'jenis' => $rekening[$g->kas_rekening_id]?->jenis,
                    'jumlah' => (int) $g->jumlah, 'total' => (int) $g->total])->values()->all(),
                'dibatalkan' => $jumlahkan($kelompok->where('status', PembayaranTransaksi::DIBATALKAN)),
            ];
        }

        return $hasil;
    }

    private static function rentang(Builder $query, string $kolom, array $p): Builder
    {
        return $query->when($p['dari'], fn ($q, $v) => $q->whereDate($kolom, '>=', $v))
            ->when($p['sampai'], fn ($q, $v) => $q->whereDate($kolom, '<=', $v));
    }

    private static function parameter(Request $request): array
    {
        $data = validator($request->query(), [
            'dari' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d|after_or_equal:dari',
            'diubah_sejak' => 'nullable|date',
            'per_halaman' => 'nullable|integer|min:1|max:' . self::PER_HALAMAN_MAKS,
            'kursor' => 'nullable|string|max:200',
        ])->validate();
        $kursor = null;
        if (! empty($data['kursor'])) {
            $isi = json_decode((string) base64_decode(strtr($data['kursor'], '-_', '+/'), true), true);
            if (! is_array($isi) || ! is_string($isi['u'] ?? null) || ! strtotime($isi['u']) || ! is_int($isi['i'] ?? null)) {
                throw ValidationException::withMessages(['kursor' => 'Kursor tidak valid.']);
            }
            $kursor = [$isi['u'], $isi['i']];
        }

        return [
            'dari' => $data['dari'] ?? null,
            'sampai' => $data['sampai'] ?? null,
            'diubah_sejak' => empty($data['diubah_sejak']) ? null : Carbon::parse($data['diubah_sejak'])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'),
            'per_halaman' => (int) ($data['per_halaman'] ?? 100),
            'kursor' => $kursor,
        ];
    }

    private static function waktu($nilai): ?string
    {
        return $nilai ? Carbon::parse($nilai)->setTimezone('Asia/Jakarta')->toIso8601String() : null;
    }

    public static function rekening(KasRekening $k, bool $lengkap = false): array
    {
        return ['id' => $k->id, 'nama' => $k->nama, 'jenis' => $k->jenis, 'bank' => $k->nama_bank, 'kode_bank' => $k->kode_bank,
            'nomor' => $k->nomor_rekening, 'atas_nama' => $k->atas_nama]
            + ($lengkap ? ['aktif' => $k->aktif, 'diubah_at' => self::waktu($k->updated_at)] : []);
    }

    /** Satu baris Pembayaran::queryTagihan(). */
    public static function tagihan(string $jenis, Model $t): array
    {
        $r = Pembayaran::ringkas($t);
        $pihak = $jenis === Pembayaran::PENJUALAN ? $t->customer : $t->supplier;
        $lama = $r['status'] === 'tidak_dicatat';

        return [
            'id' => $t->id,
            'jenis' => $jenis,
            'tanggal' => Carbon::parse($t->{"tanggal_{$jenis}"})->toDateString(),
            'pihak' => ['jenis' => $jenis === Pembayaran::PENJUALAN ? 'customer' : 'supplier', 'id' => $pihak?->id, 'nama' => $pihak?->nama],
            'total_barang' => $r['total'] - $r['ongkir'],
            'ongkir' => $r['ongkir'],
            'total_tagihan' => $r['total'],
            // transaksi lama: jumlah dibayar tidak diketahui, bukan nol
            'terbayar' => $lama ? null : $r['dibayar'],
            'sisa' => $lama ? null : $r['sisa'],
            'status' => $r['status'],
            'dibuat_at' => self::waktu($t->created_at),
            'diubah_at' => self::waktu($t->updated_at),
        ];
    }

    public static function queryUang(string $arah): Builder
    {
        return PembayaranTransaksi::with('rekening', 'pencatat:id,name', 'pembatal:id,name')->where('arah', $arah);
    }

    public static function uang(PembayaranTransaksi $b, bool $rinci = false): array
    {
        $masuk = $b->arah === 'masuk';

        return [
            'id' => $b->id,
            'jenis' => $b->jenis,
            'status' => $b->sah() ? 'dikonfirmasi' : 'dibatalkan',
            'metode' => $b->metode,
            'transaksi' => ['jenis' => $b->jenis_transaksi, 'id' => $b->transaksi_id, 'katalog_order_id' => $b->katalog_order_id,
                'label' => $b->label_transaksi, 'total_saat_dicatat' => $b->total_transaksi],
            $masuk ? 'rekening_tujuan' : 'rekening_sumber' => self::rekening($b->rekening),
            $masuk ? 'pengirim' : 'penerima' => ['nama' => $b->pihak_nama, 'bank' => $b->pihak_bank, 'rekening' => $b->pihak_rekening, 'atas_nama' => $b->pihak_atas_nama],
            'nomor_referensi' => $b->nomor_referensi,
            'waktu_bayar' => self::waktu($b->waktu_bayar),
            'jumlah' => $b->nominal,
            'catatan' => $b->catatan,
            'dicatat' => ['oleh_id' => $b->dicatat_oleh, 'oleh' => $b->pencatat?->name, 'pada' => self::waktu($b->created_at)],
            'dibatalkan' => $b->sah() ? null : ['oleh_id' => $b->dibatalkan_oleh, 'oleh' => $b->pembatal?->name,
                'pada' => self::waktu($b->dibatalkan_pada), 'alasan' => $b->alasan_batal],
            'ada_bukti' => (bool) $b->bukti,
            'diubah_at' => self::waktu($b->updated_at),
        ] + ($rinci ? ['url_bukti' => $b->bukti
            ? URL::temporarySignedRoute('finance.berkas', now()->addMinutes(config('finance.url_berkas_menit', 10)), ['pembayaran' => $b->id]) : null] : []);
    }
}
