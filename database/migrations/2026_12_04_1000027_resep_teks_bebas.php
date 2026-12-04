<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resep elektronik berupa teks bebas (keputusan tim, docs/DECISIONS.md):
 * dokter menulis nama obat, dosis, dan aturan pakai — tidak memilih dari data master
 * obat. Karena itu `medicine_id` boleh kosong dan `nama_obat` disimpan sebagai teks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->string('nama_obat', 150)->nullable()->after('prescription_id');
        });

        Schema::table('prescription_items', function (Blueprint $table) {
            $table->unsignedBigInteger('medicine_id')->nullable()->change();
            $table->decimal('harga', 12, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('prescription_items', function (Blueprint $table) {
            $table->dropColumn('nama_obat');
            $table->unsignedBigInteger('medicine_id')->nullable(false)->change();
            $table->decimal('harga', 12, 2)->default(0)->change();
        });
    }
};
