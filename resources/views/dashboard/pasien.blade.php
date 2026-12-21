@extends('layouts.app')

@section('judul', 'Dashboard Pasien')
@section('crumb', 'Beranda')

@section('isi')
    @php
        // Hanya fitur yang rutenya benar-benar ada; item tanpa rute tidak ditampilkan.
        $layanan = [
            ['label' => 'Buat Janji Temu', 'sub' => 'Pilih poli, dokter, jam', 'href' => route('pasien.janji.index'), 'ikon' => 'kalender'],
            ['label' => 'Janji Saya', 'sub' => 'Cek & batalkan janji', 'href' => route('pasien.janji.saya'), 'ikon' => 'daftar'],
            ['label' => 'Kartu QR', 'sub' => 'QR untuk check-in', 'href' => route('pasien.qr'), 'ikon' => 'kartu'],
            ['label' => 'Data Diri', 'sub' => 'Profil anggota keluarga', 'href' => route('pasien.profil'), 'ikon' => 'user'],
            ['label' => 'Tanya Chatbot', 'sub' => 'Buat janji temu & FAQ', 'href' => route('pasien.chat'), 'ikon' => 'chat'],
        ];
        $janjiBerikut = $pasien ? ($ringkasan['janji']->first() ?? null) : null;
        $terakhir = $pasien ? $ringkasan['terakhir'] : null;
    @endphp

    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="page-title">Halo, {{ $user->name }}</h1>
            <p class="page-sub">
                @if ($pasien)
                    {{ $pasien->nama_lengkap }} &middot; RM {{ $pasien->no_rm ?? 'belum terbit' }}
                @else
                    Portal layanan mandiri pasien.
                @endif
            </p>
        </div>
        <p class="text-[13px] font-medium text-faint">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
    </div>

    @if ($pasien)
        @if ($peringatan)
            @php $visitPeringatan = $peringatan['visit']; @endphp
            <div role="status"
                 class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-[12px] border border-amber-soft bg-amber-soft px-4 py-3">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-surface text-amber-ink">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <div>
                        <p class="text-[14px] font-bold text-amber-ink">
                            {{ $peringatan['lewat'] ? 'Janji temu hari ini sudah lewat' : 'Janji temu sudah dekat' }}
                        </p>
                        <p class="mt-0.5 text-[13px] text-amber-ink">
                            {{ $visitPeringatan->doctor?->user?->name }} &middot; {{ $visitPeringatan->poli?->nama }} —
                            {{ $peringatan['tanggal_teks'] }}, pukul {{ substr((string) $visitPeringatan->jam, 0, 5) }}
                            ({{ $peringatan['sisa_teks'] }}).
                            @if ($peringatan['lewat'])
                                Segera hubungi petugas pendaftaran.
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ $peringatan['tautan'] }}"
                   class="inline-flex h-[34px] shrink-0 items-center rounded-[9px] border border-amber-soft bg-surface px-3 text-[12.5px] font-semibold text-amber-ink no-underline hover:bg-amber-50">
                    {{ $peringatan['tombol'] }}
                </a>
            </div>
        @endif

        {{-- Strip info: posisi pasien sekarang, tanpa perlu buka menu lain. --}}
        <div class="card mb-4 flex flex-wrap items-center gap-x-5 gap-y-1.5 px-4 py-3 text-[12.5px] text-muted">
            <span>Status: <span class="font-semibold {{ $pasien->sudahTerverifikasi() ? 'text-green-ink' : 'text-amber-ink' }}">{{ $pasien->sudahTerverifikasi() ? 'terverifikasi' : 'menunggu verifikasi KTP' }}</span></span>
            <span>Janji berikutnya: <span class="font-semibold text-ink">{{ $janjiBerikut ? $janjiBerikut->tgl_kunjungan->locale('id')->translatedFormat('D, j M').' · '.substr((string) $janjiBerikut->jam, 0, 5) : 'belum ada' }}</span></span>
            <span>Kunjungan terakhir: <span class="font-semibold text-ink">{{ $terakhir ? $terakhir->tgl_kunjungan->locale('id')->translatedFormat('j M Y') : 'belum ada' }}</span></span>
        </div>

        {{-- Hero: kartu layanan di kiri, kartu QR sebagai visual kanan-bawah (disembunyikan di bawah lg). --}}
        <div class="grid items-end gap-3.5 rounded-[16px] border border-line bg-slate-50 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_280px]">
            <div>
                <div class="grid grid-cols-2 gap-3 sm:gap-3.5 lg:grid-cols-3">
                    @foreach ($layanan as $item)
                        <a href="{{ $item['href'] }}"
                           class="flex min-h-[152px] flex-col items-center justify-center gap-2.5 rounded-[10px] border border-line bg-surface p-4 text-center no-underline shadow-[0_1px_2px_rgba(16,24,40,.04)] transition duration-150 hover:-translate-y-0.5 hover:border-primary focus-visible:border-primary focus-visible:outline-none">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-accent-soft text-primary">
                                @switch($item['ikon'])
                                    @case('daftar')
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                                        @break
                                    @case('kartu')
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                        @break
                                    @case('user')
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        @break
                                    @case('chat')
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        @break
                                    @default
                                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                @endswitch
                            </span>
                            <span class="block text-[13.5px] font-semibold leading-[1.35] text-ink">{{ $item['label'] }}</span>
                            <span class="mt-0.5 block text-[12px] leading-[1.4] text-muted">{{ $item['sub'] }}</span>
                        </a>
                    @endforeach
                </div>

                @if (! $pasien->sudahTerverifikasi())
                    <a href="{{ route('pasien.qr') }}"
                       class="mt-3.5 flex items-center justify-between gap-3 rounded-[10px] border border-line bg-surface px-4 py-3 no-underline shadow-[0_1px_2px_rgba(16,24,40,.04)] transition duration-150 hover:border-primary focus-visible:border-primary focus-visible:outline-none">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-soft text-amber-ink">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2 3 7v6c0 5 3.8 8.4 9 9 5.2-.6 9-4 9-9V7z"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[14px] font-bold leading-[1.3] text-ink">Verifikasi data dirimu</span>
                            <span class="mt-0.5 block text-[12px] leading-[1.4] text-muted">Cocokkan KTP di loket saat kunjungan pertama supaya booking online aktif.</span>
                        </span>
                        <svg class="shrink-0 text-faint" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                @endif
            </div>

            <div class="hidden self-end rounded-[10px] border border-line bg-surface p-4 text-center shadow-[0_1px_2px_rgba(16,24,40,.04)] lg:block">
                <div class="mx-auto flex w-fit rounded-[6px] bg-white p-1.5">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(120)->margin(0)->generate($pasien->qr_token) !!}
                </div>
                <p class="mt-2.5 font-mono text-[12px] font-semibold text-ink">{{ $pasien->no_rm ?? 'RM belum terbit' }}</p>
                <p class="mt-0.5 truncate text-[11px] text-muted">{{ $pasien->nama_lengkap }}</p>
            </div>
        </div>

        {{-- Ringkasan kunjungan + janji terdekat; angkanya dari ringkasanPasien(). --}}
        <section class="card-lg mt-4 p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-[15px] font-bold tracking-tight text-ink">Kunjungan &amp; janji</h2>
                <a href="{{ route('pasien.janji.saya') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Lihat semua</a>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-[10px] border border-line-soft bg-slate-50 px-3 py-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-[.06em] text-faint">Total kunjungan</p>
                    <p class="mt-1 text-[17px] font-bold text-ink">{{ $ringkasan['kunjungan'] }}</p>
                </div>
                <div class="rounded-[10px] border border-line-soft bg-slate-50 px-3 py-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-[.06em] text-faint">Bulan ini</p>
                    <p class="mt-1 text-[17px] font-bold text-ink">{{ $ringkasan['kunjunganBulanIni'] }}</p>
                </div>
                <div class="rounded-[10px] border border-line-soft bg-slate-50 px-3 py-2.5">
                    <p class="text-[11px] font-semibold uppercase tracking-[.06em] text-faint">Poli terakhir</p>
                    <p class="mt-1 truncate text-[13px] font-semibold text-ink">{{ $terakhir?->poli?->nama ?? 'belum ada' }}</p>
                </div>
            </div>

            @if ($ringkasan['janji']->isEmpty())
                <p class="mt-4 rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[12.5px] text-faint">
                    Belum ada janji mendatang.
                </p>
            @else
                <ul class="mt-4 divide-y divide-line-soft">
                    @foreach ($ringkasan['janji'] as $item)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-medium text-ink">
                                    {{ $item->patient->nama_lengkap }} &middot; {{ $item->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-[12px] text-muted">
                                    {{ $item->poli?->nama }} &middot;
                                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('D, j M') }} &middot;
                                    {{ substr((string) $item->jam, 0, 5) }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-[6px] px-2.5 py-1 text-[11px] font-semibold {{ $item->status === 'booking' ? 'bg-primary-soft text-primary' : 'bg-green-soft text-green-ink' }}">
                                {{ $item->status === 'booking' ? 'booking' : 'sudah check-in' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        <a href="{{ route('pasien.chat') }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-primary-soft bg-primary-soft px-5 py-4 no-underline">
            <span class="min-w-0">
                <span class="block text-[14px] font-semibold text-ink">Ada keluhan atau mau tanya layanan?</span>
                <span class="mt-0.5 block text-[12.5px] text-muted">Tanya chatbot Vocara untuk FAQ, saran poli, dan bantu buat janji temu.</span>
            </span>
            <span class="btn-primary btn-sm">Tanya chatbot</span>
        </a>
        <a href="{{ route('pasien.chat') }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-primary-soft bg-primary-soft px-5 py-4 no-underline">
            <span class="min-w-0">
                <span class="block text-[14px] font-semibold text-ink">Ada keluhan atau mau tanya layanan?</span>
                <span class="mt-0.5 block text-[12.5px] text-muted">Tanya chatbot Vocara untuk FAQ, saran poli, dan bantu buat janji temu.</span>
            </span>
            <span class="btn-primary btn-sm">Tanya chatbot</span>
        </a>
    @else
        {{-- State onboarding: profil belum lengkap --}}
        <div class="card p-8">
            <div class="max-w-xl">
                <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-soft text-amber-ink">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </span>
                <h2 class="text-[20px] font-bold text-ink">Lengkapi profil dulu</h2>
                <p class="mt-2 text-[14px] leading-relaxed text-slate-700">
                    Nomor WA wajib diisi supaya kartu QR dan booking bisa dipakai. Verifikasinya dilakukan
                    petugas saat kamu datang, bukan lewat OTP.
                </p>
                <div class="mt-6">
                    <a href="{{ route('pasien.profil') }}"
                       class="btn-primary">
                        Lengkapi profil
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection
