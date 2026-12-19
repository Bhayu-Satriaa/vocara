# Plan — Pendaftaran Diri & Booking Mandiri

Rencana kerja untuk dua perubahan besar di wilayah pasien. Disetujui Ridwan
16 Des 2026. Ikuti urutan PR di bawah; jangan lompat.

## Keputusan yang mengikat rencana ini

1. **Nomor rekam medis terbit saat kunjungan pertama**, bukan saat data diri
   dibuat. `patients.no_rm` jadi nullable dan diisi petugas saat verifikasi /
   check-in pertama. Pembeda antar data diri sekarang **`patients.id`**, bukan
   `no_rm` (mengganti keputusan 27 Okt 2026).
2. **Data diri dibuat pasien sendiri, tanpa persetujuan admin.** Tabel
   `patient_profile_requests` dan menu `/dashboard/persetujuan-profil` dihapus.
   Data pengajuan yang masih `menunggu` disalin jadi data diri aktif sebelum
   tabelnya di-drop.
3. **Maksimal 10 data diri per akun**, dijaga aplikasi (bukan constraint DB).
4. **Booking online hanya untuk data diri `verification_status = 'terverifikasi'`.**
   Pasien baru wajib datang ke klinik (walk-in) lebih dulu; verifikasi KTP oleh
   petugas sekaligus menerbitkan nomor rekam medis.

Alur baru:

```
login Google → isi data diri (langsung aktif, tanpa admin)
   → datang ke klinik: petugas scan QR → cocokkan KTP → status terverifikasi
     + nomor rekam medis terbit + check-in antrean
   → setelah itu boleh booking online (form janji temu / chatbot)
```

## PR 1 — Skema & pendaftaran diri

- Migrasi `2026_12_16_1000027_pendaftaran_diri_pasien.php`:
  - `patients.no_rm` → nullable (UNIQUE tetap; MySQL izinkan banyak NULL).
  - Salin `patient_profile_requests` berstatus `menunggu` ke `patients`
    (tanpa `no_rm`, `qr_token` baru, status verifikasi `belum`).
  - Drop tabel `patient_profile_requests`.
- `app/Models/Patient.php`: hapus pembuatan `no_rm` di `booted()`; tambah
  `MAKS_DATA_DIRI = 10` dan `pastikanNomorRekamMedis()`.
- `app/Http/Controllers/Pasien/ProfilController.php`: data diri langsung
  `Patient::create()`; tolak data diri ke-11.
- Hapus: `Admin/PersetujuanProfilController`, `resources/views/admin/persetujuan-profil.blade.php`,
  model `PatientProfileRequest`, route `/dashboard/persetujuan-profil`, menu sidebar admin,
  relasi `User::profileRequests()`.
- View pasien: nomor RM kosong ditampilkan "belum terbit".
- Walk-in petugas langsung dapat nomor RM (pendaftaran itu memang kunjungan).
- Test: `PersetujuanProfilTest` dihapus; `MultiprofilPasienTest` disesuaikan;
  tambah test batas 10 data diri.

## PR 2 — Verifikasi jadi syarat booking

- `BookingService::buat()` menolak data diri yang belum terverifikasi. Satu
  gerbang ini menutup jalur web, chatbot, dan suara sekaligus.
- `pastikanNomorRekamMedis()` dipanggil di verifikasi/check-in petugas dan
  konfirmasi antrean.
- Test: booking ditolak sebelum verifikasi, boleh sesudahnya, RM tidak berubah
  kalau verifikasi diulang.

## PR 3 — Form janji temu mandiri

- `GET/POST /janji-temu`, `GET /janji-saya`, `POST /janji-saya/{visit}/batal`
  di `routes/pasien.php` (semua di balik `middleware('profil')`).
- `app/Http/Controllers/Pasien/JanjiTemuController.php` + 2 view.
- Pilihan jam dihitung `BookingService::slotTersedia()`; pembuatan lewat
  `BookingService::buat(..., sumber: 'online')` — tidak ada jalur booking kedua.
- Data diri belum terverifikasi: tampilkan instruksi verifikasi, form dinonaktifkan.
- Otorisasi: data diri dan janji milik akun yang login (403 kalau bukan).
- Test `JanjiTemuPasienTest`.

## PR 4 — Dokumen

`AGENTS.md`, `docs/DECISIONS.md`, `docs/DATABASE.md`, `docs/FEATURES.md`,
`docs/DAFTAR-FITUR.md`, `docs/ROADMAP.md`.

## Risiko

- `AGENTS.md` dan `docs/` adalah file shared → butuh persetujuan Jian.
- Migrasi menghapus tabel `patient_profile_requests`; baris pending disalin dulu,
  tapi baris `ditolak`/`disetujui` ikut hilang sebagai riwayat.
- Kartu QR pasien baru tidak memuat nomor RM sampai kunjungan pertama.
- `PersetujuanProfilTest` hilang → ganti dengan test baru supaya jumlah test tidak
  turun di bawah baseline `main` (aturan `BRANCHING.md`).
- Chatbot ikut terkena gerbang verifikasi; bot tidak lagi bisa membuat janji untuk
  pasien yang belum terverifikasi.
