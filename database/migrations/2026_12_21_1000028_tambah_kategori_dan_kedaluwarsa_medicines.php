<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stok obat kembali dipakai (mengikuti desain): kategori & tanggal kedaluwarsa obat
 * disimpan di master obat. Keduanya nullable supaya data obat lama tetap valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('kategori', 60)->nullable()->after('nama');
            $table->date('tgl_kedaluwarsa')->nullable()->after('stok_minimum');
        });
    }

    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'tgl_kedaluwarsa']);
        });
    }
};
