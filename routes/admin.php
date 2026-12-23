<?php

use App\Http\Controllers\Admin\AkunStafController;
use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\Admin\JadwalDokterController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LaporanPembayaranController;
use App\Http\Controllers\Admin\PasienController;
use App\Http\Controllers\Admin\PencarianController;
use App\Http\Controllers\Admin\PengetahuanChatbotController;
use App\Http\Controllers\Admin\RiwayatChatbotController;
use Illuminate\Support\Facades\Route;

/*
| Wilayah admin.
|
| Semua halaman admin dilayani dari /dashboard (tanpa panel Filament).
| Route baru admin ditulis di file ini, jangan di routes/web.php.
*/

Route::middleware(['auth', 'role:admin'])->prefix('dashboard')->name('admin.')->group(function () {
    // Pencarian global admin: pasien, akun staf, dan log aktivitas.
    Route::get('/cari', [PencarianController::class, 'index'])->name('cari');

    // Jadwal dokter: daftar dokter, lalu atur hari praktik per dokter.
    Route::get('/jadwal-dokter', [JadwalDokterController::class, 'index'])->name('jadwal-dokter.index');
    Route::get('/jadwal-dokter/{dokter}', [JadwalDokterController::class, 'show'])->name('jadwal-dokter.show');
    Route::post('/jadwal-dokter/{dokter}', [JadwalDokterController::class, 'store'])->name('jadwal-dokter.store');
    Route::put('/jadwal-dokter/{dokter}/jadwal/{jadwal}', [JadwalDokterController::class, 'update'])->name('jadwal-dokter.update');
    Route::delete('/jadwal-dokter/{dokter}/jadwal/{jadwal}', [JadwalDokterController::class, 'destroy'])->name('jadwal-dokter.destroy');

    // Data master pasien: daftar + pencarian + detail data diri.
    Route::get('/pasien', [PasienController::class, 'index'])->name('pasien.index');
    Route::get('/pasien/{pasien}/detail', [PasienController::class, 'show'])->name('pasien.show');

    // Laporan rekap kunjungan + log aktivitas (ekspor CSV).
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor', [LaporanController::class, 'ekspor'])->name('laporan.ekspor');
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
    Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');

    // Laporan pembayaran (hanya baca; transaksi pembayaran dilakukan petugas).
    Route::get('/laporan/pembayaran', [LaporanPembayaranController::class, 'index'])->name('laporan-pembayaran.index');
    Route::get('/laporan/pembayaran/pdf', [LaporanPembayaranController::class, 'pdf'])->name('laporan-pembayaran.pdf');
    Route::get('/laporan/pembayaran/excel', [LaporanPembayaranController::class, 'excel'])->name('laporan-pembayaran.excel');

    // Data master: poli, dokter, layanan/tarif, ICD-10 (satu controller, master di URL).
    Route::whereIn('master', DataMasterController::MASTER)->group(function () {
        Route::get('/data-master/{master}', [DataMasterController::class, 'index'])->name('data-master.index');
        Route::get('/data-master/{master}/create', [DataMasterController::class, 'create'])->name('data-master.create');
        Route::post('/data-master/{master}', [DataMasterController::class, 'store'])->name('data-master.store');
        Route::get('/data-master/{master}/{id}/edit', [DataMasterController::class, 'edit'])->name('data-master.edit');
        Route::put('/data-master/{master}/{id}', [DataMasterController::class, 'update'])->name('data-master.update');
        Route::delete('/data-master/{master}/{id}', [DataMasterController::class, 'destroy'])->name('data-master.destroy');
    });

    // Akun staf (pasien tidak dibuat dari sini).
    Route::get('/akun-staf', [AkunStafController::class, 'index'])->name('akun-staf.index');
    Route::get('/akun-staf/create', [AkunStafController::class, 'create'])->name('akun-staf.create');
    Route::post('/akun-staf', [AkunStafController::class, 'store'])->name('akun-staf.store');
    Route::get('/akun-staf/{user}/edit', [AkunStafController::class, 'edit'])->name('akun-staf.edit');
    Route::put('/akun-staf/{user}', [AkunStafController::class, 'update'])->name('akun-staf.update');
    Route::post('/akun-staf/{user}/toggle-aktif', [AkunStafController::class, 'toggleAktif'])->name('akun-staf.toggle');

    // Basis pengetahuan chatbot.
    Route::get('/pengetahuan-chatbot', [PengetahuanChatbotController::class, 'index'])->name('pengetahuan-chatbot.index');
    Route::get('/pengetahuan-chatbot/create', [PengetahuanChatbotController::class, 'create'])->name('pengetahuan-chatbot.create');
    Route::post('/pengetahuan-chatbot', [PengetahuanChatbotController::class, 'store'])->name('pengetahuan-chatbot.store');
    Route::get('/pengetahuan-chatbot/{pengetahuan}/edit', [PengetahuanChatbotController::class, 'edit'])->name('pengetahuan-chatbot.edit');
    Route::put('/pengetahuan-chatbot/{pengetahuan}', [PengetahuanChatbotController::class, 'update'])->name('pengetahuan-chatbot.update');
    Route::delete('/pengetahuan-chatbot/{pengetahuan}', [PengetahuanChatbotController::class, 'destroy'])->name('pengetahuan-chatbot.destroy');

    // Riwayat percakapan chatbot pasien (baca saja).
    Route::get('/riwayat-chatbot', [RiwayatChatbotController::class, 'index'])->name('riwayat-chatbot.index');
    Route::get('/riwayat-chatbot/{percakapan}', [RiwayatChatbotController::class, 'show'])->name('riwayat-chatbot.show');
});
