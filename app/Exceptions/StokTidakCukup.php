<?php

namespace App\Exceptions;

use RuntimeException;

/** Stok tidak cukup saat mencatat penjualan (v1.13); pesannya ditampilkan apa adanya ke user. */
class StokTidakCukup extends RuntimeException
{
}
