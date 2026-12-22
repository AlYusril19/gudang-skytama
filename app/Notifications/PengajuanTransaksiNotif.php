<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi lonceng pengajuan transaksi (v1.13): pengajuan baru untuk penyetuju,
 * hasil persetujuan/penolakan untuk pengaju. Bentuk data sama dengan KomentarBaru supaya lonceng bisa membacanya.
 */
class PengajuanTransaksiNotif extends Notification
{
    /** @param array{jenis:string, judul:string, isi:string, url:string, label:string, pengajuan_id:int, aktor_id:int, aktor_nama:string} $data */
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
