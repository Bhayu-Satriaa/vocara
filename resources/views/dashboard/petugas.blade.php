@extends('layouts.app')

@section('judul', 'Dashboard Petugas')

@section('isi')
    @php
        $stats = $petugasData['stats'] ?? [
            'menunggu' => 0,
            'booking_pending' => 0,
            'belum_verifikasi' => 0,
        ];
        $antrean = $petugasData['antrean'] ?? collect();
    @endphp

    <div class="mb-8 flex items-start justify-between gap-6 max-[640px]:flex-col">
        <div>
            <h1 class="mb-1.5 text-[30px] leading-tight font-bold tracking-tight max-[820px]:text-2xl">
                Dashboard petugas pendaftaran / kasir
            </h1>
            <p class="text-sm text-muted">Selamat datang, {{ $user->name }}.</p>
        </div>
        <div class="flex shrink-0 items-center gap-2.5">
            <a href="{{ route('petugas.pasien.create') }}"
               class="inline-flex h-[38px] items-center gap-2 rounded-[9px] border border-line bg-surface px-3.5 text-[13.5px] font-semibold text-ink no-underline hover:bg-slate-50">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                Pasien Baru
            </a>
            <a href="{{ route('petugas.scan') }}"
               class="inline-flex h-[38px] items-center gap-2 rounded-[9px] bg-primary px-3.5 text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                Scan QR pasien
            </a>
        </div>
    </div>

    {{-- Ringkasan Loket Hari Ini --}}
    <div class="mb-6 grid grid-cols-1 gap-3.5 sm:grid-cols-3">
        <a href="{{ route('petugas.antrean.index') }}"
           class="block rounded-[14px] border border-line bg-surface p-4 no-underline shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-primary/40">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted">Antrean Menunggu</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-accent-soft text-accent">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-ink">{{ $stats['menunggu'] }}</p>
            <span class="text-[11px] text-faint">Pasien siap dipanggil hari ini</span>
        </a>

        <a href="{{ route('petugas.antrean.index') }}#booking"
           class="block rounded-[14px] border border-indigo-200/80 bg-indigo-50/40 p-4 no-underline shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-indigo-300">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-indigo-900">Booking Online</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4"/><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-indigo-950">{{ $stats['booking_pending'] }}</p>
            <span class="text-[11px] text-indigo-700">Menunggu konfirmasi kedatangan</span>
        </a>

        <a href="{{ route('petugas.verifikasi.index') }}"
           class="block rounded-[14px] border border-amber-200/80 bg-amber-50/40 p-4 no-underline shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-amber-300">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-amber-900">Verifikasi KTP</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 11 2 2 4-4"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $stats['belum_verifikasi'] }}</p>
            <span class="text-[11px] text-amber-700">Data diri belum dicocokkan KTP</span>
        </a>
    </div>

    <div class="grid items-start gap-6 max-[1080px]:grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Antrean Aktif Hari Ini --}}
        <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold tracking-tight">Antrean aktif hari ini</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Daftar kunjungan berjalan di loket dan poli</p>
                </div>
                <a href="{{ route('petugas.antrean.index') }}"
                   class="shrink-0 text-[13px] font-semibold text-primary no-underline hover:underline">
                    Lihat semua &rarr;
                </a>
            </div>

            @if ($antrean->isEmpty())
                <div class="mt-5 rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-8 text-center">
                    <p class="text-sm font-medium text-ink">Belum ada antrean aktif hari ini.</p>
                    <p class="mt-1 text-[13px] text-muted">
                        Scan kartu QR pasien saat tiba atau daftarkan pasien walk-in baru.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                        <a href="{{ route('petugas.scan') }}"
                           class="inline-flex h-[34px] items-center rounded-lg bg-primary px-3 text-xs font-semibold text-white no-underline hover:bg-primary-hover">
                            Scan QR Pasien
                        </a>
                        <a href="{{ route('petugas.pasien.create') }}"
                           class="inline-flex h-[34px] items-center rounded-lg border border-line bg-surface px-3 text-xs font-semibold text-ink no-underline hover:bg-slate-50">
                            Daftarkan Walk-in
                        </a>
                    </div>
                </div>
            @else
                <ul class="mt-5 divide-y divide-line-soft">
                    @foreach ($antrean as $visit)
                        @php
                            $badgeClass = match ($visit->status) {
                                'diperiksa' => 'bg-blue-100 text-blue-800',
                                'pembayaran' => 'bg-emerald-100 text-emerald-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                            $badgeLabel = match ($visit->status) {
                                'diperiksa' => 'Diperiksa',
                                'pembayaran' => 'Pembayaran',
                                default => 'Menunggu',
                            };
                        @endphp
                        <li class="flex items-center justify-between gap-3.5 py-3.5 first:pt-0 last:pb-0">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-accent-soft text-sm font-bold text-primary">
                                    #{{ $visit->no_antrian ?? '-' }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">
                                        {{ $visit->patient?->nama_lengkap ?? 'Pasien' }}
                                    </p>
                                    <p class="truncate text-xs text-muted">
                                        {{ $visit->poli?->nama ?? 'Poli' }}
                                        @if ($visit->doctor?->user?->name)
                                            &middot; {{ $visit->doctor->user->name }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-semibold {{ $badgeClass }}">
                                {{ $badgeLabel }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Scan QR Pasien --}}
        <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <span class="mb-3.5 flex h-11 w-11 items-center justify-center rounded-[11px] bg-accent-soft text-accent">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
            </span>
            <h2 class="text-[17px] font-semibold tracking-tight">Scan QR pasien</h2>
            <p class="mt-2 mb-4 text-[13.5px] text-muted">
                Pindai QR pada kartu pasien, lalu tempel hasilnya di sini. Setiap pemindaian tercatat di sistem.
            </p>
            <a href="{{ route('petugas.scan') }}"
               class="flex h-[38px] w-full items-center justify-center rounded-[9px] bg-primary text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                Cari pasien
            </a>
            <p class="mt-3.5 text-xs text-faint">
                Pemindai kamera belum dibuat — sementara token diketik atau ditempel dari hasil scan HP.
            </p>
        </section>
    </div>
@endsection
