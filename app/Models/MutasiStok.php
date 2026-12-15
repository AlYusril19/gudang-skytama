<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Riwayat perpindahan stok antar kondisi (normal/second/rusak) dan barang hilang (v1.8). */
class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $fillable = ['barang_id', 'jenis', 'dari', 'ke', 'jumlah', 'harga_beli', 'user_id', 'tanggal', 'keterangan'];

    public function barang()
    {
        return $this->belongsTo(Barang::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
