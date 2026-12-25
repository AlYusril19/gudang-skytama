<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kas tunai dan rekening bank perusahaan (v1.15). Yang sudah dipakai tidak dihapus, hanya dinonaktifkan. */
class KasRekening extends Model
{
    public const BANK = 'bank';
    public const TUNAI = 'tunai';

    protected $table = 'kas_rekening';

    protected $fillable = ['nama', 'jenis', 'nama_bank', 'kode_bank', 'nomor_rekening', 'atas_nama', 'aktif', 'urutan'];

    protected $casts = ['aktif' => 'boolean'];

    public function pembayaran()
    {
        return $this->hasMany(PembayaranTransaksi::class);
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('jenis')->orderBy('urutan')->orderBy('id');
    }

    public function label(): string
    {
        return $this->jenis === self::BANK
            ? trim("{$this->nama_bank} {$this->nomor_rekening}") . " ({$this->nama})"
            : $this->nama;
    }
}
