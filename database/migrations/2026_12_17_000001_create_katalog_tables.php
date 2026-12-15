<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog B2B (v1.9): order dari halaman katalog publik, zona ongkir, dan diskon per mitra.
 * Semua tabel baru; tidak ada tabel lama yang diubah. Order tidak memotong stok — stok baru
 * dipotong saat admin mengonfirmasi (order dicatat sebagai penjualan biasa, `penjualan_id`).
 * FK ke tabel lama memakai SET NULL supaya hapus barang/customer/user/penjualan lama tetap berjalan
 * seperti sebelumnya (nama barang & data pembeli disimpan sebagai salinan di order).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('katalog_ongkir_zona')) {
            Schema::create('katalog_ongkir_zona', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();                 // kota / wilayah
                $table->decimal('tarif', 15, 0)->default(0);            // tarif kurir/ekspedisi
                $table->string('estimasi', 50)->nullable();             // mis. "1-2 hari"
                $table->boolean('kirim_mandiri')->default(false);       // bisa diantar tim Skytama
                $table->decimal('tarif_mandiri', 15, 0)->default(0);    // tarif kirim mandiri (boleh 0)
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('katalog_diskon_mitra')) {
            Schema::create('katalog_diskon_mitra', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete(); // akun role mitra
                $table->decimal('diskon_persen', 5, 2)->default(0);     // menimpa diskon global mitra
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('katalog_order')) {
            Schema::create('katalog_order', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->unique();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();         // mitra (null = tamu)
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete(); // diisi saat konfirmasi
                $table->foreignId('penjualan_id')->nullable()->constrained('penjualan')->nullOnDelete(); // hasil konfirmasi
                $table->string('nama', 100);
                $table->string('perusahaan', 100)->nullable();
                $table->string('hp', 20);
                $table->text('alamat');
                $table->foreignId('zona_id')->nullable()->constrained('katalog_ongkir_zona')->nullOnDelete();
                $table->string('kota', 100)->nullable();                // salinan nama zona / kota ketikan
                $table->string('pengiriman', 20);                       // kurir | mandiri | konfirmasi
                $table->decimal('ongkir', 15, 0)->nullable();           // null = menunggu konfirmasi admin
                $table->decimal('subtotal', 15, 0)->default(0);
                $table->decimal('total_diskon', 15, 0)->default(0);
                $table->decimal('total', 15, 0)->default(0);            // subtotal + ongkir
                $table->string('metode_bayar', 20)->default('transfer'); // transfer | tempo (mitra)
                $table->string('status_bayar', 20)->default('belum');  // belum | lunas
                $table->string('bukti_bayar')->nullable();              // path disk local (privat)
                $table->text('catatan')->nullable();
                $table->text('catatan_admin')->nullable();
                $table->string('status', 20)->default('baru')->index(); // baru|dikonfirmasi|dikirim|selesai|batal
                $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('dikonfirmasi_pada')->nullable();
                $table->timestamp('dikirim_pada')->nullable();
                $table->timestamp('selesai_pada')->nullable();
                $table->timestamp('dibatalkan_pada')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();
                $table->index(['hp', 'kode']);
            });
        }

        if (! Schema::hasTable('katalog_order_barang')) {
            Schema::create('katalog_order_barang', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('katalog_order')->cascadeOnDelete();
                $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
                $table->string('nama_barang', 100);                     // salinan saat order
                $table->string('satuan', 30)->nullable();
                $table->integer('jumlah');
                $table->decimal('harga_normal', 15, 0);                 // harga_jual saat order
                $table->decimal('diskon_persen', 5, 2)->default(0);
                $table->decimal('harga_satuan', 15, 0);                 // setelah diskon
                $table->decimal('subtotal', 15, 0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('katalog_order_barang');
        Schema::dropIfExists('katalog_order');
        Schema::dropIfExists('katalog_diskon_mitra');
        Schema::dropIfExists('katalog_ongkir_zona');
    }
};
