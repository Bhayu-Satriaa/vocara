# Memori Sesi & Status Proyek (Terakhir Diperbarui: 13 Nov 2026)

Dokumen ini adalah **ringkasan status dan memori konteks cepat** untuk agent/AI atau developer di sesi baru. Baca dokumen ini untuk langsung memahami status terakhir tanpa perlu memindai ulang seluruh proyek dari nol.

---

## 1. Status Git & Branch
- **Branch Aktif**: `jian/chat-per-sesi`
- **Sinkronisasi Terakhir**:
  - `origin/main` terbaru (commit `d83ac58` PR #15) sudah di-pull dan di-merge bersih (*clean merge*) ke branch ini tanpa konflik.
  - Branch lokal memuat seluruh fitur terbaru: Dashboard Analitik Admin, CRUD Jadwal Dokter, Data Pasien Admin, Pemindai Kamera Live QR Pasien, dan Chatbot AI.
- **Kesehatan Test Suite**:
  - `php artisan test`: **105 tests passed, 446 assertions** (100% hijau). Baseline tidak boleh turun.

---

## 2. Status Modul & Temuan Penting

### A. Chatbot AI (Teks)
- **Komponen**: `app/Services/AsistenChat.php`, `app/Services/ChatbotService.php`, `app/Http/Controllers/Pasien/ChatController.php`, `resources/views/pasien/chat.blade.php`.
- **Kondisi Terkini**:
  - Fitur per sesi chat, pembersihan jawaban, dan streaming SSE sudah selesai.
  - **Status Gateway AI**: Model upstream (`cmc/MiniMaxAI/MiniMax-M3` & `cmc/zai-org/GLM-5.2-Fast` via 9Router port 20128) saat ini mengalami **503 / insufficient credits**.
  - **Sistem Fallback**: Bekerja normal! Ketika gateway AI offline/kehabisan kredit, chatbot secara otomatis fallback ke pencarian basis pengetahuan lokal (FAQ klinik) dari tabel `chatbot_knowledge`.
  - **Keputusan User**: Kode chatbot di-hold (tidak perlu diubah-ubah sekarang).

### B. AI Speech (Job Utama Jian - Fitur Wajib PBL) — SELESAI (21 Des 2026)
- **Kondisi**: TTS + STT chatbot pasien sudah jalan (Web Speech API browser-native: `speechSynthesis` untuk 🔊 baca jawaban, `webkitSpeechRecognition`/`SpeechRecognition` untuk 🎤 input suara; input suara → jawaban otomatis dibacakan). Tombol 🔊 ada di tiap gelembung bot (termasuk riwayat lama). Mic butuh localhost/HTTPS + izin browser.
- **Log**: setiap STT/TTS dicatat ke `speech_logs` lewat `POST /chat/suara` (`ChatController::catatSuara`, konteks `chatbot`).
- **Tipe input**: `chat_messages.tipe_input` = `suara` untuk pesan dari mic; `dibacakan_tts` belum diisi (belum dipakai).
- **Anti-spam**: rate limiter `chatbot` (per pasien, `AppServiceProvider`) — bawaan 6 pesan/menit & 60 pesan/hari, atur lewat `CHAT_BATAS_PER_MENIT` / `CHAT_BATAS_PER_HARI`. Lewat batas → 429 JSON `{pesan}` (ditampilkan di gelembung bot) atau error form.
- **TTS Panggilan Antrean Petugas**: sudah ada di `resources/views/petugas/antrean/index.blade.php` (`suarakanTeks()`), tetap jalan.

### C. Modul Petugas & Antrean (Job Nabil)
- **Status Pekerjaan Nabil**:
  - Nabil sudah menyelesaikan Tugas 1, 2, dan 3 di `PETUGAS_PENDAFTARAN.md` (commit `e382bc3`):
    - Pendaftaran pasien walk-in (`/dashboard/pasien/baru`).
    - Scan QR token & form check-in kunjungan (`/dashboard/scan`).
    - Verifikasi identitas KTP fisik (`/dashboard/scan/{pasien}`).
  - **Yang BELUM dikerjakan Nabil (Tugas 4 & 5)**:
    - Halaman tabel Antrean Hari Ini (`/dashboard/antrean`) beserta filter poli/dokter dan aksi status.
    - Konfirmasi booking online.
    - Tombol "Panggil Antrean" (tempat integrasi TTS suara kita).
    - Link menu "Antrean" di sidebar dan kartu antrean di dashboard petugas.
- **Status Saat Ini**: **ON HOLD**, user sedang berdiskusi dengan Nabil terkait penyelesaian tugas 4 ini sebelum kita menyambungkan TTS suara panggilan antrean.

---

## 3. Akun Demo & Uji Coba (Password Semua: `password`)
| Role | Email | Wilayah Akses |
|---|---|---|
| **Admin** | `admin@klinik.test` | `/dashboard/admin` (analitik, jadwal dokter, akun staf, data pasien) |
| **Petugas** | `petugas@klinik.test` | `/dashboard/petugas` (scan QR kamera live, daftar walk-in) |
| **Dokter** | `dokter.ayu@klinik.test` | `/dashboard` (pemeriksaan SOAP - belum dibuat) |
| **Apoteker** | `apoteker@klinik.test` | `/dashboard` (farmasi/resep - belum dibuat) |
| **Pasien** | Login via Google di `/auth/google` | `/chat` (chatbot AI), `/kartu-qr`, `/profil` (multi-profil) |

---

## 4. Perintah Operasional
```bash
# Cek kesehatan kode
php artisan test

# Kompilasi frontend (Tailwind CSS 4 via Vite)
npm run build

# Menjalankan server lokal (PHP 8.5 Laragon)
php artisan serve --port=8000

# Pastikan MySQL Laragon aktif di port 3306 (database: klinik_db)
```
