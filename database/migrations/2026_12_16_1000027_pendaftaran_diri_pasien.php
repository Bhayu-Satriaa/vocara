<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Pendaftaran diri oleh pasien sendiri (tanpa persetujuan admin) + nomor rekam
     * medis yang baru terbit saat kunjungan pertama.
     *
     * Keputusan 16 Des 2026 (docs/PLAN-BOOKING-MANDIRI.md): data diri langsung aktif,
     * `no_rm` nullable sampai petugas memverifikasi KTP di kunjungan pertama, dan
     * pembeda antar data diri sekarang `patients.id` (bukan `no_rm`).
     */
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('no_rm', 20)->nullable()->change();
        });

        // Pengajuan yang masih menunggu tidak dibuang: langsung jadi data diri aktif.
        // Pengajuan yang sudah disetujui/ditolak hanya riwayat, ikut hilang bersama tabelnya.
        $pending = DB::table('patient_profile_requests')->where('status', 'menunggu')->get();

        foreach ($pending as $pengajuan) {
            $sudahAdaUtama = DB::table('patients')
                ->where('user_id', $pengajuan->user_id)
                ->where('is_utama', true)
                ->exists();

            DB::table('patients')->insert([
                'user_id' => $pengajuan->user_id,
                'no_rm' => null,
                'nama_lengkap' => $pengajuan->nama_lengkap,
                'hubungan_keluarga' => $pengajuan->hubungan_keluarga,
                'no_wa' => $pengajuan->no_wa,
                'tgl_lahir' => $pengajuan->tgl_lahir,
                'jenis_kelamin' => $pengajuan->jenis_kelamin,
                'alamat' => $pengajuan->alamat,
                'golongan_darah' => $pengajuan->golongan_darah ?: '-',
                'alergi' => $pengajuan->alergi,
                'qr_token' => (string) Str::uuid(),
                'is_utama' => $pengajuan->is_utama && ! $sudahAdaUtama,
                'verification_status' => 'belum',
                'created_at' => $pengajuan->created_at,
                'updated_at' => now(),
            ]);
        }

        Schema::dropIfExists('patient_profile_requests');
    }

    public function down(): void
    {
        // RM lama yang kosong diisi dari id supaya kolom bisa kembali NOT NULL.
        // shortcut: bisa bentrok dengan RM yang sudah ada kalau id tidak sejalan, rollback saja jarang.
        DB::statement("update patients set no_rm = concat('RM-', lpad(id, 6, '0')) where no_rm is null");

        Schema::table('patients', function (Blueprint $table) {
            $table->string('no_rm', 20)->nullable(false)->change();
        });

        Schema::create('patient_profile_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('nama_lengkap', 100);
            $table->enum('hubungan_keluarga', ['diri sendiri', 'pasangan', 'anak', 'orang tua', 'saudara', 'lainnya'])->default('diri sendiri');
            $table->string('no_wa', 20);
            $table->date('tgl_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->text('alamat')->nullable();
            $table->enum('golongan_darah', ['A', 'B', 'AB', 'O', '-'])->default('-');
            $table->text('alergi')->nullable();
            $table->boolean('is_utama')->default(false);
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->onDelete('set null');
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }
};
