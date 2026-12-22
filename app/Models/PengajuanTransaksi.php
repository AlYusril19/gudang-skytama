<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengajuan penjualan/pembelian dari operator (v1.13). Stok tidak berubah sampai disetujui;
 * saat disetujui dibuat penjualan/pembelian biasa (transaksi_id) atas nama pengaju.
 */
class PengajuanTransaksi extends Model
{
    public const PENJUALAN = 'penjualan';
    public const PEMBELIAN = 'pembelian';
    public const JENIS = [self::PENJUALAN, self::PEMBELIAN];

    public const MENUNGGU = 'menunggu';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK = 'ditolak';
    public const DIBATALKAN = 'dibatalkan';
    public const STATUS = [self::MENUNGGU, self::DISETUJUI, self::DITOLAK, self::DIBATALKAN];

    protected $table = 'pengajuan_transaksi';

    protected $fillable = [
        'jenis', 'user_id', 'status', 'data', 'total', 'catatan',
        'alasan_tolak', 'diproses_oleh', 'diproses_pada', 'transaksi_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'data' => 'array',
        'diproses_pada' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function menunggu(): bool
    {
        return $this->status === self::MENUNGGU;
    }

    public function scopeStatusMenunggu($query)
    {
        return $query->where('status', self::MENUNGGU);
    }

    public function labelJenis(): string
    {
        return $this->jenis === self::PENJUALAN ? 'Penjualan' : 'Pembelian';
    }

    /** Kelas badge Sneat per status. */
    public function warnaStatus(): string
    {
        return [
            self::MENUNGGU => 'bg-label-warning',
            self::DISETUJUI => 'bg-label-success',
            self::DITOLAK => 'bg-label-danger',
            self::DIBATALKAN => 'bg-label-secondary',
        ][$this->status] ?? 'bg-label-secondary';
    }

    /** Diskusi pengaju ↔ penyetuju (v1.14). */
    public function komentar()
    {
        return $this->morphMany(Komentar::class, 'komentar');
    }

    public function labelDiskusi(): string
    {
        return 'Pengajuan ' . $this->labelJenis() . ' #' . $this->id;
    }
}
