@extends('layouts.app')

@section('judul', 'Dashboard Petugas')

@section('isi')
    @php
        $stats = $petugasData['stats'] ?? ['menunggu' => 0, 'booking_pending' => 0, 'belum_verifikasi' => 0, 'scan_hari_ini' => 0];
        $antrean = $petugasData['antrean'] ?? collect();
        $booking = $petugasData['booking'] ?? collect();

        $ringkas = [
            ['label' => 'Antrean menunggu', 'nilai' => $stats['menunggu'], 'ikon' => 'antrean', 'href' => route('petugas.antrean.index'), 'warna' => 'bg-amber-soft text-amber-ink', 'ket' => 'Pasien siap dipanggil hari ini'],
            ['label' => 'Booking online', 'nilai' => $stats['booking_pending'], 'ikon' => 'kalender', 'href' => route('petugas.booking.index'), 'warna' => 'bg-indigo-soft text-indigo-ink', 'ket' => 'Menunggu konfirmasi kedatangan'],
            ['label' => 'Belum verifikasi', 'nilai' => $stats['belum_verifikasi'], 'ikon' => 'user', 'href' => route('petugas.verifikasi.index'), 'warna' => 'bg-primary-soft text-primary', 'ket' => 'Data diri belum dicocokkan KTP'],
            ['label' => 'Scan QR hari ini', 'nilai' => $stats['scan_hari_ini'], 'ikon' => 'scan', 'href' => route('petugas.scan'), 'warna' => 'bg-green-soft text-green-ink', 'ket' => 'Pemindaian kartu pasien tercatat'],
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Dashboard petugas</h1>
            <p class="page-sub">Selamat datang, {{ $user->name }}. Pantau loket pendaftaran hari ini.</p>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <a href="{{ route('petugas.pasien.create') }}" class="btn-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                Pasien walk-in
            </a>
            <a href="{{ route('petugas.scan') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                Scan QR pasien
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($ringkas as $r)
            <a href="{{ $r['href'] }}" class="card flex items-center gap-3 p-4 no-underline hover:border-primary/40">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] {{ $r['warna'] }}">
                    @switch($r['ikon'])
                        @case('antrean')
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            @break
                        @case('kalender')
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            @break
                        @case('scan')
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                            @break
                        @default
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    @endswitch
                </span>
                <span class="min-w-0">
                    <span class="block text-[12px] leading-[1.4] text-muted">{{ $r['label'] }}</span>
                    <span class="block text-[22px] leading-[1.2] font-bold tracking-[-0.8px] text-ink">{{ $r['nilai'] }}</span>
                    <span class="block truncate text-[11.5px] text-faint max-lg:hidden">{{ $r['ket'] }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4">
            <section class="card-lg p-5 lg:p-6">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="section-title">Antrean hari ini</h2>
                        <p class="mt-0.5 text-[12.5px] text-muted">Daftar kunjungan berjalan di loket dan poli</p>
                    </div>
                    <a href="{{ route('petugas.antrean.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Lihat semua &rarr;</a>
                </div>

                @forelse ($antrean as $visit)
                    @php
                        [$pill, $label] = match ($visit->status) {
                            'diperiksa' => ['pill-primary', 'Diperiksa'],
                            'pembayaran' => ['pill-green', 'Pembayaran'],
                            default => ['pill-amber', 'Menunggu'],
                        };
                    @endphp
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft py-3 last:border-0 last:pb-0">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-primary-soft text-[12px] font-bold text-primary">#{{ $visit->no_antrian ?? '-' }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $visit->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="truncate text-[12px] text-muted">{{ $visit->poli?->nama ?? 'Poli' }}@if ($visit->doctor?->user?->name) · {{ $visit->doctor->user->name }}@endif</p>
                            </div>
                        </div>
                        <span class="{{ $pill }} shrink-0">{{ $label }}</span>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-line bg-slate-50 px-4 py-8 text-center">
                        <p class="text-[13.5px] font-medium text-ink">Belum ada antrean aktif hari ini.</p>
                        <p class="mt-1 text-[12.5px] text-muted">Scan kartu QR pasien saat tiba atau daftarkan pasien walk-in baru.</p>
                        <div class="mt-4 flex flex-wrap justify-center gap-2.5">
                            <a href="{{ route('petugas.scan') }}" class="btn-primary btn-sm">Scan QR pasien</a>
                            <a href="{{ route('petugas.pasien.create') }}" class="btn-secondary btn-sm">Daftarkan walk-in</a>
                        </div>
                    </div>
                @endforelse
            </section>

            <section class="card-lg p-5 lg:p-6">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="section-title">Perlu konfirmasi</h2>
                        <p class="mt-0.5 text-[12.5px] text-muted">Booking online yang menunggu konfirmasi kedatangan</p>
                    </div>
                    <a href="{{ route('petugas.booking.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Konfirmasi booking &rarr;</a>
                </div>
                @forelse ($booking as $b)
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft py-3 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $b->patient?->nama_lengkap ?? 'Pasien' }}</p>
                            <p class="truncate text-[12px] text-muted">{{ $b->poli?->nama ?? 'Poli' }}@if ($b->doctor?->user?->name) · {{ $b->doctor->user->name }}@endif · {{ $b->tgl_kunjungan?->format('d/m/Y') }} {{ substr((string) $b->jam, 0, 5) }}</p>
                        </div>
                        <span class="pill-amber shrink-0">Booking</span>
                    </div>
                @empty
                    <p class="text-[13px] text-muted">Tidak ada booking online yang menunggu konfirmasi.</p>
                @endforelse
            </section>
        </div>

        <section class="card p-5">
            <span class="mb-3 flex h-11 w-11 items-center justify-center rounded-[11px] bg-primary-soft text-primary">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
            </span>
            <h2 class="section-title">Scan QR cepat</h2>
            <p class="mt-2 mb-4 text-[13px] leading-[1.5] text-muted">Pindai QR pada kartu pasien, lalu tempel hasilnya di halaman scan. Setiap pemindaian tercatat di sistem.</p>
            <a href="{{ route('petugas.scan') }}" class="btn-primary btn-lg">Cari pasien</a>
            <a href="{{ route('petugas.panggil.index') }}" class="btn-secondary btn-lg mt-2">Buka panggil antrean</a>
        </section>
    </div>
@endsection
