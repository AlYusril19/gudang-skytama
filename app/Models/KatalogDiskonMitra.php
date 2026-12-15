<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Diskon khusus per akun mitra (v1.9); menimpa diskon global `settings('katalog_diskon_mitra')`. */
class KatalogDiskonMitra extends Model
{
    protected $table = 'katalog_diskon_mitra';

    protected $fillable = ['user_id', 'diskon_persen'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
