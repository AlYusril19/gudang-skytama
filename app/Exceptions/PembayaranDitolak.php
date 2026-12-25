<?php

namespace App\Exceptions;

use RuntimeException;

/** Pembayaran / perubahan transaksi ditolak aturan bisnis (v1.15); pesannya ditampilkan apa adanya ke user. */
class PembayaranDitolak extends RuntimeException
{
}
