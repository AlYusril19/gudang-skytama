<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi lonceng panel (v1.10): di-tag di diskusi (jenis "mention") atau ada komentar baru
 * di diskusi yang pernah diikuti (jenis "komentar"). Disimpan di tabel notifications (channel database).
 */
class KomentarBaru extends Notification
{
    /** @param array{jenis:string, judul:string, isi:string, url:string, label:string, komentar_id:int, aktor_id:int, aktor_nama:string} $data */
    public function __construct(public array $data)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->data;
    }
}
