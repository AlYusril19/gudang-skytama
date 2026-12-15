<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pesan pribadi (v1.10). Kolom `isi` terenkripsi di DB (cast encrypted, kunci APP_KEY):
 * dump/backup DB tidak menampilkan isi, tapi pemegang APP_KEY + DB tetap bisa mendekripsi (bukan E2E).
 */
class Pesan extends Model
{
    protected $table = 'pesan';

    public const MAKS_PANJANG = 2000;

    protected $fillable = ['percakapan_id', 'pengirim_id', 'isi', 'dibaca_at'];

    protected $casts = [
        'isi' => 'encrypted',
        'dibaca_at' => 'datetime',
    ];

    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(PesanPercakapan::class, 'percakapan_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
