<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Percakapan pribadi dua user (v1.10). Pasangan selalu urut: user_satu_id < user_dua_id.
 * Hanya dua peserta ini yang boleh membaca isinya (dicek di PesanController lewat punya()).
 */
class PesanPercakapan extends Model
{
    protected $table = 'pesan_percakapan';

    protected $fillable = ['user_satu_id', 'user_dua_id', 'terakhir_at'];

    protected $casts = ['terakhir_at' => 'datetime'];

    public function userSatu(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_satu_id');
    }

    public function userDua(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_dua_id');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'percakapan_id');
    }

    public function scopeMilik(Builder $q, int $userId): Builder
    {
        return $q->where(fn ($w) => $w->where('user_satu_id', $userId)->orWhere('user_dua_id', $userId));
    }

    public function punya(int $userId): bool
    {
        return $this->user_satu_id === $userId || $this->user_dua_id === $userId;
    }

    public function lawanId(int $userId): int
    {
        return $this->user_satu_id === $userId ? $this->user_dua_id : $this->user_satu_id;
    }
}
