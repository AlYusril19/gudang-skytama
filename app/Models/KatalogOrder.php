<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Order dari katalog online (v1.9). Tidak memotong stok; status `baru` menahan stok semu
 * (lihat App\Support\Katalog::dipesan). Konfirmasi admin → penjualan biasa (`penjualan_id`).
 */
class KatalogOrder extends Model
{
    protected $table = 'katalog_order';

    public const BARU = 'baru';
    public const DIKONFIRMASI = 'dikonfirmasi';
    public const DIKIRIM = 'dikirim';
    public const SELESAI = 'selesai';
    public const BATAL = 'batal';

    public const STATUS = [
        self::BARU => 'Menunggu konfirmasi',
        self::DIKONFIRMASI => 'Dikonfirmasi',
        self::DIKIRIM => 'Dikirim',
        self::SELESAI => 'Selesai',
        self::BATAL => 'Dibatalkan',
    ];

    public const WARNA = [
        self::BARU => 'warning', self::DIKONFIRMASI => 'info', self::DIKIRIM => 'primary',
        self::SELESAI => 'success', self::BATAL => 'secondary',
    ];

    public const PENGIRIMAN = [
        'kurir' => 'Kurir / ekspedisi',
        'mandiri' => 'Kirim mandiri tim Skytama',
        'konfirmasi' => 'Ongkir dikonfirmasi admin',
    ];

    public const METODE_BAYAR = [
        'transfer' => 'Transfer bank',
        'tempo' => 'Bayar nanti (ditagih lewat portal mitra)',
    ];

    protected $fillable = [
        'kode', 'user_id', 'customer_id', 'penjualan_id', 'nama', 'perusahaan', 'hp', 'alamat',
        'zona_id', 'kota', 'pengiriman', 'ongkir', 'subtotal', 'total_diskon', 'total',
        'metode_bayar', 'status_bayar', 'bukti_bayar', 'catatan', 'catatan_admin', 'status',
        'diproses_oleh', 'dikonfirmasi_pada', 'dikirim_pada', 'selesai_pada', 'dibatalkan_pada', 'ip',
    ];

    protected $casts = [
        'dikonfirmasi_pada' => 'datetime',
        'dikirim_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'dibatalkan_pada' => 'datetime',
    ];

    public function barang()
    {
        return $this->hasMany(KatalogOrderBarang::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class);
    }

    public function zona()
    {
        return $this->belongsTo(KatalogOngkirZona::class, 'zona_id');
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::WARNA[$this->status] ?? 'secondary';
    }

    /** Batal boleh selama belum jadi penjualan; bila penjualannya sudah dihapus admin (stok kembali), boleh juga. */
    public function bolehBatal(): bool
    {
        return in_array($this->status, [self::BARU, self::DIKONFIRMASI, self::DIKIRIM], true)
            && ($this->status === self::BARU || $this->penjualan_id === null);
    }
}
