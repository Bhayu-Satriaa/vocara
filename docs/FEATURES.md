# Fitur per Role dan Alur Utama

Sumber: dokumen konteks kelompok (versi panjang AGENTS.md). Isi di sini adalah
rincian fitur; aturan umum dan konvensi kode ada di `AGENTS.md`.

## Admin

- Manajemen akun semua role.
- Data master: poli, dokter, jadwal, tarif, ICD-10.
- Dashboard statistik: kunjungan, penyakit terbanyak. (Statistik pendapatan belum dibuat.)
- Pembayaran: ubah (toggle) status pembayaran kunjungan — **lunas** / **belum lunas** —
  dan metode — **transfer** / **cash** — lalu cetak kwitansi. Tidak ada payment
  gateway, verifikasi otomatis, atau pembayaran online. Setiap perubahan status dicatat
  di log aktivitas (siapa, kapan, dari apa ke apa).
- Laporan dan ekspor PDF/Excel.
- Log aktivitas, termasuk scan QR dan akses rekam medis.
- AI: kelola basis pengetahuan chatbot, lihat riwayat percakapan, atur pengaturan suara.

## Petugas pendaftaran

- Scan QR pasien untuk check-in: data muncul, kunjungan masuk antrean.
- Verifikasi identitas pasien secara online: cocokkan KTP, ubah status ke terverifikasi.
- Daftarkan pasien walk-in (QR dibuat otomatis, bisa dicetak atau dikirim).
- Pencarian manual pasien sebagai cadangan kalau QR hilang.
- Kelola antrean; konfirmasi booking online.
- Pembayaran dan kwitansi **sementara** ditangani admin, bukan petugas.
- AI: panggilan antrean lewat suara (text-to-speech).

## Dokter

- Daftar pasien hari ini; scan QR untuk membuka rekam medis.
- Riwayat rekam medis; input pemeriksaan format SOAP + tanda vital.
- Diagnosis memakai ICD-10.
- Resep elektronik berupa teks bebas: nama obat, dosis, aturan pakai — tidak memilih
  dari data master obat.
- AI: dikte catatan SOAP (speech-to-text); ringkasan keluhan awal dari chatbot sebelum pasien
  masuk.

## Apoteker

- Daftar resep masuk berisi obat dari resep dokter (teks); apoteker menyiapkan lalu
  menyerahkan obat untuk pasien tersebut.
- Status resep: menunggu, disiapkan, selesai.
- Scan QR pasien saat penyerahan obat.
- Cetak etiket.
- **Tanpa manajemen stok** (sementara): tidak ada pencatatan stok masuk, keluar,
  kedaluwarsa, atau stok minimum. Konsekuensinya apoteker tidak dapat peringatan kalau
  obat sebenarnya sudah habis.

## Pasien

- Login Google, lengkapi profil (nomor WA, tanggal lahir, alamat, dll.).
- **Multi-profile**: halaman Profil menampilkan kartu semua data diri milik akun (diri
  sendiri dan keluarga) plus tombol **Tambah data diri**. Tiap data diri punya nomor
  rekam medis dan QR sendiri; pasien memilih mana yang **dipakai** (`patients.is_utama`)
  untuk kartu QR. Data diri pertama otomatis jadi yang dipakai. Data diri dibuat
  sendiri oleh pasien (tanpa persetujuan admin) dan dibatasi **10 per akun**.
- QR pribadi dengan status *belum terverifikasi* atau *terverifikasi*; unduh/simpan QR.
- **Janji temu mandiri** di `/janji-temu` (pilih data diri → dokter → tanggal → jam kosong)
  dan `/janji-saya` (daftar + batal). Hanya untuk data diri yang sudah **terverifikasi**
  petugas; slot dihitung backend dari jadwal dokter.
- Lihat antrean, riwayat kunjungan/resep/tagihan, jadwal praktik.
  Tagihan menampilkan status **lunas** / **belum lunas** beserta metode
  **transfer** / **cash** — hanya dilihat, tidak bisa diubah pasien.
- AI chatbot: FAQ klinik dan bantu buat janji temu (tidak memilihkan poli berdasarkan keluhan).
- AI speech: bicara ke chatbot (STT) dan jawaban dibacakan (TTS).

## Lintas role

- Notifikasi: pengingat jadwal, resep siap.
- Kontrol akses berbasis role; ubah status pembayaran hanya untuk admin.

## Bagian AI

Dua jalur yang sudah diputuskan sebagai fitur wajib:

- **Chatbot** — dipakai pasien (FAQ klinik & bantu buat janji temu; dilarang memilihkan poli berdasarkan keluhan); admin
  mengelola basis pengetahuan dan melihat riwayat percakapan; dokter bisa melihat
  ringkasan keluhan awal sebelum pasien masuk.
- **Speech** — text-to-speech untuk panggilan antrean (petugas) dan pembacaan jawaban
  chatbot (pasien); speech-to-text untuk dikte catatan SOAP (dokter) dan bicara ke
  chatbot (pasien).
- **Aturan wajib:** chatbot bukan pengganti dokter — disclaimer harus tampil pada
  informasi/FAQ dan janji temu, serta dilarang membantu memilih poli berdasarkan keluhan; keputusan medis tetap di tangan dokter.
- **Sudah diputuskan** (rincian + alasan di `docs/DECISIONS.md`):
  - **Suara** = Gemini Live API native audio (speech-to-speech) sebagai jalur utama;
    cadangan bebas kuota = TTS/STT bawaan browser, dan Groq Whisper untuk dikte.
  - **Otak chatbot (teks)** = model dari 9Router lokal ([OI]-compatible), atau
    Command Code Provider API.
  - **Demo memakai data sintetis** — keluhan pasien nyata tidak dikirim ke penyedia AI.

## Bagian QR

- QR dimiliki **pasien**, dibuat **otomatis saat pasien terdaftar** — bukan setelah
  pemeriksaan pertama.
- Isi QR hanya **token acak (UUID)** dari `patients.qr_token`. **Jangan** memasukkan
  data identitas atau data medis ke dalam QR.
- QR punya status *belum terverifikasi* → *terverifikasi* setelah petugas
  mencocokkan **nama, tanggal lahir, dan alamat** dengan KTP.
- Hasil scan hanya bisa diproses pengguna yang sudah login dengan role berwenang;
  setiap scan dicatat di `qr_scan_logs`.
- Dipakai di beberapa titik: check-in petugas, buka rekam medis (dokter), serah obat
  (apoteker).
- Pasien walk-in: petugas yang mendaftarkan, `patients.user_id` boleh kosong, QR tetap
  dibuat otomatis.

## Alur login dan registrasi pasien

1. Klik **Masuk dengan Google**; akun dengan role `pasien` dibuat otomatis bila belum ada.
2. Diarahkan ke halaman **Lengkapi Profil** (middleware memblokir fitur booking dan QR
   sampai nomor WA terisi). Data diri pertama ini otomatis jadi profil yang dipakai;
   data diri keluarga bisa ditambahkan kapan saja dari halaman Profil.
3. QR dibuat otomatis dengan status `belum`; nomor rekam medis **belum** terbit.
4. Saat pertama datang, petugas scan QR dan mencocokkan KTP: status menjadi
   `terverifikasi` dan **nomor rekam medis terbit**.
5. Setelah terverifikasi, pasien bisa membuat janji temu online sendiri.

## Alur status kunjungan

`booking → menunggu → diperiksa → farmasi → pembayaran → selesai`

atau `batal`. Disimpan di `visits.status`.

Tahap `pembayaran` tetap ada, tetapi perpindahannya ditentukan oleh **status pembayaran
yang di-toggle admin**: kunjungan menjadi `selesai` setelah admin menandai pembayaran
`lunas`. Tidak ada verifikasi otomatis atau payment gateway.

## Tambahan redesign (Des 2026)

- **Admin:** pencarian global topbar (`/dashboard/cari`) untuk pasien (nama, No. RM, No. WA) dan akun staf; tombol aktif/nonaktif akun staf di daftar akun.
- **Petugas:** halaman konfirmasi booking online dengan tampilan kalender mingguan (default) dan daftar, filter poli, tombol konfirmasi/tolak; halaman panggil antrean dengan TTS Web Speech API dan pengaturan suara; halaman antrean dipisah dari tab booking.
- **Apoteker:** halaman Cetak etiket (pilih resep, pratinjau etiket, tombol cetak). Tidak ada fitur stok obat — apoteker hanya menerima catatan resep dari dokter.
- **Pasien:** modal Tambah data diri di halaman Profil dan modal Ajukan pembatalan di halaman Janji temu saya.
