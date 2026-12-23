<?php

use App\Http\Controllers\Petugas\AntreanController;
use App\Http\Controllers\Petugas\LayarAntreanController;
use App\Http\Controllers\Petugas\PasienController;
use App\Http\Controllers\Petugas\PembatalanJanjiController;
use App\Http\Controllers\Petugas\PembayaranController;
use App\Http\Controllers\Petugas\PemindaianQrController;
use App\Http\Controllers\Petugas\VerifikasiController;
use Illuminate\Support\Facades\Route;

// Wilayah petugas pendaftaran / kasir (admin boleh ikut memantau).
Route::middleware(['auth', 'role:petugas,admin'])->prefix('dashboard')->name('petugas.')->group(function () {
    // Pendaftaran Pasien Baru (Walk-in)
    Route::get('/pasien/baru', [PasienController::class, 'create'])->name('pasien.create');
    Route::post('/pasien', [PasienController::class, 'store'])->name('pasien.store');
    Route::get('/pasien/{pasien}', [PasienController::class, 'show'])->name('pasien.show');
    Route::get('/pasien/{pasien}/kartu', [PasienController::class, 'kartu'])->name('pasien.kartu');

    // Antrean data diri belum terverifikasi: buatan pasien sendiri, belum masuk data master.
    Route::get('/antrean-verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');

    // Scan kartu QR pasien: cari data, catat scan, verifikasi KTP, dan check-in antrean.
    Route::get('/scan', [PemindaianQrController::class, 'form'])->name('scan');
    Route::post('/scan', [PemindaianQrController::class, 'cari'])->name('scan.cari');
    Route::get('/scan/{pasien}', [PemindaianQrController::class, 'hasil'])->name('scan.hasil');
    Route::post('/scan/{pasien}/verifikasi', [PemindaianQrController::class, 'verifikasi'])->name('scan.verifikasi');
    Route::post('/scan/{pasien}/checkin', [PemindaianQrController::class, 'checkin'])->name('scan.checkin');

    // Manajemen Antrean & Konfirmasi Booking (Tugas 4)
    Route::get('/layar-ruang-tunggu', [LayarAntreanController::class, 'index'])->name('layar.index');
    Route::get('/layar-ruang-tunggu/data', [LayarAntreanController::class, 'data'])->name('layar.data');
    Route::get('/konfirmasi-booking', [AntreanController::class, 'booking'])->name('booking.index');
    Route::get('/panggil-antrean', [AntreanController::class, 'panggilForm'])->name('panggil.index');
    Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean.index');
    Route::post('/antrean/{visit}/panggil', [AntreanController::class, 'panggil'])->name('antrean.panggil');
    Route::get('/antrean/{visit}/suara', [AntreanController::class, 'suara'])
        ->middleware('throttle:60,1')
        ->name('antrean.suara');
    Route::post('/antrean/{visit}/batal', [AntreanController::class, 'batal'])->name('antrean.batal');
    Route::post('/antrean/{visit}/konfirmasi', [AntreanController::class, 'konfirmasiBooking'])->name('antrean.konfirmasi');

    // Pengajuan pembatalan janji pasien: setujui (visit batal) atau tolak (tetap booking).
    Route::get('/pembatalan-janji', [PembatalanJanjiController::class, 'index'])->name('pembatalan.index');
    Route::post('/pembatalan-janji/{pembatalan}/setujui', [PembatalanJanjiController::class, 'setujui'])->name('pembatalan.setujui');
    Route::post('/pembatalan-janji/{pembatalan}/tolak', [PembatalanJanjiController::class, 'tolak'])->name('pembatalan.tolak');
});

// Pembayaran kunjungan: khusus petugas (admin hanya melihat laporan pembayaran).
Route::middleware(['auth', 'role:petugas'])->prefix('dashboard')->name('petugas.')->group(function () {
    Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
    Route::get('/pembayaran/{visit}', [PembayaranController::class, 'show'])->name('pembayaran.show');
    Route::post('/pembayaran/{visit}/bayar', [PembayaranController::class, 'bayar'])->name('pembayaran.bayar');
    Route::get('/pembayaran/{visit}/kwitansi', [PembayaranController::class, 'kwitansi'])->name('pembayaran.kwitansi');
});
