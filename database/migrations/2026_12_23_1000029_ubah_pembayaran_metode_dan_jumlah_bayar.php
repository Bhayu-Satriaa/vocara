<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Metode pembayaran disederhanakan menjadi tunai / kredit, dan petugas mengisi
     * jumlah pembayaran yang diterima (bisa berbeda dari total tagihan).
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'jumlah_bayar')) {
                $table->decimal('jumlah_bayar', 12, 2)->nullable()->after('total_bayar');
            }
            // Perluas dulu supaya nilai lama (transfer/qris/bpjs) masih lolos enum.
            $table->enum('metode', ['tunai', 'transfer', 'kredit', 'qris', 'bpjs'])->nullable()->change();
        });

        DB::table('payments')->whereIn('metode', ['transfer', 'qris', 'bpjs'])->update(['metode' => 'kredit']);

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('metode', ['tunai', 'kredit'])->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('metode', ['tunai', 'transfer', 'kredit', 'qris', 'bpjs'])->nullable()->change();
        });

        DB::table('payments')->where('metode', 'kredit')->update(['metode' => 'transfer']);

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('metode', ['tunai', 'transfer', 'qris', 'bpjs'])->nullable()->change();
            if (Schema::hasColumn('payments', 'jumlah_bayar')) {
                $table->dropColumn('jumlah_bayar');
            }
        });
    }
};
