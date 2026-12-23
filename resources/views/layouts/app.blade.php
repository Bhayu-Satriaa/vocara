<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Vocara — Sistem Klinik Kesehatan')</title>
    {{-- Terapkan state sidebar dari localStorage sebelum paint, supaya tidak kedip. --}}
    <script>if (window.matchMedia('(min-width: 1024px)').matches && localStorage.getItem('vocara.sidebar') === 'collapsed') document.documentElement.dataset.collapsed = '';</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased @auth lg:bg-surface @endauth">

@auth
    @php
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $inisial = collect(explode(' ', $user->name))
            ->filter()->map(fn ($kata) => mb_substr($kata, 0, 1))->take(2)->implode('');

        $peranBadge = [
            'admin' => 'Admin', 'petugas' => 'Petugas', 'dokter' => 'Dokter',
            'apoteker' => 'Apoteker', 'pasien' => 'Pasien',
        ][$user->role] ?? ucfirst($user->role);
        $peranPanjang = match ($user->role) {
            'admin' => 'Admin',
            'petugas' => 'Petugas pendaftaran',
            'dokter' => $user->doctor?->spesialisasi ?: 'Dokter',
            'apoteker' => 'Apoteker',
            default => 'Pasien',
        };
        $peranTopbar = $user->role === 'admin' ? 'admin' : $peranPanjang;

        // Warna avatar & badge profil mengikuti role (sama dengan halaman Akun staf).
        // Biru (primary) khusus pasien; admin rose, dokter indigo, petugas hijau, apoteker kuning.
        $warnaPeran = [
            'admin' => 'bg-rose-50 text-rose-700',
            'dokter' => 'bg-indigo-soft text-indigo-ink',
            'petugas' => 'bg-green-soft text-green-ink',
            'apoteker' => 'bg-amber-soft text-amber-ink',
            'pasien' => 'bg-primary-soft text-primary',
        ][$user->role] ?? 'bg-primary-soft text-primary';

        // ---------- Notifikasi nyata dari data (bukan angka karangan) ----------
        $notif = [];
        if ($user->punyaRole('admin')) {
            $nBelum = \App\Models\Patient::query()->where('verification_status', 'belum')->count();
            if ($nBelum > 0) {
                $notif[] = ['teks' => "{$nBelum} data diri menunggu verifikasi", 'href' => route('petugas.verifikasi.index')];
            }
            $nBooking = \App\Models\Visit::query()->where('status', 'booking')->whereDate('tgl_kunjungan', '>=', today())->count();
            if ($nBooking > 0) {
                $notif[] = ['teks' => "{$nBooking} booking online perlu dikonfirmasi", 'href' => route('petugas.booking.index')];
            }
        } elseif ($user->punyaRole('petugas')) {
            $nMenunggu = \App\Models\Visit::query()->whereDate('tgl_kunjungan', today())->where('status', 'menunggu')->count();
            if ($nMenunggu > 0) {
                $notif[] = ['teks' => "{$nMenunggu} pasien menunggu di antrean", 'href' => route('petugas.antrean.index')];
            }
            $nBooking = \App\Models\Visit::query()->where('status', 'booking')->whereDate('tgl_kunjungan', '>=', today())->count();
            if ($nBooking > 0) {
                $notif[] = ['teks' => "{$nBooking} booking online perlu dikonfirmasi", 'href' => route('petugas.booking.index')];
            }
            $nBelum = \App\Models\Patient::query()->where('verification_status', 'belum')->count();
            if ($nBelum > 0) {
                $notif[] = ['teks' => "{$nBelum} data diri menunggu verifikasi KTP", 'href' => route('petugas.verifikasi.index')];
            }
        } elseif ($user->punyaRole('dokter')) {
            $dokterId = $user->doctor?->id;
            if ($dokterId) {
                $nMenunggu = \App\Models\Visit::query()->where('doctor_id', $dokterId)->whereDate('tgl_kunjungan', today())->where('status', 'menunggu')->count();
                if ($nMenunggu > 0) {
                    $notif[] = ['teks' => "{$nMenunggu} pasien menunggu diperiksa", 'href' => route('dokter.antrean.index')];
                }
                $nDiperiksa = \App\Models\Visit::query()->where('doctor_id', $dokterId)->whereDate('tgl_kunjungan', today())->where('status', 'diperiksa')->count();
                if ($nDiperiksa > 0) {
                    $notif[] = ['teks' => "{$nDiperiksa} pemeriksaan sedang berjalan", 'href' => route('dokter.antrean.index')];
                }
            }
        } elseif ($user->punyaRole('apoteker')) {
            $nMenunggu = \App\Models\Prescription::query()->dalamJendela()->where('status', 'menunggu')->count();
            if ($nMenunggu > 0) {
                $notif[] = ['teks' => "{$nMenunggu} resep menunggu disiapkan", 'href' => route('apoteker.resep.index')];
            }
            $nSiap = \App\Models\Prescription::query()->dalamJendela()->where('status', 'disiapkan')->count();
            if ($nSiap > 0) {
                $notif[] = ['teks' => "{$nSiap} resep siap diserahkan", 'href' => route('apoteker.resep.index')];
            }
        } elseif ($user->punyaRole('pasien')) {
            $idPasien = $user->patients()->pluck('id');
            $nJanji = \App\Models\Visit::query()->whereIn('patient_id', $idPasien)
                ->whereIn('status', ['booking', 'menunggu'])->whereDate('tgl_kunjungan', '>=', today())->count();
            if ($nJanji > 0) {
                $notif[] = ['teks' => "{$nJanji} janji temu aktif mendatang", 'href' => route('pasien.janji.saya')];
            }
            $nResep = \App\Models\Prescription::query()->whereIn('status', ['disiapkan', 'selesai'])
                ->whereHas('visit', fn ($q) => $q->whereIn('patient_id', $idPasien)->whereDate('created_at', '>=', today()->subDays(7)))
                ->count();
            if ($nResep > 0) {
                $notif[] = ['teks' => "{$nResep} resep siap diambil di farmasi", 'href' => route('pasien.resep')];
            }
        }

        // ---------- Pencarian topbar per role ----------
        $cari = match (true) {
            $user->punyaRole('admin') => ['aksi' => route('admin.cari'), 'placeholder' => 'Cari pasien, akun, atau log aktivitas'],
            $user->punyaRole('petugas') => ['aksi' => route('petugas.antrean.index'), 'placeholder' => 'Cari pasien, antrean, atau No. RM'],
            $user->punyaRole('dokter') => ['aksi' => route('dokter.antrean.index'), 'placeholder' => 'Cari pasien, antrean, atau No. RM'],
            $user->punyaRole('apoteker') => ['aksi' => route('apoteker.resep.index'), 'placeholder' => 'Cari resep atau obat...'],
            default => ['aksi' => route('pasien.janji.index'), 'placeholder' => 'Cari dokter atau poli...'],
        };

        // ---------- Menu sidebar per role ----------
        $menu = [['label' => 'Dashboard', 'href' => route('dashboard'), 'ikon' => 'grid', 'aktif' => request()->routeIs('dashboard'), 'grup' => 'Menu utama']];
        if ($user->punyaRole('admin')) {
            $menu[] = ['label' => 'Data pasien', 'href' => route('admin.pasien.index'), 'ikon' => 'user', 'aktif' => request()->routeIs('admin.pasien*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Scan QR pasien', 'href' => route('petugas.scan'), 'ikon' => 'scan', 'aktif' => request()->routeIs('petugas.scan*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Antrean', 'href' => route('petugas.antrean.index'), 'ikon' => 'antrean', 'aktif' => request()->routeIs('petugas.antrean*', 'petugas.verifikasi*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Pembatalan janji', 'href' => route('petugas.pembatalan.index'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('petugas.pembatalan*'), 'grup' => 'Pendaftaran', 'badge' => \App\Models\PembatalanJanji::query()->where('status', 'menunggu')->count()];
            $menu[] = ['label' => 'Data master', 'href' => route('admin.data-master.index', 'poli'), 'ikon' => 'laporan', 'aktif' => request()->routeIs('admin.data-master*'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Jadwal dokter', 'href' => route('admin.jadwal-dokter.index'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('admin.jadwal-dokter*'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Akun staf', 'href' => route('admin.akun-staf.index'), 'ikon' => 'user-plus', 'aktif' => request()->routeIs('admin.akun-staf*'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Pengetahuan chatbot', 'href' => route('admin.pengetahuan-chatbot.index'), 'ikon' => 'chat', 'aktif' => request()->routeIs('admin.pengetahuan-chatbot*'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Riwayat chatbot', 'href' => route('admin.riwayat-chatbot.index'), 'ikon' => 'chat', 'aktif' => request()->routeIs('admin.riwayat-chatbot*'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Laporan & log', 'href' => route('admin.laporan.index'), 'ikon' => 'laporan', 'aktif' => request()->routeIs('admin.laporan.index', 'admin.laporan.ekspor', 'admin.laporan.pdf', 'admin.laporan.excel', 'admin.laporan.cetak'), 'grup' => 'Kelola'];
            $menu[] = ['label' => 'Laporan pembayaran', 'href' => route('admin.laporan-pembayaran.index'), 'ikon' => 'kartu', 'aktif' => request()->routeIs('admin.laporan-pembayaran*'), 'grup' => 'Kelola'];
        } elseif ($user->punyaRole('petugas')) {
            $nMenunggu = \App\Models\Visit::query()->whereDate('tgl_kunjungan', today())->where('status', 'menunggu')->count();
            $menu[] = ['label' => 'Scan QR pasien', 'href' => route('petugas.scan'), 'ikon' => 'scan', 'aktif' => request()->routeIs('petugas.scan*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Pasien walk-in', 'href' => route('petugas.pasien.create'), 'ikon' => 'user-plus', 'aktif' => request()->routeIs('petugas.pasien*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Antrean', 'href' => route('petugas.antrean.index'), 'ikon' => 'antrean', 'aktif' => request()->routeIs('petugas.antrean*', 'petugas.verifikasi*'), 'grup' => 'Pendaftaran', 'badge' => $nMenunggu];
            $menu[] = ['label' => 'Konfirmasi booking', 'href' => route('petugas.booking.index'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('petugas.booking*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Pembatalan janji', 'href' => route('petugas.pembatalan.index'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('petugas.pembatalan*'), 'grup' => 'Pendaftaran', 'badge' => \App\Models\PembatalanJanji::query()->where('status', 'menunggu')->count()];
            $menu[] = ['label' => 'Pembayaran', 'href' => route('petugas.pembayaran.index'), 'ikon' => 'kartu', 'aktif' => request()->routeIs('petugas.pembayaran*'), 'grup' => 'Pendaftaran'];
            $menu[] = ['label' => 'Panggil antrean', 'href' => route('petugas.panggil.index'), 'ikon' => 'panggil', 'aktif' => request()->routeIs('petugas.panggil*'), 'grup' => 'AI'];
        } elseif ($user->punyaRole('dokter')) {
            $menu[] = ['label' => 'Antrean pasien', 'href' => route('dokter.antrean.index'), 'ikon' => 'antrean', 'aktif' => request()->routeIs('dokter.antrean*', 'dokter.kunjungan*'), 'grup' => 'Pemeriksaan'];
            $menu[] = ['label' => 'Scan QR rekam medis', 'href' => route('dokter.scan'), 'ikon' => 'scan', 'aktif' => request()->routeIs('dokter.scan*'), 'grup' => 'Pemeriksaan'];
            $menu[] = ['label' => 'Riwayat rekam medis', 'href' => route('dokter.riwayat'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('dokter.riwayat*'), 'grup' => 'Pemeriksaan'];
        } elseif ($user->punyaRole('apoteker')) {
            $menu[] = ['label' => 'Daftar resep', 'href' => route('apoteker.resep.index'), 'ikon' => 'kartu', 'aktif' => request()->routeIs('apoteker.resep*'), 'grup' => 'Farmasi'];
            $menu[] = ['label' => 'Scan penyerahan', 'href' => route('apoteker.scan'), 'ikon' => 'scan', 'aktif' => request()->routeIs('apoteker.scan*'), 'grup' => 'Farmasi'];
            $menu[] = ['label' => 'Cetak etiket', 'href' => route('apoteker.etiket.index'), 'ikon' => 'laporan', 'aktif' => request()->routeIs('apoteker.etiket*'), 'grup' => 'Farmasi'];
        } else {
            $menu[] = ['label' => 'Profil', 'href' => route('pasien.profil'), 'ikon' => 'user', 'aktif' => request()->routeIs('pasien.profil*'), 'grup' => 'Layanan'];
            $menu[] = ['label' => 'Kartu QR', 'href' => route('pasien.qr'), 'ikon' => 'kartu', 'aktif' => request()->routeIs('pasien.qr'), 'grup' => 'Layanan'];
            $menu[] = ['label' => 'Janji temu', 'href' => route('pasien.janji.index'), 'ikon' => 'kalender', 'aktif' => request()->routeIs('pasien.janji*'), 'grup' => 'Layanan'];
            $menu[] = ['label' => 'Kunjungan', 'href' => route('pasien.antrean'), 'ikon' => 'antrean', 'aktif' => request()->routeIs('pasien.antrean', 'pasien.riwayat', 'pasien.resep', 'pasien.tagihan'), 'grup' => 'Layanan'];
            $menu[] = ['label' => 'Tanya chatbot', 'href' => route('pasien.chat'), 'ikon' => 'chat', 'aktif' => request()->routeIs('pasien.chat*'), 'grup' => 'Layanan'];
        }
        $menuPerGrup = collect($menu)->groupBy('grup');
    @endphp

    {{-- Mobile: sidebar digeser keluar layar; backdrop menutup sisa layar saat drawer terbuka. --}}
    <div id="backdrop-sidebar" class="sidebar-backdrop" aria-hidden="true"></div>

    <aside id="sidebar-nav" class="sidebar fixed inset-y-0 left-0 z-40 flex w-[240px] flex-col overflow-hidden px-4 pt-6 pb-4 max-lg:w-[280px]"
           aria-label="Navigasi utama">
        <div class="brand flex items-center gap-2.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-white/15 text-white">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
            </span>
            <span class="brand-text min-w-0 whitespace-nowrap">
                <span class="block text-[18px] leading-[1.3] font-bold tracking-[-0.5px] whitespace-nowrap text-white">Vocara</span>
                <span class="block text-[11.5px] leading-[1.4] whitespace-nowrap text-white/70">Sistem Klinik Kesehatan</span>
            </span>
            <button id="tutup-sidebar" type="button" aria-label="Tutup menu"
                    class="ml-auto hidden h-11 w-11 shrink-0 items-center justify-center rounded-lg text-white hover:bg-white/10 max-lg:flex">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div class="mt-[33px] h-px w-full shrink-0 bg-white/15"></div>

        <nav class="nav-sidebar mt-2.5 flex min-h-0 flex-1 flex-col gap-2.5 overflow-y-auto overscroll-contain pr-1 pb-2">
            @foreach ($menuPerGrup as $grup => $items)
                @if (! $loop->first)
                    <div class="pemisah-grup h-px w-full shrink-0 bg-white/15"></div>
                @endif
                <div class="flex shrink-0 flex-col gap-0.5">
                    <p class="nav-section px-3 pt-2 pb-1 text-[12px] leading-[1.4] font-medium text-white/70">{{ $grup }}</p>
                    @foreach ($items as $item)
                        <a href="{{ $item['href'] }}" data-label="{{ $item['label'] }}"
                           @if ($item['aktif']) aria-current="page" @endif
                           class="nav-item flex h-10 items-center gap-2.5 px-3 text-[14.5px] leading-[1.4] tracking-[-0.3px] no-underline {{ $item['aktif'] ? 'rounded-[10px] bg-surface font-semibold text-primary shadow-[0_1px_2px_rgba(15,23,42,.10)]' : 'rounded-[12px] font-medium text-white/90 hover:bg-white/10' }}">
                            @switch($item['ikon'])
                                @case('grid')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                                    @break
                                @case('user-plus')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                    @break
                                @case('scan')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                                    @break
                                @case('antrean')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    @break
                                @case('user')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    @break
                                @case('kartu')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                    @break
                                @case('kalender')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                    @break
                                @case('chat')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H8l-5 3 1.4-4.2A8 8 0 1 1 21 12z"/></svg>
                                    @break
                                @case('laporan')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h4"/></svg>
                                    @break
                                @case('stok')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8"/><path d="M3 8l2-5h14l2 5"/><path d="M3 8h18M10 12h4"/></svg>
                                    @break
                                @case('panggil')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                                    @break
                            @endswitch
                            <span class="hide-collapsed">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="hide-collapsed ml-auto flex h-5 min-w-5 items-center justify-center rounded-full px-1 pt-[1.5px] text-[10.5px] leading-none font-semibold tracking-normal tabular-nums {{ $item['aktif'] ? 'bg-primary text-white' : 'bg-white/20 text-white' }}">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="main min-h-screen bg-surface lg:ml-[240px]">
        {{-- Topbar mobile 64px: tombol menu + chip profil --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-line bg-surface px-4 lg:hidden">
            <button id="buka-sidebar" type="button" aria-controls="sidebar-nav" aria-expanded="false" aria-label="Buka menu"
                    class="flex h-11 w-11 items-center justify-center rounded-lg text-ink hover:bg-slate-50">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-tombol aria-haspopup="true" aria-expanded="false" aria-label="Menu profil {{ $user->name }}"
                        class="flex h-12 w-[74px] items-center justify-center gap-1.5 rounded-[12px] border border-line bg-surface hover:bg-slate-50">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $warnaPeran }} text-[11.5px] leading-[1.3] font-semibold">{{ $inisial }}</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="text-faint" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                @include('layouts._profil-panel', ['uid' => 'mobile'])
            </div>
        </header>

        <div class="px-4 pt-7 pb-[calc(3.5rem+env(safe-area-inset-bottom))] lg:px-9 lg:pt-7 lg:pb-8">
            {{-- Topbar desktop 56px: ciutkan sidebar + pencarian + notifikasi + profil --}}
            <div class="hidden lg:block">
                <div class="flex h-14 items-center justify-between gap-4">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <button id="toggle-sidebar" type="button" title="Ciutkan / lebarkan sidebar" aria-label="Ciutkan atau lebarkan sidebar"
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                        </button>
                        <form action="{{ $cari['aksi'] }}" method="GET" role="search"
                              class="flex h-10 w-[440px] max-w-full items-center gap-2 rounded-[10px] border border-line bg-surface px-3 focus-within:border-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $cari['placeholder'] }}"
                                   aria-label="Pencarian" class="h-full w-full bg-transparent text-[13px] text-ink placeholder:text-muted focus:outline-none">
                        </form>
                    </div>

                    <div class="flex shrink-0 items-center gap-3.5">
                        {{-- Notifikasi --}}
                        <div class="relative" data-dropdown>
                            <button type="button" data-dropdown-tombol aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi"
                                    class="relative flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                                @if (count($notif) > 0)
                                    <span class="notif-badge absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[9.5px] leading-[1.3] font-semibold text-white">{{ count($notif) > 9 ? '9+' : count($notif) }}</span>
                                @endif
                            </button>
                            <div data-dropdown-panel class="dropdown-panel absolute right-0 top-[calc(100%+8px)] z-50 w-[320px] rounded-xl border border-line bg-surface p-2 shadow-[0_12px_32px_rgba(15,23,42,.12)]">
                                <p class="px-2 py-1.5 text-[13px] font-semibold text-ink">Notifikasi</p>
                                @forelse ($notif as $n)
                                    <a href="{{ $n['href'] }}" class="flex items-start gap-2.5 rounded-lg px-2 py-2 text-[13px] text-ink no-underline hover:bg-slate-50">
                                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                                        <span>{{ $n['teks'] }}</span>
                                    </a>
                                @empty
                                    <p class="px-2 py-3 text-[12.5px] text-muted">Belum ada notifikasi baru.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Profil --}}
                        <div class="relative" data-dropdown>
                            <button type="button" data-dropdown-tombol aria-haspopup="true" aria-expanded="false" aria-label="Menu profil {{ $user->name }}"
                                    class="flex h-[38px] items-center gap-2.5 rounded-xl hover:bg-slate-50">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $warnaPeran }} text-[11.5px] leading-[1.3] font-semibold">{{ $inisial }}</span>
                                <span class="text-left leading-[1.3]">
                                    <span class="block max-w-[140px] truncate text-[14px] leading-[1.5] font-semibold tracking-[-0.2px] text-ink">{{ $user->name }}</span>
                                    <span class="block text-[12px] leading-[1.45] text-muted">{{ $peranTopbar }}</span>
                                </span>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="text-faint" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            @include('layouts._profil-panel', ['uid' => 'desktop'])
                        </div>
                    </div>
                </div>
                <div class="mt-3.5 h-px w-full bg-line"></div>
            </div>

            <div class="isi-masuk lg:mt-[22px]">
                @include('layouts._flash')
                @yield('isi')
            </div>
        </div>
    </div>
@else
    <main class="@yield('main-class', 'flex min-h-screen items-center justify-center bg-canvas p-4')">
        @include('layouts._flash')
        @yield('isi')
    </main>
@endauth

@stack('scripts')
</body>
</html>
