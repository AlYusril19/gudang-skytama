<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Facades\DB;

/**
 * Kondisi stok barang (v1.8). Satu barang punya tiga angka stok:
 * - normal  → kolom `stok` (stok jual/pakai, perilaku lama)
 * - second  → kolom `stok_second` (bekas layak pakai: tambah manual admin atau hasil perbaikan barang rusak)
 * - rusak   → kolom `stok_rusak` (tidak bisa dijual/dipakai; dari barang kembali rusak laporan teknisi)
 *
 * Kiriman lama tanpa kondisi selalu dianggap normal, jadi alur teknisi/billing yang ada tidak berubah.
 */
class KondisiStok
{
    public const NORMAL = 'normal';
    public const RUSAK = 'rusak';
    public const SECOND = 'second';

    public const KOLOM = [
        self::NORMAL => 'stok',
        self::SECOND => 'stok_second',
        self::RUSAK => 'stok_rusak',
    ];

    public const LABEL = [
        self::NORMAL => 'Normal',
        self::SECOND => 'Second',
        self::RUSAK => 'Rusak',
    ];

    /** Kondisi yang boleh untuk barang kembali (masuk) dan barang keluar/penjualan. */
    public const MASUK = [self::NORMAL, self::RUSAK, self::SECOND];
    public const KELUAR = [self::NORMAL, self::SECOND];

    /**
     * Jenis mutasi panel (tabel mutasi_stok). `dari`/`ke` null = dari luar / keluar gudang.
     * `hilang` asalnya dipilih admin (normal/second/rusak).
     */
    public const JENIS = [
        'second_masuk' => ['label' => 'Tambah barang second', 'dari' => null, 'ke' => self::SECOND],
        'perbaikan' => ['label' => 'Rusak diperbaiki → second', 'dari' => self::RUSAK, 'ke' => self::SECOND],
        'tandai_rusak' => ['label' => 'Tandai rusak (dari stok normal)', 'dari' => self::NORMAL, 'ke' => self::RUSAK],
        'afkir' => ['label' => 'Afkir / buang barang rusak', 'dari' => self::RUSAK, 'ke' => null],
        'second_keluar' => ['label' => 'Kurangi stok second', 'dari' => self::SECOND, 'ke' => null],
        'hilang' => ['label' => 'Barang hilang', 'dari' => self::NORMAL, 'ke' => null],
    ];

    /** Kosong/null = normal (kompatibel dengan kiriman lama). */
    public static function normalisasi($kondisi): string
    {
        $kondisi = strtolower(trim((string) $kondisi));

        return $kondisi === '' ? self::NORMAL : $kondisi;
    }

    public static function kolom(string $kondisi): string
    {
        return self::KOLOM[$kondisi] ?? 'stok';
    }

    public static function label(?string $kondisi): string
    {
        return self::LABEL[$kondisi ?: self::NORMAL] ?? ucfirst((string) $kondisi);
    }

    /** Harga jual barang second: harga_second bila diisi admin, selain itu harga jual biasa. */
    public static function hargaJual(Barang $barang, string $kondisi)
    {
        return $kondisi === self::SECOND && $barang->harga_second !== null ? $barang->harga_second : $barang->harga_jual;
    }

    /**
     * Catat satu mutasi dan ubah stok barang. Harus di dalam transaksi.
     * Melempar \RuntimeException bila stok asal tidak cukup.
     */
    public static function catat(Barang $barang, string $jenis, ?string $dari, ?string $ke, int $jumlah, ?int $userId, string $tanggal, ?string $keterangan): MutasiStok
    {
        $barang = Barang::lockForUpdate()->findOrFail($barang->id);
        self::geser($barang, $dari, $ke, $jumlah);

        return MutasiStok::create([
            'barang_id' => $barang->id,
            'jenis' => $jenis,
            'dari' => $dari,
            'ke' => $ke,
            'jumlah' => $jumlah,
            'harga_beli' => $barang->harga_beli ?? 0,
            'user_id' => $userId,
            'tanggal' => $tanggal,
            'keterangan' => $keterangan,
        ]);
    }

    /** Hapus mutasi dan kembalikan stoknya (kebalikan dari catat). Harus di dalam transaksi. */
    public static function batalkan(MutasiStok $mutasi): void
    {
        $barang = Barang::lockForUpdate()->find($mutasi->barang_id);
        if ($barang) {
            self::geser($barang, $mutasi->ke, $mutasi->dari, (int) $mutasi->jumlah);
        }
        $mutasi->delete();
    }

    /** Pindahkan jumlah dari kondisi $dari ke $ke (null = luar gudang) dengan cek stok asal. */
    private static function geser(Barang $barang, ?string $dari, ?string $ke, int $jumlah): void
    {
        if ($dari !== null) {
            $kolom = self::kolom($dari);
            if ((int) $barang->{$kolom} < $jumlah) {
                throw new \RuntimeException("Stok " . strtolower(self::label($dari)) . " {$barang->nama_barang} tidak mencukupi. Tersedia: {$barang->{$kolom}}, diminta: {$jumlah}");
            }
            $barang->{$kolom} -= $jumlah;
        }
        if ($ke !== null) {
            $barang->{self::kolom($ke)} += $jumlah;
        }
        $barang->save();
    }
}
