<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Komentar diskusi pada data kerja (v1.10), pola sama dengan web billing (Comment).
 * Akses baca/tulis = hak melihat datanya (App\Support\Diskusi::JENIS).
 */
class Komentar extends Model
{
    use SoftDeletes;

    protected $table = 'komentar';

    public const MAKS_PANJANG = 2000;

    protected $fillable = ['komentar_type', 'komentar_id', 'user_id', 'isi'];

    public function subjek(): MorphTo
    {
        return $this->morphTo('komentar');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mention(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'komentar_mention')->withPivot('created_at');
    }

    /** Isi aman untuk HTML: di-escape, baris baru dipertahankan, @Nama yang di-tag disorot. */
    public function isiHtml(): string
    {
        $html = e($this->isi);
        foreach ($this->mention->sortByDesc(fn (User $u) => mb_strlen($u->name)) as $u) {
            $nama = e('@' . $u->name);
            $html = str_replace($nama, '<span class="komentar-mention">' . $nama . '</span>', $html);
        }

        return nl2br($html, false);
    }
}
