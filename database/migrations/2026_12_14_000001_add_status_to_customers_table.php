<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip customer (v1.7): customer yang sudah dipakai tidak dihapus, hanya diarsipkan.
 * Aditif: semua customer lama otomatis 'aktif'; API get-customer hanya mendapat field tambahan `status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'status')) {
            return;
        }
        Schema::table('customers', function (Blueprint $table) {
            $table->string('status', 10)->default('aktif')->after('mitra_id')->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('customers', 'status')) {
            return;
        }
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
