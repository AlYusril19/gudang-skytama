<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penjualan extends Model
{
    protected $table = 'penjualan';
    protected $fillable = [
        'customer_id', 
        'tanggal_penjualan', 
        'total_harga', 
        'user_id',
        'kegiatan',
        'laporan_id',
    ];

    public function penjualanBarang()
    {
        return $this->hasMany(PenjualanBarang::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Diskusi panel (v1.14). Tidak pernah di-load di API, jadi JSON penjualan tidak berubah. */
    public function komentar()
    {
        return $this->morphMany(Komentar::class, 'komentar');
    }

    public function labelDiskusi(): string
    {
        return 'Penjualan #' . $this->id . ' · ' . ($this->customer->nama ?? 'tanpa customer') . ' · ' . $this->tanggal_penjualan;
    }
}
