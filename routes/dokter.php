<?php

use App\Http\Controllers\Dokter\AntreanController;
use App\Http\Controllers\Dokter\PemeriksaanController;
use Illuminate\Support\Facades\Route;

/*
| Wilayah dokter: antrean pasien dokter dan pemeriksaan medis (SOAP, tanda vital,
| diagnosis ICD-10, dan resep teks bebas).
*/

Route::middleware(['auth', 'role:dokter'])->prefix('dokter')->name('dokter.')->group(function () {
    Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean.index');
    Route::post('/kunjungan/{visit}/mulai', [AntreanController::class, 'mulai'])->name('kunjungan.mulai');
    Route::get('/kunjungan/{visit}/periksa', [PemeriksaanController::class, 'show'])->name('kunjungan.periksa');
    Route::post('/kunjungan/{visit}/periksa', [PemeriksaanController::class, 'simpan'])->name('kunjungan.simpan');
});
