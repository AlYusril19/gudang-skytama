<?php

/** API baca untuk web finance (/api/finance/v1), v1.15. Nama variabel .env sama dengan web teknisi. */
return [
    // tolak permintaan non-HTTPS di production (matikan hanya bila HTTPS diterminasi proxy yang belum dipercaya TrustProxies)
    'wajib_https' => (bool) env('FINANCE_API_WAJIB_HTTPS', true),
    // batas permintaan per token per menit
    'batas_per_menit' => (int) env('FINANCE_API_BATAS_PER_MENIT', 120),
    // masa berlaku tautan bukti (menit)
    'url_berkas_menit' => 10,
];
