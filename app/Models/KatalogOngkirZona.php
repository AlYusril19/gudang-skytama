<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Zona ongkir katalog (v1.9): tarif kurir manual + opsi kirim mandiri tim Skytama. */
class KatalogOngkirZona extends Model
{
    protected $table = 'katalog_ongkir_zona';

    protected $fillable = ['nama', 'tarif', 'estimasi', 'kirim_mandiri', 'tarif_mandiri', 'aktif'];

    protected $casts = ['kirim_mandiri' => 'boolean', 'aktif' => 'boolean'];

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('aktif', true);
    }
}
