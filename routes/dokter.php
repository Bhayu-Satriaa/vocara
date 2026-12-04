<?php

use App\Http\Controllers\Dokter\PemeriksaanController;
use App\Http\Controllers\Dokter\PemindaianQrController;
use Illuminate\Support\Facades\Route;

/*
| Wilayah dokter.
|
| Modul pemeriksaan: daftar pasien hari ini, buka rekam medis (termasuk lewat
| scan QR), catatan SOAP + tanda vital, diagnosis ICD-10, dan resep elektronik.
|
| Route baru dokter ditulis di file ini, jangan di routes/web.php.
*/

Route::middleware(['auth', 'role:dokter'])->prefix('dokter')->name('dokter.')->group(function () {
    // Pasien hari ini (antrean milik dokter yang login).
    Route::get('/pasien', [PemeriksaanController::class, 'index'])->name('pasien.index');

    // Riwayat rekam medis pasien yang pernah ditangani.
    Route::get('/riwayat', [PemeriksaanController::class, 'riwayat'])->name('riwayat');

    // Buka rekam medis lewat scan QR pasien.
    Route::get('/scan', [PemindaianQrController::class, 'form'])->name('scan');
    Route::post('/scan', [PemindaianQrController::class, 'cari'])->name('scan.cari');

    // Pemeriksaan satu kunjungan.
    Route::get('/kunjungan/{visit}', [PemeriksaanController::class, 'show'])->name('kunjungan.show');
    Route::post('/kunjungan/{visit}/mulai', [PemeriksaanController::class, 'mulai'])->name('kunjungan.mulai');
    Route::put('/kunjungan/{visit}', [PemeriksaanController::class, 'simpan'])->name('kunjungan.simpan');
});
