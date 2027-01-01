<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use HasFactory;

    protected $table = 'barang';

    const STATUS_AKTIF = 'aktif';
    const STATUS_ARSIP = 'arsip';
    protected $fillable = [
        'kode_barang',
        'kategori_id',
        'nama_barang',
        'deskripsi',
        'harga_beli',
        'harga_jual',
        'harga_lama',
        'stok',
        'terjual',
        'stok_minimal',
        'populer',
        'status',
        'retur',
        'stok_rusak',
        'stok_second',
        'harga_second',
    ];

    /**
     * Kolom kondisi stok (v1.8) tidak ikut JSON, supaya respons API lama (get-barang, get-penjualan, dll.)
     * tetap identik. Panel membacanya sebagai atribut; API baru memakai makeVisible().
     */
    protected $hidden = ['stok_rusak', 'stok_second', 'harga_second'];
    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function penjualans()
    {
        return $this->belongsToMany(Penjualan::class, 'penjualan_barang')
                    ->withPivot('jumlah', 'harga_jual')
                    ->withTimestamps();
    }
    public function pembelians()
    {
        return $this->belongsToMany(Pembelian::class, 'pembelian_barang')
                    ->withPivot('jumlah', 'harga_beli')
                    ->withTimestamps();
    }
    public function galeri()
    {
        return $this->hasMany(Galeri::class, 'barang_id');
    }

    /** Sidik isi satu baris di Daftar Barang (v1.16.2): berubah = baris perlu digambar ulang. Butuh kategori, galeri, komentar_count. */
    public function sidikDaftar(): string
    {
        return substr(md5(json_encode([
            $this->kode_barang, $this->nama_barang, $this->harga_beli, $this->harga_jual, (int) $this->stok, (int) $this->stok_minimal,
            (int) $this->stok_rusak, (int) $this->stok_second, $this->status, (bool) $this->retur, (int) $this->komentar_count,
            $this->kategori?->nama_kategori, $this->kategori?->satuan, $this->galeri->pluck('file_path')->all(),
        ])), 0, 10);
    }

    /** Diskusi panel (v1.10). Tidak pernah di-load di API, jadi JSON barang tidak berubah. */
    public function komentar()
    {
        return $this->morphMany(Komentar::class, 'komentar');
    }
}
