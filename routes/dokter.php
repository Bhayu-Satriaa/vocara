<?php

use App\Http\Controllers\Dokter\AntreanController;
use App\Http\Controllers\Dokter\PemeriksaanController;
use App\Http\Controllers\Dokter\PemindaianQrController;
use Illuminate\Support\Facades\Route;

/*
| Wilayah dokter: antrean pasien dokter dan pemeriksaan medis (SOAP, tanda vital,
| diagnosis ICD-10, dan resep teks bebas), plus riwayat rekam medis dan buka
| rekam medis lewat scan QR pasien.
*/

Route::middleware(['auth', 'role:dokter'])->prefix('dokter')->name('dokter.')->group(function () {
    Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean.index');

    // Riwayat rekam medis pasien yang pernah ditangani.
    Route::get('/riwayat', [PemeriksaanController::class, 'riwayat'])->name('riwayat');

    // Buka rekam medis lewat scan QR pasien.
    Route::get('/scan', [PemindaianQrController::class, 'form'])->name('scan');
    Route::post('/scan', [PemindaianQrController::class, 'cari'])->name('scan.cari');

    Route::post('/kunjungan/{visit}/mulai', [AntreanController::class, 'mulai'])->name('kunjungan.mulai');
    Route::get('/kunjungan/{visit}/periksa', [PemeriksaanController::class, 'show'])->name('kunjungan.periksa');
    Route::post('/kunjungan/{visit}/periksa', [PemeriksaanController::class, 'simpan'])->name('kunjungan.simpan');
});
