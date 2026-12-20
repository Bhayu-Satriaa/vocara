<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resep dokter memakai teks bebas (nama obat, dosis, aturan pakai) tanpa
     * memilih dari data master `medicines`. Karena itu `medicine_id` dibuat
     * nullable dan kolom `nama_obat` ditambahkan pada `prescription_items`.
     */
    public function up(): void
    {
        $adaFkMedicine = collect(Schema::getForeignKeys('prescription_items'))
            ->contains(fn (array $fk) => in_array('medicine_id', $fk['columns'] ?? [], true));

        if ($adaFkMedicine) {
            Schema::table('prescription_items', function (Blueprint $table) {
                $table->dropForeign(['medicine_id']);
            });
        }

        $adaNamaObat = Schema::hasColumn('prescription_items', 'nama_obat');

        Schema::table('prescription_items', function (Blueprint $table) use ($adaNamaObat) {
            $table->foreignId('medicine_id')->nullable()->change();
            if (! $adaNamaObat) {
                $table->string('nama_obat', 150)->nullable()->after('medicine_id');
            }
            $table->integer('jumlah')->nullable()->change();
            $table->decimal('harga', 12, 2)->default(0)->change();
            $table->foreign('medicine_id')->references('id')->on('medicines')->nullOnDelete();
        });
    }

    public function down(): void
    {
        $adaFkMedicine = collect(Schema::getForeignKeys('prescription_items'))
            ->contains(fn (array $fk) => in_array('medicine_id', $fk['columns'] ?? [], true));

        if ($adaFkMedicine) {
            Schema::table('prescription_items', function (Blueprint $table) {
                $table->dropForeign(['medicine_id']);
            });
        }

        $adaNamaObat = Schema::hasColumn('prescription_items', 'nama_obat');

        Schema::table('prescription_items', function (Blueprint $table) use ($adaNamaObat) {
            if ($adaNamaObat) {
                $table->dropColumn('nama_obat');
            }
            $table->foreignId('medicine_id')->nullable(false)->change();
            $table->integer('jumlah')->nullable(false)->change();
            $table->decimal('harga', 12, 2)->default(null)->change();
            $table->foreign('medicine_id')->references('id')->on('medicines');
        });
    }
};
