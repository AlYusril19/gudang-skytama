<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Detail order katalog (v1.9). Nama & harga disalin saat order supaya riwayat tidak berubah. */
class KatalogOrderBarang extends Model
{
    protected $table = 'katalog_order_barang';

    protected $fillable = [
        'order_id', 'barang_id', 'nama_barang', 'satuan', 'jumlah',
        'harga_normal', 'diskon_persen', 'harga_satuan', 'subtotal',
    ];

    public function order()
    {
        return $this->belongsTo(KatalogOrder::class, 'order_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }
}
