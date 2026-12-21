<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel penampung pengajuan pembatalan janji temu dari pasien.
     * Janji baru berstatus `batal` setelah petugas menyetujui pengajuan ini.
     */
    public function up(): void
    {
        Schema::create('pembatalan_janji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained('visits')->onDelete('cascade');
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan_petugas')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('diproses_at')->nullable();
            $table->timestamps();

            $table->index(['visit_id', 'status'], 'idx_pembatalan_visit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembatalan_janji');
    }
};
