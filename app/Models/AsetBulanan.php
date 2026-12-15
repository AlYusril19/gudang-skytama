<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nilai aset gudang yang dikunci per bulan (tabel aset_bulanan, v1.8.1). Hanya ditulis oleh AsetGudang::kunci. */
class AsetBulanan extends Model
{
    protected $table = 'aset_bulanan';

    protected $fillable = [
        'periode', 'total_aset', 'jumlah_stok', 'jumlah_barang', 'total_second', 'jumlah_second',
        'total_rusak', 'jumlah_rusak', 'total_hilang', 'jumlah_hilang', 'dicatat_pada',
    ];

    protected $casts = [
        'dicatat_pada' => 'datetime',
    ];
}
