<?php

use App\Http\Controllers\Apoteker\PemindaianQrController;
use App\Http\Controllers\Apoteker\ResepController;
use Illuminate\Support\Facades\Route;

/*
| Wilayah apoteker.
|
| Modul farmasi: daftar resep masuk, status resep (menunggu → disiapkan →
| selesai), serah obat lewat scan QR, dan cetak etiket. Manajemen stok obat
| ditunda sesuai keputusan tim (docs/DECISIONS.md).
|
| Route baru apoteker ditulis di file ini, jangan di routes/web.php.
*/

Route::middleware(['auth', 'role:apoteker'])->prefix('apoteker')->name('apoteker.')->group(function () {
    // Daftar resep masuk.
    Route::get('/resep', [ResepController::class, 'index'])->name('resep.index');

    // Serah obat lewat scan QR pasien.
    Route::get('/scan', [PemindaianQrController::class, 'form'])->name('scan');
    Route::post('/scan', [PemindaianQrController::class, 'cari'])->name('scan.cari');

    // Cetak etiket: pilih resep lalu cetak etiket obatnya.
    Route::get('/etiket', [ResepController::class, 'etiketIndex'])->name('etiket.index');

    // Detail, ubah status, dan etiket satu resep.
    Route::get('/resep/{prescription}', [ResepController::class, 'show'])->name('resep.show');
    Route::post('/resep/{prescription}/siapkan', [ResepController::class, 'siapkan'])->name('resep.siapkan');
    Route::post('/resep/{prescription}/serahkan', [ResepController::class, 'serahkan'])->name('resep.serahkan');
    Route::get('/resep/{prescription}/etiket', [ResepController::class, 'etiket'])->name('resep.etiket');
});
