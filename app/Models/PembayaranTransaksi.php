<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris = satu kali uang berpindah untuk transaksi milik gudang (v1.15).
 * Tidak pernah diubah atau dihapus: salah catat = dibatalkan, uang kembali = baris `pengembalian`.
 * Dibuat hanya lewat App\Support\Pembayaran (penguncian & batas nominal ada di sana).
 */
class PembayaranTransaksi extends Model
{
    public const BAYAR = 'bayar';
    public const PENGEMBALIAN = 'pengembalian';
    public const SAH = 'sah';
    public const DIBATALKAN = 'dibatalkan';

    protected $table = 'pembayaran_transaksi';

    protected $guarded = ['id'];

    protected $casts = [
        'transaksi_id' => 'integer',
        'katalog_order_id' => 'integer',
        'nominal' => 'integer',
        'total_transaksi' => 'integer',
        'waktu_bayar' => 'datetime',
        'dibatalkan_pada' => 'datetime',
    ];

    public function rekening()
    {
        return $this->belongsTo(KasRekening::class, 'kas_rekening_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function pembatal()
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function sah(): bool
    {
        return $this->status === self::SAH;
    }

    /** Pengaruh ke jumlah dibayar: bayar menambah, pengembalian mengurangi. */
    public function nilai(): int
    {
        return $this->jenis === self::BAYAR ? $this->nominal : -$this->nominal;
    }
}
