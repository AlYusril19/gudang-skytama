<?php

/*
 * Katalog B2B (v1.9). Bila KATALOG_DOMAIN diisi (mis. katalog.skytama.id), katalog melayani domain itu
 * di root "/". Bila kosong (dev/lokal), katalog dibuka di prefix KATALOG_PREFIX (default /katalog).
 */
return [
    'domain' => env('KATALOG_DOMAIN'),
    'prefix' => env('KATALOG_PREFIX', 'katalog'),
    'nama_toko' => env('KATALOG_NAMA', 'Skytama Store'),
    'per_halaman' => 24,
    // Order "baru" yang tidak dikonfirmasi dalam N hari dibatalkan otomatis (stok semu lepas). 0 = nonaktif.
    'batal_otomatis_hari' => (int) env('KATALOG_BATAL_HARI', 3),
];
