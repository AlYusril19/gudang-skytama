<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v1.13: pengajuan penjualan/pembelian dari operator yang menunggu persetujuan admin.
 * Sengaja tabel terpisah: tabel penjualan/pembelian dibaca API teknisi/billing, dashboard, dan aset,
 * jadi transaksi yang belum disetujui tidak boleh ada di sana. Stok baru berubah saat disetujui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20); // penjualan / pembelian
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // pengaju
            $table->string('status', 20)->default('menunggu'); // menunggu / disetujui / ditolak / dibatalkan
            $table->json('data'); // customer_id|supplier_id, tanggal, barang[]
            $table->decimal('total', 15, 0)->default(0); // perkiraan saat diajukan
            $table->text('catatan')->nullable(); // dari pengaju
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->unsignedBigInteger('transaksi_id')->nullable(); // id penjualan/pembelian hasil persetujuan
            $table->timestamps();

            $table->index(['status', 'jenis']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_transaksi');
    }
};
