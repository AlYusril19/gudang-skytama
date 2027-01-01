<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Index untuk pencarian global (App\Support\Pencarian): cari nominal dan jenis kegiatan tanpa membaca seluruh transaksi. Data tidak berubah. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['penjualan', 'pembelian'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->index('total_harga');
                $table->index('kegiatan');
            });
        }
    }

    public function down(): void
    {
        foreach (['penjualan', 'pembelian'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropIndex(['total_harga']);
                $table->dropIndex(['kegiatan']);
            });
        }
    }
};
