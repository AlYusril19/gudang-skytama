<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;
    protected $table = 'customers';

    public const AKTIF = 'aktif';
    public const ARSIP = 'arsip';

    // `status` sengaja tidak fillable: form memakai $request->all(); status hanya diubah lewat aksi Arsipkan/Aktifkan.
    protected $fillable = [
        'nama',
        'hp',
        'mitra_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'mitra_id');
    }

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class);
    }

    /** Customer yang boleh muncul di pilihan (select). Null = data lama sebelum kolom status ada. */
    public function scopeAktif(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereNull('status')->orWhere('status', '!=', self::ARSIP));
    }

    public function diarsipkan(): bool
    {
        return $this->status === self::ARSIP;
    }
}
