<?php

use App\Http\Controllers\Pasien\ChatController;
use App\Http\Controllers\Pasien\JanjiTemuController;
use App\Http\Controllers\Pasien\KartuQrController;
use App\Http\Controllers\Pasien\KunjunganController;
use App\Http\Controllers\Pasien\ProfilController;
use Illuminate\Support\Facades\Route;

// Wilayah pasien. Akun pasien hanya boleh masuk lewat sini.
Route::middleware(['auth', 'role:pasien'])->group(function () {
    // Halaman Profil: kartu semua data diri + pilih mana yang dipakai (multi-profile).
    Route::get('/profil', [ProfilController::class, 'edit'])->name('pasien.profil');

    // Lengkapi Profil (langkah setelah login Google): nomor WA wajib,
    // QR dibuat otomatis setelah data pertama tersimpan.
    Route::put('/profil', [ProfilController::class, 'update'])->name('pasien.profil.simpan');

    // Tambah data diri lain untuk akun yang sama (keluarga) — dapat no_rm & QR sendiri.
    Route::get('/profil/tambah', [ProfilController::class, 'tambah'])->name('pasien.profil.tambah');
    Route::post('/profil/tambah', [ProfilController::class, 'simpanBaru'])->name('pasien.profil.tambah.simpan');

    // Ubah satu data diri, dan pindahkan data diri yang sedang dipakai.
    Route::get('/profil/{pasien}/ubah', [ProfilController::class, 'ubah'])->name('pasien.profil.ubah');
    Route::put('/profil/{pasien}', [ProfilController::class, 'perbarui'])->name('pasien.profil.perbarui');
    Route::post('/profil/{pasien}/pakai', [ProfilController::class, 'aktifkan'])->name('pasien.profil.pakai');

    // Butuh profil lengkap (middleware `profil`).
    Route::get('/kartu-qr', [KartuQrController::class, 'tampil'])
        ->middleware('profil')
        ->name('pasien.qr');

    // Chatbot: dijawab model lewat 9Router; kalau gateway mati, jatuh ke jawaban FAQ
    // dari basis pengetahuan. Rancangan: docs/SPEC-CHATBOT.md + docs/SPEC-BOOKING-CHATBOT.md
    Route::get('/chat', [ChatController::class, 'index'])
        ->middleware('profil')
        ->name('pasien.chat');
    Route::post('/chat/kirim', [ChatController::class, 'kirim'])
        ->middleware(['profil', 'throttle:chatbot'])
        ->name('pasien.chat.kirim');
    // Jalur streaming (SSE) yang dipakai halaman chat lewat fetch.
    Route::post('/chat/alir', [ChatController::class, 'alir'])
        ->middleware(['profil', 'throttle:chatbot'])
        ->name('pasien.chat.alir');
    // Catat pemakaian STT/TTS chatbot (tabel speech_logs).
    Route::post('/chat/suara', [ChatController::class, 'catatSuara'])
        ->middleware(['profil', 'throttle:120,1'])
        ->name('pasien.chat.suara');
    // TTS native jawaban chatbot (audio dari 9Router; gagal → fallback browser).
    Route::post('/chat/suara-tts', [ChatController::class, 'suaraTts'])
        ->middleware(['profil', 'throttle:30,1'])
        ->name('pasien.chat.tts');
    // STT native suara pasien (transkripsi 9Router; gagal → fallback browser).
    Route::post('/chat/dengar', [ChatController::class, 'dengar'])
        ->middleware(['profil', 'throttle:20,1'])
        ->name('pasien.chat.dengar');
    // Tutup percakapan sesi ini dan mulai layar kosong (riwayat tetap tersimpan).
    Route::post('/chat/baru', [ChatController::class, 'baru'])
        ->middleware('profil')
        ->name('pasien.chat.baru');

    // Kunjungan pasien: hanya data diri yang sedang aktif dipakai akun ini.
    Route::get('/antrean-saya', [KunjunganController::class, 'antrean'])
        ->middleware('profil')
        ->name('pasien.antrean');
    // Data ringkas untuk polling status antrean di halaman /antrean-saya.
    Route::get('/antrean-saya/data', [KunjunganController::class, 'antreanData'])
        ->middleware('profil')
        ->name('pasien.antrean.data');
    Route::get('/riwayat-kunjungan', [KunjunganController::class, 'riwayat'])
        ->middleware('profil')
        ->name('pasien.riwayat');
    Route::get('/resep-saya', [KunjunganController::class, 'resep'])
        ->middleware('profil')
        ->name('pasien.resep');
    Route::get('/tagihan-saya', [KunjunganController::class, 'tagihan'])
        ->middleware('profil')
        ->name('pasien.tagihan');

    // Janji temu mandiri. Booking hanya untuk data diri terverifikasi (gerbang di
    // BookingService), dan slot selalu dihitung backend.
    Route::get('/janji-temu', [JanjiTemuController::class, 'index'])
        ->middleware('profil')
        ->name('pasien.janji.index');
    Route::post('/janji-temu', [JanjiTemuController::class, 'simpan'])
        ->middleware('profil')
        ->name('pasien.janji.simpan');
    Route::get('/janji-saya', [JanjiTemuController::class, 'saya'])
        ->middleware('profil')
        ->name('pasien.janji.saya');
    Route::post('/janji-saya/{visit}/batal', [JanjiTemuController::class, 'batal'])
        ->middleware('profil')
        ->name('pasien.janji.batal');
});
