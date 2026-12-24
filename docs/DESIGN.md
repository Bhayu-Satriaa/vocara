# DESIGN.md — Pedoman Tampilan Vocara

Sumber kebenaran visual: file Figma **Vocara — Sistem Informasi Klinik Kesehatan**
(`figma.com/design/C4WHvUJbvoLw78hLl4uyZV`, koleksi variabel `Vocara · Token`).
Dokumen ini merangkum token, komponen, dan pola layar dari desain Figma supaya
implementasi Tailwind/Blade tetap konsisten. Aturan fitur & keamanan tetap di
`AGENTS.md` — dokumen ini **hanya soal tampilan**.

## Di mana semuanya

| File / kanal | Isi |
|---|---|
| `resources/views/layouts/app.blade.php` | Kerangka semua halaman: sidebar, topbar, flash message, `@yield('isi')` |
| `resources/css/app.css` | Token warna (`@theme`) + aturan sidebar mengecil & tooltip |
| `resources/js/app.js` | Tombol toggle sidebar |
| `resources/views/dashboard/petugas.blade.php` | Contoh halaman web yang mengikuti pedoman |
| Figma `Vocara · Dashboard Admin` (page `0:1`) | 24 frame: `00 · Design Tokens`, 9 halaman, 11 modal, 3 varian (01a Detail Pasien, 01b Sidebar Tercolapse, 01c Detail Profil) |
| Figma `Vocara · Dashboard Petugas` (page `43:217`) | 14 frame desktop petugas |
| Figma `Vocara · Dashboard Dokter` (page `117:960`) | 7 frame desktop dokter |
| Figma `Vocara · Dashboard Pasien` (page `134:997`) | 8 frame desktop pasien |
| Figma `Vocara · Dashboard Apoteker` (page `139:997`) | 8 frame desktop apoteker |
| Figma `Vocara · Halaman Login` (page `149:1026`) | 9 frame: 3 Login Staf desktop (normal/error/toast), 3 Daftar Pasien desktop (normal/error/toast), 3 mobile (Login Staf, Daftar Pasien, Daftar Pasien error) |
| Figma `Vocara · Admin · Mobile` (page `157:1026`) | 23 frame mobile 390 |
| Figma `Vocara · Dokter · Mobile` (page `197:1128`) | 9 frame mobile 390 |
| Figma `Vocara · Pasien · Mobile` (page `202:1662`) | 10 frame mobile 390 |
| Figma `Vocara · Apoteker · Mobile` (page `204:1676`) | 10 frame mobile 390 |
| Figma `Vocara · Petugas · Mobile` (page `213:1128`) | 16 frame mobile 390 |

Halaman web baru cukup `@extends('layouts.app')` + `@section('judul')` + `@section('isi')`.
Tailwind 4 lewat Vite: `npm run dev` saat mengembangkan, `npm run build` sebelum demo
(tanpa `public/build/manifest.json` semua halaman `@vite` error).

## Warna (token Figma `Vocara · Token`)

Pakai **token** (class Tailwind / variabel CSS), jangan hex lepas. Token didefinisikan di
`resources/css/app.css` → `@theme` (token yang belum ada di `@theme` wajib ditambah dulu
sebelum dipakai di view).

| Token | Hex | Pakai untuk |
|---|---|---|
| `canvas` | `#F5F7FA` | Latar halaman / root frame |
| `surface` | `#FFFFFF` | Kartu, panel konten, sidebar mobile, sheet modal, topbar |
| `line` | `#E6EAF1` | Garis tepi kartu, input, pemisah kuat |
| `line-soft` | `#EEF1F6` | Pemisah antar baris tabel / daftar |
| `ink` | `#0F172A` | Judul & teks utama |
| `muted` | `#64748B` | Teks sekunder, subtitle, meta |
| `faint` | `#94A3B8` | Placeholder, label kecil, ikon chevron, teks disabled |
| `primary` | `#1D4ED8` | Tombol utama, link, latar sidebar desktop, teks nav aktif |
| `primary-hover` | `#1E40AF` | Hover tombol utama |
| `primary-soft` | `#E8EEFB` | Avatar inisial, pill kode (`RM-…`, `RSP-…`), chip/tab aktif, latar ikon bulat |
| `primary-light` | `#3B82F6` | Ujung gradien KPI/statistik (`#1D4ED8 → #3B82F6`, 135°) |
| `accent` | `#2563EB` | Aksen sekunder (link, chip) |
| `accent-soft` | `#E7EEFB` | Latar aksen lembut (pill info) |
| `amber-ink` / `amber-soft` | `#D97706` / `#FCF3DA` | Status menunggu / menipis / perlu konfirmasi; kartu peringatan alergi |
| `green-ink` / `green-soft` | `#16A34A` / `#E4F4EA` | Status selesai / terverifikasi / terkonfirmasi / aman / aktif |
| `indigo-ink` / `indigo-soft` | `#4F46E5` / `#ECECFB` | Pill poli/kategori (mis. Poli Anak), penanda info netral |
| `slate-50` | `#F8FAFC` | Latar input, tile rekap analitik, kartu-dalam-kartu, header tabel |
| `slate-100` | `#F1F5F9` | Tombol ikon tutup (`×`), hover sekunder, bubble bot, notifikasi toast |
| `chart-grid` | `#E6E6E6` | Garis bantu (gridline) chart |
| `chart-tick` | `#666666` | Label sumbu chart |
| `danger` | `#DC2626` | Tombol destruktif (Batalkan / Tolak / Hapus), tanda `*` wajib, teks error |
| `danger-soft` | `#FEE2E2` | Latar pill status batal / habis, alert bahaya |

**Gradien KPI / statistik** (kartu angka utama): `linear-gradient(135deg, #1D4ED8, #3B82F6)`
dengan teks putih — label 92% putih, angka 100%, satuan 85%, keterangan 78%.
**Area chart** analitik: isi `rgba(29,78,216,.12)`, garis `#1D4ED8` 2px; bar horizontal radius 6.

**Pemetaan status → pill** (semua pill: `rounded-full` / radius 6–8, teks 11.5 SemiBold):

| Status | Latar / teks |
|---|---|
| Menunggu, Menunggu verifikasi, Stok menipis, Perlu konfirmasi | `amber-soft` / `amber-ink` |
| Sedang diperiksa, Diperiksa, Disiapkan, Booking aktif | `primary-soft` / `primary` |
| Selesai, Terverifikasi, Terkonfirmasi, Aman, Aktif | `green-soft` / `green-ink` |
| Batal, Habis, Ditolak | `danger-soft` / `danger` |
| Netral (belum ada label) | `slate-100` / `ink` |

## Tipografi

Dua keluarga font utama, ditambah font angka:

- **Instrument Sans** — semua halaman desktop (judul, isi, tabel, navigasi).
- **Inter** — kerangka admin desktop versi `V2/…` (sidebar, topbar, KPI, tabel padat)
  dan **seluruh layar mobile 390**.
- **JetBrains Mono** — angka/nomor lewat `font-mono`: jam, nomor antrean, nomor rekam
  medis, token QR, statistik layar ruang tunggu.

Skala Instrument Sans (desktop):

| Gaya | Ukuran / weight / tinggi baris / tracking | Pakai untuk |
|---|---|---|
| `H1/Desktop` | 30 Bold · 120% · −2.5% | Judul halaman desktop |
| `H1/Mobile` | 24 Bold · 130% · −2.5% | Judul halaman mobile besar |
| `H2/Card` | 18 Bold · 130% · −1.5% | Judul kartu utama |
| `H3/Subcard` | 16 Bold · 130% · −1% | Subjudul kartu / nama pasien besar |
| `Display/KPI` | 52 Bold · 85% · −3% | Angka KPI besar (desktop) |
| `Number/Stat` | 24 Bold · 120% · −1.5% | Angka statistik ringkas |
| `Body/Large` | 15 Bold · 140% · −1% | Judul kecil / baris utama |
| `Body/Base` / `Body/Base Semibold` | 15 Medium/Bold · 150% · −1% | Isi & isi tebal |
| `Body/Medium` | 14 SemiBold · 150% · −1% | Label tombol, isi kartu |
| `Body/Small` | 14 Medium · 150% · −1% | Isi sekunder |
| `Caption` / `Caption Semibold` | 13.5 Medium/SemiBold · 140% | Keterangan, meta |
| `Label/Section` | 12.5 SemiBold · 130% | Label section / field |
| `Micro` | 13 Medium · 140% | Teks kecil padat |
| `Nav/Default` / `Nav/Active` | 14.5 SemiBold / Bold · 140% · −1% | Item navigasi desktop |
| `Chart/Tick` | 12.5 Medium · 130% | Label sumbu chart |
| `Table/Header` | 11 SemiBold · 130% | Header kolom tabel (sentence case, tanpa tracking) |
| `Badge` | 11.5 SemiBold · 140% | Teks pill / badge |

Skala Inter (`V2/…` + mobile):

| Gaya | Ukuran / weight / tinggi baris / tracking | Pakai untuk |
|---|---|---|
| `V2/H1` | 30 Bold · 120% · −2.5% | Judul halaman admin desktop |
| `V2/Title` | 18 SemiBold · 140% · −1% | Judul halaman mobile, judul modal |
| `V2/Title Small` | 16 SemiBold · 140% · −0.5% | Nama pasien / subjudul |
| `V2/Body` | 14 Regular · 150% · −0.5% | Isi |
| `V2/Body Semi` | 14 SemiBold · 150% · −0.2% | Isi tebal, nama |
| `V2/Caption` | 13 Regular · 145% | Keterangan, subtitle halaman mobile |
| `V2/Caption Semi` | 12.5 SemiBold · 140% | Meta tebal, label lapangan |
| `V2/Button` / `V2/Button Small` | 13 / 12 SemiBold · 130% | Tombol desktop / compact |
| `V2/Label` | 11 SemiBold · 130% | Label kecil, header kecil |
| `V2/Badge` | 12 SemiBold · 130% | Badge angka / pill |
| `V2/KPI Label` | 14 SemiBold · 140% · −0.2% | Label kartu KPI gradien |
| `V2/KPI Number` | 34 Bold · 110% · −2% | Angka kartu KPI |
| `V2/KPI Unit` / `V2/KPI Note` | 13 SemiBold / 12 Regular | Satuan & keterangan KPI |
| `V2/Brand` / `V2/Brand Sub` | 18 Bold / 11.5 Regular | Nama aplikasi & subjudul sidebar |
| `V2/Nav Group` | 12 Medium · 140% | Label grup navigasi (putih 72%) |
| `V2/Nav Item` / `V2/Nav Active` | 14.5 Medium / SemiBold · 140% · −0.3% | Item navigasi |
| `V2/Nav Badge` | 11 SemiBold · 130% | Badge angka di item navigasi |
| `V2/Stat` | 24 Bold · 120% · −1.5% | Angka ringkas kartu mobile |
| `V2/Chart Tick` | 11.5 Medium · 130% | Label sumbu chart admin |
| `V2/Table Head` | 12 SemiBold · 130% | Header kolom tabel admin |

Aturan umum: **tanpa letter-spacing positif**; tracking hanya negatif tipis seperti tabel
di atas. Nomor RM, token QR, nomor antrean, jam, nominal: `font-mono` di web. Tanda wajib
`*` pada label field selalu `danger` (hanya karakter `*`-nya yang merah, label tetap `ink`).

## Layout

### Desktop 1440

- **Sidebar kiri 240px** `bg-primary` (#1D4ED8), penuh setinggi layar. Isinya: blok brand
  (logo kotak putih + `Vocara` + `Sistem Klinik Kesehatan`), label grup (`V2/Nav Group`,
  putih 72%), item navigasi tinggi 40px radius 12 dengan ikon 18px stroke.
  **Item aktif = kotak putih (`surface`) radius 10 dengan teks & ikon `primary`**
  (`V2/Nav Active`); item lain teks putih 90%.
- **Sidebar mengecil (rail 76px)**: padding-inline 12px, hanya logo (nama & grup
  disembunyikan), item 52×40 padding-inline 17px, label grup & garis pemisah hilang;
  di web label muncul sebagai tooltip. Aturan collapse ada di `resources/css/app.css`.
- **Panel konten** mulai di x=240, lebar 1200, latar `surface` penuh (tanpa radius/bingkai
  biru), padding 28 (atas) 36 (kanan) 32 (bawah) 36 (kiri), jarak antar-section 22px →
  lebar isi 1128px.
- **Topbar** di dalam panel: baris judul/aksi + pemisah 1px `line`; header halaman = judul
  (`V2/H1` / `H1/Desktop`) + subjudul `Caption muted`, aksi utama di kanan (satu tombol
  `primary` per halaman).
- **Baris KPI**: maksimal 5 kartu gradien; 5 kartu = 5×216 + 4×12, 4 kartu = 4×273 + 3×12
  (selalu total 1128).
- **Kartu analitik**: kartu putih radius 14 border `line` + shadow kartu; header memuat
  judul + select bulan (`h34`, radius 8, putih, border `line`); tile rekap di mobile
  memakai `slate-50` radius 10 (bukan gradien).
- **Tabel**: kartu putih radius 16 border `line` padding 24; baris header `h40` latar
  `slate-50` radius 8 (`V2/Table Head` / `Table/Header`, `faint`), baris data 56–64px
  dipisah garis 1px `line-soft`; kolom aksi di kanan (tombol outline / ikon chevron).
  Footer: caption `Menampilkan 1–N dari M` di kiri, tombol paginasi 32×32 outline (`‹` ›)
  mengapit teks `1 dari N`.
- **Grid responsif web**: ≤1080px padding `px-6` & 1 kolom; ≤820px sidebar jadi drawer mobile;
  ≤640px judul dan tombol aksi menumpuk.

### Mobile 390

Semua layar mobile memakai frame 390px; modal & sidebar memakai kanvas 390×844.

- **Topbar 64px** `surface`: kiri tombol menu 36×36 (ikon hamburger 20), kanan chip profil
  74×48 radius 12 berisi avatar bulat 36 (`primary-soft`, inisial `primary` 11.5 SemiBold)
  + chevron 16 `faint`. Di bawah topbar ada garis 1px `line`.
- **Konten**: padding atas 28, kanan 16, kiri 16, bawah 56; jarak antar-section 16px.
  Header halaman: judul 18 SemiBold (Inter 140%) `ink` + subjudul 13 Regular (145%) `muted`.
- **Kartu**: putih radius 14, border 1px `line`, shadow kartu, padding 16, jarak dalam 10.
  Kartu-dalam-kartu (item daftar): radius 12 border `line` padding 12, latar `surface`
  (atau `slate-50` untuk baris info di dalam kartu putih).
- **Kartu statistik**: grid 2×2 (kartu ke-5 lebar penuh), gradien KPI, radius 14, padding 12,
  label 12.5 putih 92%, nilai 20 SemiBold, satuan 11 putih 85%, catatan 11 putih 78%.
- **Tombol**: utama `primary` radius 9 tinggi 40 (aksi dalam kartu 34–36, aksi utama
  halaman/modal 44); sekunder putih border `line` tinggi sama; destruktif `danger`.
  Teks tombol 13 SemiBold putih / `ink`.
- **Form**: label 11.5 SemiBold `ink`, input tinggi 42 radius 8 latar `slate-50` border
  `line` padding 12 dengan placeholder `faint` 13.5; select pakai chevron 16; textarea
  `slate-50` radius 8; checkbox 18×18 radius 4 border `line`.
- **Chip / tab**: tinggi ±34, radius 8, padding 8–12; aktif `primary-soft` + teks `primary`;
  nonaktif putih border `line` teks `muted`. Baris chip yang kepanjangan dipecah ke dua baris.
- **Paginasi**: tombol 32×32 radius 8 putih border `line` berisi `‹` / `›` (15px) mengapit
  teks 13 `muted` `1 dari N`; teks kiri `Menampilkan 1–N dari M` (tanpa kata "antrean" agar
  muat di kartu).
- **Sheet modal (mobile)**: latar `Scrim` `rgba(15,23,42,.55)` penuh; sheet putih menempel
  bawah, radius atas 20, padding 14/24/16/16, jarak 12; handle 36×4 `slate-100`; header
  judul 18 Bold + tombol tutup 32×32 `slate-100` radius 8; ikon bulat 44 (`primary-soft`
  untuk konfirmasi, `amber-soft` untuk peringatan); footer 2 tombol tinggi 44.
- **Dialog modal (desktop)**: kartu putih radius 16 padding 24 lebar 440 (konfirmasi),
  480 (dengan textarea), 560 (form 1 kolom), 720 (form 2 kolom), scrim 55%, ikon bulat 40,
  footer kanan (`Batal` outline + aksi `primary`/`danger`).
- **Sidebar drawer mobile**: lebar 280, latar `primary`, sudut kanan 16, scrim 55%, blok
  brand + tombol tutup 36×36 (putih 14%), item 248×44; satu garis pemisah di antara grup
  menu, tanpa garis setelah item terakhir.
- **Dropdown detail profil**: panel lebar 288, radius 12, putih border `line` + shadow,
  **menempel di bawah tombol profil dengan tepi kanan sejajar tombol profil (8px di bawah),
  tanpa scrim — bukan modal**. Isi: avatar 40 inisial + nama + email, badge role di tengah
  ruang setelah blok nama, pemisah, 4 baris detail (Nama lengkap, Email, Peran, Status akun),
  pemisah, baris `Keluar` dengan ikon logout. Versi desktop identik, diposisikan di bawah
  tombol profil topbar.
- **Login / register desktop**: kartu 1040×660 (login) / 1040×800 (daftar) radius 14 putih
  border `line` shadow besar (`0 18px 50px rgba(15,23,42,.10)`), dua kolom 520px. Kolom
  kanan = **foto ruang klinik penuh** (`object-fit: cover; object-position: 80% 50%`),
  tanpa gradien maupun teks overlay; di Figma crop setara 37,9%–90,5% horizontal untuk panel
  520×660. Login/daftar mobile: kartu satu kolom, tanpa foto (`hidden lg:block`).
- **Chatbot**: gelembung user rata kanan `primary` teks putih; gelembung bot rata kiri
  `slate-100` teks `ink`; lebar teks maksimum ±240px (membungkus, tidak memanjang);
  input chat + tombol `Kirim`; disclaimer "bukan pengganti dokter" wajib tampil.
- **Kartu pasien / etiket**: kotak putih border `line` radius 10–12 padding 12; QR
  placeholder kotak putih border `line` radius 12 berisi ikon QR `ink`; etiket: `APOTEK VOCARA`
  10.5 SemiBold `muted`, `No. RSP-…` 11 `muted`, nama 12.5 SemiBold `ink`, nama obat 14 Bold
  `ink`, aturan pakai 12.5, tanggal/dokter 11 `muted`.
- **Notifikasi toast**: latar `slate-100`, radius 12, ikon 18, teks 13 `ink`, tombol tutup 16.

## Elevasi & bayangan

| Konteks | Shadow |
|---|---|
| Kartu (desktop & mobile) | `0 1px 2px rgba(16,24,40,.04)` |
| Kartu login/daftar | `0 18px 50px rgba(15,23,42,.10)` |
| Dropdown profil | shadow panel lembut `0 12px 32px rgba(15,23,42,.12)` |
| Sheet modal mobile | `0 -8px 24px rgba(15,23,42,.18)` (ke atas) |
| Dialog modal desktop | `0 12px 32px rgba(15,23,42,.22)` |

Kartu memakai border 1px `line` + shadow tipis sekaligus; kartu di dalam kartu cukup
latar `slate-50` + border `line` tanpa shadow. Tidak ada bayangan berwarna.

## Bentuk (radius)

| Radius | Pakai untuk |
|---|---|
| 6 | Pill status kecil, badge angka |
| 8 | Input, select, chip/tab, tombol ikon 32–36, kotak token |
| 9 | Tombol |
| 10 | Kartu-dalam-kartu ringan, langkah bernomor (`Alur pendaftaran`) |
| 12 | Item daftar dalam kartu, panel dropdown profil, kotak QR, chip profil mobile |
| 14 | Kartu utama desktop & mobile, kartu KPI |
| 16 | Kartu tabel desktop, dialog modal desktop |
| 20 | Sudut atas sheet modal mobile |
| 999 | Avatar bulat, pill status penuh (`rounded-full` di web) |

## Komponen (kelas siap salin di web)

**Kartu**
```
rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.04)]
```
(desktop: `p-6`, kartu tabel `rounded-[16px] p-6`.)

**Kartu KPI gradien** — `rounded-[14px] p-3 text-white
bg-[linear-gradient(135deg,#1D4ED8,#3B82F6)]`; isi: label 14 SemiBold (putih 92%),
angka 34 Bold, satuan 13 SemiBold, keterangan 12 Regular (putih 78%).

**Tombol utama** — `inline-flex h-10 items-center gap-2 rounded-[9px] bg-primary px-3.5
text-[13px] font-semibold text-white no-underline hover:bg-primary-hover`
(lebar penuh: `flex w-full justify-center`; aksi besar/ modal: `h-11`).

**Tombol sekunder** — `h-10 rounded-[9px] border border-line bg-surface px-3.5
text-[13px] font-semibold text-ink hover:bg-slate-50`.
**Tombol destruktif** — `h-10 rounded-[9px] bg-danger px-3.5 text-[13px] font-semibold text-white`.

**Chip/tab** — aktif: `rounded-lg bg-primary-soft px-3 py-2 text-[12.5px] font-semibold text-primary`;
nonaktif: `rounded-lg border border-line bg-surface px-3 py-2 text-[12.5px] font-semibold text-muted`.

**Pill status** — `rounded-full px-2.5 py-1 text-[11.5px] font-semibold` + pasangan warna
pada tabel pemetaan status di atas.

**Input** — `h-[42px] w-full rounded-[8px] border border-line bg-slate-50 px-3 text-[13.5px]
text-ink placeholder:text-faint`; label `mb-1 block text-[11.5px] font-semibold text-ink`;
error `mt-1 text-xs text-danger`.

**Tile ikon / avatar** — kotak atau lingkaran 36–44px, latar `*-soft`, warna `*-ink`,
ikon SVG stroke 1.8 (bukan filled). `Ikon/Nav/*` di Figma: grid, user, userplus, scan,
antrean, kartu, kalender, chat, laporan.

**Tabel** — header `bg-slate-50 text-[12px] font-semibold text-faint` radius 8, baris
`divide-y divide-line-soft`; paginasi `32×32` outline dengan chevron 16.

**Pemisah section** — garis 1px `line`; garis antar-grup sidebar = garis putih 12–18%.

## Pola layar per role (isi Figma)

- **Admin** — `00 · Design Tokens` (referensi token di kanvas), 9 halaman: Dashboard, Data
  Pasien, Scan QR Pasien, Hasil Scan QR, Antrean (gabungan verifikasi + antrean hari ini),
  Jadwal Dokter (kalender mingguan), Akun Staf, Pengetahuan Chatbot, Laporan & Log Aktivitas;
  11 modal: Pasien Baru, Verifikasi Data Diri, Tolak Pendaftaran, Tambah Jadwal, Tambah/Ubah
  Akun, Nonaktifkan/Aktifkan Akun, Tambah/Ubah/Hapus Pengetahuan; 3 varian: 01a Detail Pasien,
  01b Dashboard dengan sidebar tercolapse (76px), 01c Detail Profil Pengguna (dropdown).
- **Petugas**: Dashboard, Scan QR Pasien, Hasil Scan QR, Pasien Walk-in, Pasien Terdaftar,
  Kartu Pasien, Antrean, Detail Pasien, Konfirmasi Booking (kalender minggu), Panggil
  Antrean; modal Verifikasi KTP, Batalkan Kunjungan, Konfirmasi/Tolak Booking.
- **Dokter**: Dashboard, Antrean Pasien, Pemeriksaan Pasien (SOAP + diagnosis + resep),
  Modal Selesaikan Pemeriksaan, Riwayat Rekam Medis, Detail Rekam Medis, Scan QR Rekam Medis.
- **Pasien**: Dashboard, Profil, Kartu QR, Janji Temu, Janji Saya, Tanya Chatbot; modal
  Tambah Data Diri, Batalkan Janji.
- **Apoteker**: Dashboard, Daftar Resep, Scan Penyerahan Obat, Cetak Etiket;
  modal Proses Resep, Tambah Obat, Detail Obat.
- **Login** — Login Staf desktop (normal/error/toast sukses) dan Daftar Pasien desktop
  (normal/error/toast sukses); mobile: Login Staf, Daftar Pasien (normal/error).

Semua role memiliki versi mobile 390 dengan sidebar drawer + dropdown profil; pola layar
mobile mengikuti halaman desktopnya (kartu statistik gradien, daftar kartu, sheet modal).

## Navigasi per role

Menu sidebar di Figma (kelompok → item):

- **Admin** — Menu utama: Dashboard · Pendaftaran: Data pasien, Scan QR pasien, Antrean ·
  Kelola: Jadwal dokter, Akun staf, Pengetahuan chatbot, Laporan & log.
- **Petugas** — Menu utama: Dashboard · Pendaftaran: Scan QR pasien, Pasien walk-in, Antrean
  (badge 12), Konfirmasi booking · AI: Panggil antrean.
- **Dokter** — Menu utama: Dashboard · Pemeriksaan: Antrean pasien (badge 12), Scan QR rekam
  medis, Riwayat rekam medis.
- **Pasien** — Menu utama: Dashboard · Layanan: Profil, Kartu QR, Janji temu, Tanya chatbot.
- **Apoteker** — Menu utama: Dashboard · Farmasi: Daftar resep, Scan penyerahan,
  Cetak etiket.

Di web, menu dibangun di `layouts/app.blade.php` (array `$menu`). **Tautkan hanya halaman
yang route-nya sudah ada**; ikon baru ditambahkan di blok `@switch($item['ikon'])`
(gaya stroke line).

## Animasi (web)

Prinsipnya: **sederhana, sekali jalan, tidak berulang**, dan otomatis mati bila pengguna memilih `prefers-reduced-motion`.

| Yang bergerak | Durasi | Easing | Sumber |
|---|---|---|---|
| Hover/focus elemen interaktif (`a`, `button`, `input`) — warna latar, border, teks, ring | 150ms | ease | aturan global `app.css` |
| Tombol ditekan (`.btn-*`, `button`, `.icon-btn`): mengecil 0,97 | 120ms | ease | `:active` |
| Kartu/KPI yang berupa tautan: naik 1–2px + shadow saat hover | 180ms | ease | `a.card`, `a.card-lg`, `a.kpi` |
| Baris tabel: latar hover | 120ms | ease | `tbody tr` |
| Sidebar mengecil/lebar (width, padding, margin konten) | 220ms | ease | blok `.sidebar` / `.main` |
| Label sidebar (`hide-collapsed`) saat dibuka: fade menyusul setelah jeda 80ms; saat ditutup fade 100ms tanpa jeda | 180ms / 100ms | ease | blok `.hide-collapsed` |
| Tooltip label sidebar (fade) | 150ms | ease | blok `.nav-item::after` |
| Isi halaman masuk: fade, **sekali** saat halaman dimuat | 250ms | ease-out | `@keyframes isi-masuk` pada `.isi-masuk` |
| Kartu login masuk: fade + scale 0,98 → 1 | 500ms | cubic-bezier | `.kartu-login` |
| Dropdown profil/notifikasi: fade + slide 4px | 150ms | ease | `.dropdown-panel` |
| Modal (`dialog.modal-app`): panel fade + naik 10px + scale 0,98; backdrop fade | 200ms / 180ms | cubic-bezier / ease-out | `@keyframes modal-masuk`, `backdrop-masuk` |
| Toast: turun 10px + fade saat muncul; memudar saat ditutup/otomatis | 220ms masuk, 300ms keluar | cubic-bezier / ease | `@keyframes toast-masuk`, `app.js` |
| Badge notifikasi: pop scale 0,6 → 1 sekali saat halaman dimuat | 300ms | ease-out | `.notif-badge` |
| Drawer mobile: sidebar slide 280px; backdrop fade | 220ms | ease | blok `@media (max-width:1023px)` |

Yang **tidak** dianimasikan tanpa alasan kuat: angka statistik berjalan, parallax, animasi berulang/infinite, dan apa pun lebih dari 500ms.

## Larangan singkat (detail di AGENTS.md)

- Jangan ada field/kolom **NIK**, jangan ada menu **surat sakit**.
- Jangan menaruh data identitas/medis di QR; QR hanya token acak.
- Login Google hanya untuk role pasien; staf memakai email + password.
- Form/konfirmasi = modal (dialog desktop / bottom sheet mobile), bukan halaman baru;
  detail profil = dropdown di bawah tombol profil, bukan modal tengah.
- Chatbot hanya informasi/FAQ dan janji temu; tidak memilihkan poli berdasarkan keluhan; disclaimer "bukan pengganti dokter" wajib tampil.
- Jangan mengarang data statistik di kartu; angka mengikuti data aplikasi.
- Jangan memakai hex lepas di view — tambahkan token di `@theme` bila belum ada.
- Navigasi & tombol jangan menunjuk halaman yang belum ada route-nya.

## Status implementasi di web

Redesign web sudah memakai token dan pola di dokumen ini (Blade + Tailwind v4, JS vanilla).

| Halaman | View | Route |
| --- | --- | --- |
| Login staf | `auth/login.blade.php` | `login` |
| Dashboard admin/petugas/dokter/apoteker/pasien | `dashboard/*.blade.php` | `dashboard` |
| Data Pasien + modal Pasien Baru | `admin/pasien.blade.php` | `admin.pasien.index` |
| Detail data pasien | `admin/pasien-detail.blade.php` | `admin.pasien.show` |
| Laporan & log | `admin/laporan.blade.php` | `admin.laporan.index` |
| Pencarian admin (pasien/akun) | `admin/pencarian.blade.php` | `admin.cari` |
| Antrean petugas | `petugas/antrean/index.blade.php` | `petugas.antrean.index` |
| Konfirmasi booking (kalender mingguan + daftar) | `petugas/booking.blade.php` | `petugas.booking.index` |
| Panggil antrean (TTS + pengaturan suara) | `petugas/panggil.blade.php` | `petugas.panggil.index` |
| Antrean verifikasi | `petugas/verifikasi.blade.php` | `petugas.verifikasi.index` |
| Daftar pasien dokter & riwayat | `dokter/antrean.blade.php`, `dokter/riwayat.blade.php` | `dokter.antrean.index`, `dokter.riwayat` |
| Profil & data diri pasien (modal tambah data diri) | `pasien/profil.blade.php`, `pasien/_form-profil.blade.php` | `pasien.profil.index` |
| Janji temu saya (modal batal janji) | `pasien/janji-saya.blade.php` | `pasien.janji.saya` |
| Cetak etiket (pilih resep + pratinjau) | `apoteker/etiket-index.blade.php` | `apoteker.etiket.index` |

Catatan perilaku:

- Sidebar desktop 240px, collapse 76px (`data-collapsed` + `localStorage`), drawer mobile 280px di bawah 1024px.
- Modal memakai `<dialog>` dengan kelas `modal-app modal-center` + `sheet-panel`; buka lewat `window.bukaModal(id)`, tutup lewat `data-tutup-modal`.
- Label wajib memakai `*` merah (`.text-danger`), field wajib validasi HTML5.
- Pencarian topbar mengarah ke pencarian sesuai role: admin (`admin.cari`), petugas (`petugas.antrean.index?q=`), dokter (`dokter.riwayat?q=`), apoteker (`apoteker.resep.index?q=`), pasien (`pasien.janji.index?q=`).

## Checklist halaman baru

1. `@extends('layouts.app')`, isi di `@section('isi')`.
2. Pakai token & komponen di atas; tambahkan token baru di `@theme` bila perlu.
3. Judul halaman `H1/Desktop` + subjudul `Caption muted`; satu tombol utama per halaman.
4. Tabel/kartu mengikuti pola Figma (radius, border, shadow, pill status, paginasi panah).
5. Tersedia versi mobile 390 (kartu stacked, bottom sheet untuk modal, dropdown profil).
6. `npm run build`, lalu cek lebar 1440px dan 390px.

### Pembaruan desain admin (Des 2026)

- Dashboard admin: tombol kanan atas `+ Tambah akun` (menuju halaman Tambah akun staf), bukan lagi Pasien walk-in.
- Data pasien: detail pasien tampil sebagai modal lebar (`admin/_modal-detail-pasien.blade.php`, data dari `admin.pasien.show?format=json`) berisi kartu profil, kartu QR, 3 statistik kunjungan, dan riwayat kunjungan. Tidak ada kolom/tombol Aksi — baris tabel (desktop) dan kartu (mobile) langsung menjadi pemicu modal (`data-detail-pasien`, klik atau Enter/Spasi). Kolom Aksi mati di tabel riwayat kunjungan modal dihapus. Halaman `/dashboard/pasien/{id}/detail` tetap ada untuk akses langsung.
- Antrean admin (`resources/views/admin/antrean.blade.php`): 5 kartu KPI gradien, tab Semua antrean / Perlu verifikasi (n) / Booking online (n), filter cari + poli + status, kolom No., Pasien, Kontak & tgl lahir, Poli, Terdaftar, Status, Aksi, plus modal Verifikasi data diri (04a) dan Tolak pendaftaran (04b). Petugas memakai halaman antreannya sendiri (`petugas/antrean/index.blade.php`).
- Jadwal dokter: kalender praktik mingguan 7 kolom per poli dengan warna poli, navigasi minggu, filter poli, pil poli, kartu jadwal (jam, dokter, kuota). Klik kartu membuka modal detail jadwal dokter berbentuk kalender mingguan (7 kolom Senin–Minggu) dengan tombol ikon Ubah/Hapus per hari dan Tambah jadwal dari dalam modal; setelah simpan/hapus kembali ke kalender. Halaman `/dashboard/jadwal-dokter/{dokter}` tetap ada, dan endpoint `?format=json` dipakai modal.
- Akun staf: tanpa kartu statistik, tab role dengan jumlah `Semua (n)` / `dokter (n)` dst, tabel Nama (avatar + email), Role, Status, Aksi ikon Ubah + tombol Nonaktifkan/Aktifkan berikon power di kiri teks, paginasi 6 baris.
- Pengetahuan chatbot: label jumlah `n pengetahuan`, aksi ikon Ubah / Hapus, paginasi 5 baris.
- Laporan & log: dua panel terpisah (Rekap kunjungan per poli dengan filter tanggal + Ekspor CSV + baris Total; Log aktivitas dengan filter aksi + cari), log 5 baris per halaman.
- Scan QR pasien (`resources/views/petugas/scan.blade.php`): konten penuh dua kolom (kartu scanner lebar + kartu "Scan terakhir" 320px), tab Kamera / Input manual di dalam kartu scanner, input token sejajar dengan tombol "Cari pasien".
- Versi mobile halaman admin: tabel lebar (Data pasien, Antrean, Akun staf, Pengetahuan chatbot, Laporan rekap & log) diganti daftar kartu di bawah breakpoint `md`; tombol aksi header jadi lebar penuh di mobile; statistik di modal detail pasien ditumpuk vertikal; kalender jadwal dokter ditumpuk vertikal di mobile.
- Panel detail profil (topbar): badge role sejajar di kanan baris header (avatar + nama/email), bukan baris terpisah di bawah; panel terbuka ke bawah rata kanan.
- Dashboard admin tanpa tombol tambah akun di header.
- Data master (`admin/data-master/index.blade.php`): judul "Data master" + subjudul, tombol `+ Tambah {master}`, tab `Poli` / `Dokter` / `Layanan & tarif` / `Kode ICD-10` (baris di desktop, grid 2×2 di mobile), tabel per master (lebar kolom mengikuti Figma 10b–10d) diganti kartu di mobile, paginasi selalu tampil (`Menampilkan 1–N dari N` + tombol `1 dari 1` nonaktif). Tambah/ubah memakai modal (`modal-data-master`, dialog 560px di desktop / bottom sheet di mobile) dan konfirmasi hapus memakai modal `modal-hapus-data-master` ("Hapus data ini?" + nama data yang dihapus). Halaman create/edit tetap tersedia untuk akses langsung.
- Detail jadwal dokter (`admin/jadwal-dokter/index.blade.php`): modal `modal-jadwal-dokter` (980px, padding 24, radius 16) berisi header nama dokter + subjudul, 7 kolom hari (Senin–Minggu) dengan kartu jadwal (jam, `Slot n menit`, `Kuota n`, tombol ikon `Ubah`/`Hapus`), kartu nonaktif redup + badge `Nonaktif`, hari Minggu kosong `Tutup`, dan tombol `+ Tambah jadwal` di kanan bawah. Form ubah (`Ubah jadwal hari {hari}`) dan tambah (`Tambah jadwal praktik`) tampil di dalam modal yang sama: ubah mengikuti Figma 06c (tautan kembali, `Slot (menit)` setengah lebar, 3 kolom jam/kuota, `Jadwal aktif`, tombol `Kembali ke detail jadwal` + `Simpan perubahan`), tambah mengikuti Figma 06a (`Hari`, jam mulai/selesai, durasi slot (mnt)/kuota, `Aktif`, `Batal` + `Simpan jadwal`). Perpindahan tampilan kalender ↔ form dianimasikan dengan kelas `.jadwal-isi-masuk` (fade + naik 8px, 220ms, mati bila `prefers-reduced-motion`). Modal tambah halaman utama memakai label yang sama (ditambah pilihan `Dokter`).
- Asterisk field wajib (`*` merah) di semua form disembunyikan secara default (`span.required-star[hidden]`); baru tampil ketika pengguna mencoba menyimpan dengan field kosong (event `invalid` HTML5) atau server mengembalikan error validasi untuk field kosong itu (`window.tandaiBintangErrorServer`). Logikanya di `resources/js/app.js`.
- Notifikasi informasi (`session('sukses')`, `session('peringatan')`, `session('error')`) tampil sebagai toast melayang kanan atas (`layouts/_flash.blade.php`, wadah `#wadah-toast`): latar `slate-100`, radius 12, ikon 18, teks 13 `ink`, tombol tutup 16, hilang otomatis setelah 4 detik (atau saat tombol tutup diklik) lewat `resources/js/app.js`. Ringkasan error validasi tetap inline di atas form (kecuali halaman login memakai error per-field). Halaman login memakai toast global yang sama.
- Aksi Ubah/Hapus di semua role konsisten memakai tombol ikon ghost 32×32 (`rounded-[8px]`, pensil untuk Ubah, tempat sampah untuk Hapus, `title` + `aria-label`): tabel & kartu data master, akun staf, pengetahuan chatbot, jadwal dokter, profil pasien, serta tombol hapus baris diagnosis/obat dokter (40×40 mengikuti input). Tombol konfirmasi hapus di modal memakai ikon tempat sampah. Nonaktifkan/Aktifkan selalu memakai ikon power di kiri teks (termasuk tombol konfirmasi "Ya, nonaktifkan"/"Ya, aktifkan").
- Akses detail di semua role memakai baris/kartu langsung, bukan tombol aksi detail/chevron: baris tabel dan kartu mobile dengan `data-detail-pasien` membuka modal detail admin (Data pasien, Antrean admin) dan `data-buka-url` membuka halaman detail/modal scan (petugas antrean, data pasien petugas, antrean verifikasi, dashboard petugas, dokter riwayat, apoteker resep/dashboard, riwayat chatbot admin). Klik/Enter/Spasi pada baris membuka detail; klik tombol/link aksi di dalam baris diabaikan. Penanganan global ada di `resources/js/app.js`; guard modal di `admin/_modal-detail-pasien.blade.php`. Kolom Aksi hanya dipertahankan untuk tindakan nyata (Panggil, Verifikasi, Batal, Konfirmasi, Tolak, Proses, Mulai Periksa, Hapus, Ubah); kolom Aksi berisi tautan detail saja dihapus (Data pasien, tab Data pasien petugas, Antrean verifikasi, Riwayat rekam medis dokter, Riwayat chatbot admin, tabel riwayat kunjungan modal detail pasien).
- Pembayaran di semua role memakai baris/kartu sebagai pemicu modal detail: Petugas (`petugas/pembayaran/index`) tanpa kolom Aksi; tabel memakai `table-head` dan pagination `admin._pagination` dengan `selaluTampil => true` agar panah navigasi selalu tampil walau satu halaman; di mobile tabel disembunyikan dan diganti kartu ringkas (kwitansi/pasien/tanggal/status/total). Baris belum bayar membuka `modal-tagihan-{visit_id}` berisi rincian + form pembayaran (grid 2 kolom di mobile; simpan dari modal kembali ke daftar lewat `asal=index`), baris lunas membuka modal rincian + tombol Cetak kwitansi; tautan kembali di kwitansi mengarah ke daftar dengan `?status=lunas&buka={visit_id}` sehingga modal tagihan yang sama terbuka lagi. Admin Laporan pembayaran: kartu mobile/baris membuka `modal-laporan-bayar-{payment_id}` dengan pagination panah yang sama; Pasien Tagihan saya: kartu membuka `modal-tagihan-pasien-{payment_id}` dengan pagination panah. Halaman `petugas/pembayaran/show` tetap ada untuk akses langsung.
### Pembaruan desain petugas (Des 2026)

- Dashboard petugas: 5 kartu KPI gradien (Antrean menunggu, Sedang diperiksa, Booking menunggu, Verifikasi KTP, Scan QR hari ini), tab Antrean / Booking online / Verifikasi KTP + tombol Filter lanjutan, tabel "Antrean hari ini" (Pasien, Poli & dokter, Status, Aksi Panggil/chevron) dan kartu samping "Booking menunggu" serta "Verifikasi KTP".
- Antrean petugas (`petugas/antrean/index.blade.php`): 5 KPI gradien (Total antrean, Menunggu, Diperiksa, Selesai, Booking online), tab Antrean hari ini / Booking online (n) / Cari pasien (n), filter cari + poli + status + tombol Filter, kolom No. antrean, Pasien, Poli, Dokter, Status, Aksi (Panggil + Batal untuk menunggu, chevron untuk lainnya), 6 baris per halaman.
- Pasien walk-in: judul "Pendaftaran Pasien Walk-in", kartu form "Data diri pasien" + kartu "Alur pendaftaran" berisi 3 langkah.
- Pasien terdaftar: halaman dua kolom (profil + QR + data + tombol Pasien Baru Lagi/Cetak Kartu/Kirim WhatsApp/Lanjut Check-in Antrean, kartu "Ringkasan pasien" di kanan).
- Hasil scan pasien: dua kolom, kartu data pasien + verifikasi KTP + tombol Scan pasien lain, kartu check-in/antrean, kartu "Status kunjungan" di kanan.
- Konfirmasi booking: kalender 7 kolom dengan kartu booking berwarna per poli (jam, pasien, dokter, status Menunggu/Terkonfirmasi); klik kartu membuka modal konfirmasi yang juga punya tombol Tolak booking. Panggil antrean: tombol Ulangi panggilan dan Panggil berikutnya.
- Semua tanda panah "→" pada teks dan tombol dihapus.
- Hasil scan pasien tampil sebagai modal di halaman Scan QR (`petugas/_modal-hasil-scan.blade.php`), bukan halaman terpisah; route `petugas.scan.hasil` merender halaman Scan dengan modal terbuka. Tombol tutup kembali ke `/dashboard/scan`.
- Dropdown "Hari ini" di header Dashboard petugas dihapus (tidak berfungsi; ringkasan memang selalu hari ini).
- Layar ruang tunggu (`petugas/layar-antrean.blade.php`, route `petugas.layar.index`) mengikuti Figma TV 1920×1080: kontainer 1520px (padding 200px di layar lebar), header putih 87px (logo 48px, `Vocara`, subjudul `Layar Antrean Ruang Tunggu`, pill `Live · HH:MM:SS`, jam + tanggal, tombol `Layar Penuh`), panel kiri gradien biru 877px (pill `Sedang Dipanggil` + pill status, `Nomor Antrean`/nomor 185px `font-mono`, pill poli, catatan bawah), panel kanan putih 619px (`Antrean Berikutnya` + badge `Menunggu: n`, maks. 8 baris `#nn` + poli, empty state `Belum ada antrean menunggu.`, 3 kartu ringkasan `Menunggu`/`Diperiksa`/`Selesai`), footer `Vocara` + `Pembaruan otomatis setiap 4 detik`. Tiga state Figma tercakup: ada panggilan (#nn + poli + status), tanpa panggilan (`---` + `Menunggu panggilan berikutnya`), dan antrean kosong. Polling 4 detik dan mode layar penuh tetap berjalan.
- Versi mobile petugas: tabel Antrean (tab Antrean hari ini / Booking online / Data pasien), Antrean hari ini di Dashboard, Antrean verifikasi, dan daftar booking diganti daftar kartu di bawah breakpoint `md`; kalender booking & modal hasil scan sudah menumpuk vertikal di mobile.
### Pembaruan desain apoteker (Des 2026)

- Dashboard apoteker: judul "Dashboard apoteker", sub "Selamat datang, {nama}. Resep masuk dan tugas farmasi hari ini.", 3 kartu KPI gradien (Resep menunggu, Sedang disiapkan, Selesai hari ini) + kartu "Resep masuk terbaru" berisi baris resep (`RSP-xxxx · nama`, dokter · poli · jam, pill status, tombol Proses untuk menunggu / chevron untuk lainnya, tombol "Lihat semua resep").
- Daftar resep (`apoteker/resep/index.blade.php`): judul "Daftar resep", 4 KPI gradien, tab Semua (n) / Menunggu (n) / Disiapkan (n) / Selesai (n) (bawaan Semua), filter cari pasien/no. resep, poli, tanggal (7 hari terakhir / Hari ini), tombol Filter; kolom No. resep, Pasien, Dokter, Resep (obat pertama + jumlah/dosis/aturan), Status, Aksi (Proses / chevron); 5 baris per halaman; versi kartu di mobile.
- Scan penyerahan obat: judul "Scan penyerahan obat", layout dua kolom — kiri kartu tab Kamera / Input manual (viewport terang "Kamera belum aktif", tombol "Mulai kamera", field "Token QR Pasien" placeholder "Tempel token QR di sini", tombol "Cari resep", catatan "Bisa juga pakai scanner QR USB."), kanan kartu "Resep siap diserahkan" & "Scan terakhir".
- Cetak etiket: tombol cetak rata kanan, panel kanan dipecah jadi kartu "Status resep" dan "Isi etiket" terpisah.
### Mobile apoteker (Des 2026)

- Dashboard: KPI 2×2, "Lihat semua resep" jadi tautan teks biru di mobile, kartu resep masuk terbaru bertumpuk (judul `RSP-xxxx · nama` + pill status di kanan, meta dokter · poli · jam, tombol Proses lebar penuh untuk menunggu / chevron kanan bawah untuk lainnya).
- Daftar resep: tab status & pencarian penuh di mobile, filter poli / tanggal (bawaan "Hari ini") / tombol Filter; kartu resep berisi pill kode biru + pill status, nama pasien, `RM · dokter · poli`, nama obat, `n obat · aturan pakai`, tombol Proses lebar penuh untuk menunggu (status lain tanpa tombol).
- Cetak etiket: satu kolom; tombol "Cetak N etiket" lebar penuh di mobile; badge status menempel di kanan judul "Status resep"; pratinjau etiket judul normal dan nama pasien · RM semi-bold.
- Scan penyerahan: sama dengan halaman Scan QR pasien (lihat bagian petugas) — kartu kanan (Resep siap diserahkan, Scan terakhir) menumpuk di bawah kamera pada mobile.
### Pembaruan desain dokter (Des 2026)

- Dashboard dokter: subjudul "Selamat datang, {nama} · {poli} · {spesialisasi}", tombol "Buka Antrean Pasien", 4 KPI gradien (Total pasien hari ini, Menunggu, Sedang diperiksa, Selesai diperiksa) sebagai tautan ke antrean terfilter, panel "Antrean pasien aktif hari ini" dengan tabel (No., Pasien, Keluhan awal, Jadwal, Status, Aksi Mulai/Lanjutkan Periksa) + kartu di mobile, tombol "Lihat semua" sekunder.
- Daftar Pasien (dokter/antrean): judul "Daftar Pasien", subjudul poli · spesialisasi, 4 KPI gradien, tab status (Aktif (Menunggu & Diperiksa), Menunggu, Sedang Diperiksa, Selesai Diperiksa, Semua Status), filter cari "Cari nama atau No. RM...", tanggal, tombol Filter & Reset; kolom No., Pasien, Keluhan awal, Jadwal / Check-in, Status, Aksi; 5 baris per halaman; versi kartu di mobile.
- Riwayat Rekam Medis: filter cari "Cari nama atau No. RM...", tombol Cari & Reset, jumlah "N rekam medis" di kanan; tabel Tanggal, Pasien, Diagnosis (pill ICD-10), Resep (`n obat · status`), Aksi chevron; 5 baris per halaman; versi kartu di mobile.
- Scan QR rekam medis: disamakan dengan halaman Scan QR pasien (viewport 28:9 gelap, tab chip, input manual "Cari pasien") + kartu kanan "Scan terakhir" (pill Terbuka/Tidak ditemukan, RM · nama, jam).
- Pemeriksaan Pasien: judul "Pemeriksaan Pasien" + subjudul meta (`#antrean · nama · RM · jenis kelamin · umur · poli`), kolom kiri berisi kartu Informasi kunjungan (No. antrean, Jalur, Status, Identitas, Keluhan awal), banner kuning "Perhatian alergi pasien", dan kartu "Riwayat terakhir"; tombol utama "Selesai & Kirim ke Farmasi".
### Lanjutan dokter (Des 2026)

- Pemeriksaan Pasien: kartu kanan digabung jadi 2 kartu per Figma — (1) Tanda Vital + Catatan Pemeriksaan (SOAP) dengan garis pemisah, (2) Diagnosis ICD-10 + Resep Obat dengan garis pemisah. Tombol "Selesai & Kirim ke Farmasi" membuka modal konfirmasi `modal-selesai-periksa` (ringkasan pasien & tujuan Farmasi, tombol Batal dan konfirmasi yang mengirim form `#form-pemeriksaan` dengan `aksi=selesai`).
- Mobile dokter: Dashboard — tombol "Buka Antrean Pasien" lebar penuh, "Lihat semua" jadi tautan teks biru, kartu antrean dengan pill `#No` + jam + pill status, nama, `RM · keluhan`, tombol lebar penuh (Lanjutkan Periksa biru / Mulai Periksa outline). Daftar Pasien — kartu dengan pill `#No` + pill status, `RM · keluhan`, `Jadwal d/m jam · Check-in jam`, tombol lebar penuh. Riwayat — hitungan "N rekam medis" turun ke bawah tombol di mobile, kartu urut Tanggal/jam WITA → nama → RM → pill diagnosis → `n obat · status` dengan chevron di kanan atas. Pemeriksaan Pasien — Tanda Vital 2 kolom di mobile, tombol Simpan Draf & Selesai & Kirim ke Farmasi lebar penuh bertumpuk.
### Pembaruan desain pasien (Des 2026)

- Sidebar pasien: menu "Antrean saya" diganti "Kunjungan" (route `pasien.antrean`); grup Kunjungan terpisah dihapus dari sidebar — isinya (Antrean / Riwayat kunjungan / Resep saya / Tagihan saya) tetap ada sebagai tab di dalam halaman Kunjungan (`pasien/_nav-kunjungan.blade.php`). Urutan Layanan: Profil, Kartu QR, Janji temu, Kunjungan, Tanya chatbot; Data diri: Profil (bawaan layout).
- Dashboard pasien: judul "Halo, {nama}" + subjudul "tanggal · status verifikasi · No. RM"; 3 kartu ringkasan (Status data diri, Janji berikutnya, Kunjungan terakhir); bagian "Layanan" 5 kartu (Buat Janji Temu, Janji Saya, Kartu QR, Data Diri, Tanya chatbot); banner AI biru muda "Butuh info klinik atau mau buat janji temu?" + tombol "Tanya chatbot"; banner peringatan janji dekat tetap tampil bila ada.
- Profil: kartu baris data diri (avatar, nama + badge "Dipakai", `hubungan · RM`, pill status Terverifikasi/Belum terverifikasi, tombol Kartu QR/Pakai + Ubah), subjudul "{n} dari 5 data diri di akun ini...". Tombol "Ubah" membuka modal `modal-ubah-data-diri-{id}` (bukan halaman terpisah) dan "Tambah data diri" membuka `modal-tambah-data-diri`; keduanya memakai referensi modal Figma 02a: dialog 640px (bottom sheet penuh di mobile, padding 16/24, radius 16), ikon bulat + judul + subjudul + tombol tutup, form 2 kolom (Nama | Hubungan, WA | Tanggal lahir, Jenis kelamin | Golongan darah, Alamat penuh), checkbox "Langsung jadikan data diri ini..." untuk Tambah, tombol `Batal` + `Simpan data diri`/`Simpan perubahan` (kanan di desktop, 50:50 di mobile). Validasi gagal membuka kembali modal asal lewat `_modal` + `old('_modal')`. Halaman `/profil/{pasien}/ubah` tetap ada sebagai cadangan.
- Kartu QR: dua kolom — kiri kartu QR (Nama, Nomor rekam medis, badge Data Diri Terverifikasi/belum, QR, Token QR, tombol "Cetak kartu QR"); kanan kartu "Kartu ini memakai data diri {nama}" + tombol ganti/kelola data diri, kartu "Tentang kode QR ini" (3 poin), dan banner status hijau/kuning.
- Janji temu: dua kolom — kiri banner chatbot "Buat janji temu dengan chatbot" + kartu "Pilih dokter dan jam sendiri" (Data diri, Dokter, Tanggal, Lihat jam kosong, jam kosong, Keluhan awal placeholder "Mis. demam 3 hari, batuk berdahak", Simpan janji); kanan "Syarat janji temu online" + "Data diri terverifikasi".
- Janji Saya: kartu "Janji temu saya" + tombol "Buat janji"; item janji berisi nama · dokter + pill Booking/Check-in, poli · tanggal · jam, keluhan, tombol "Ajukan pembatalan" (modal konfirmasi tetap); box kuning "Menunggu persetujuan petugas" bila sudah diajukan.
- Tanya chatbot: dua kolom — kiri kartu chat (header "Tanya chatbot" + pill "Asisten AI" + tombol outline "Percakapan baru" berikon, gelembung pesan pengguna biru rata kanan & jawaban abu muda rata kiri dengan tombol ikon bacakan, input placeholder "Tulis pertanyaanmu..." + tombol ikon mikrofon (STT) + tombol Kirim ikon, catatan riwayat chatbot); kanan kartu "Janji temu aktif" (dokter · poli, tanggal · jam, pill Booking/Check-in) + kotak kuning disclaimer. Semua ikon (mikrofon/stop/memuat, bacakan, percakapan baru) memakai SVG, tanpa emoji. Gelembung chat memakai ekor kecil mengarah ke pengirim (pengguna kanan-bawah, bot kiri-bawah dengan garis tepi).
### Mobile pasien & panel profil (Des 2026)

- Dashboard: kartu ringkasan status data diri memakai pill hijau/kuning; Layanan di mobile 2 kolom (5 kartu, kartu "Tanya chatbot" membentang penuh), ikon hanya tampil di desktop; tombol "Tanya chatbot" full-width di mobile.
- Profil: tombol "+ Tambah data diri" full-width di mobile; tombol aksi kartu (Kartu QR/Pakai + Ubah) sejajar 50:50 penuh di mobile.
- Kartu QR mobile: kotak QR rata kiri (tengah di desktop), token dalam kotak abu-abu, tombol Cetak/Ganti data diri full-width.
- Janji temu mobile: banner chatbot vertikal + tombol "Buka chatbot" full-width; "Lihat jam kosong" tombol sekunder full-width; jam kosong grid 3 kolom; "Simpan janji" full-width.
- Janji Saya mobile: badge Booking/Check-in pindah ke kanan atas, tombol "Ajukan pembatalan" merah penuh di bawah kartu.
- Tanya chatbot mobile: judul 18px semibold + subjudul 13px; kartu chat header "Asisten AI" (kiri) + "Percakapan baru" teks biru berikon (kanan); gelembung maks. 240px; catatan riwayat di luar kartu; kartu "Janji temu aktif" dengan pill status di kanan judul; disclaimer kuning di bawahnya.
- Panel dropdown profil: baris "Peran" tidak ditampilkan untuk role pasien (hanya staf).
