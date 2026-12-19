@extends('layouts.app')

@section('judul', 'Dashboard Dokter')
@section('crumb', 'Dashboard dokter')

@section('isi')
    <div class="mb-8 flex items-start justify-between gap-6 max-[640px]:flex-col">
        <div>
            <h1 class="mb-1.5 text-[30px] leading-tight font-bold tracking-tight text-ink max-[820px]:text-2xl">
                Dashboard dokter
            </h1>
            <p class="text-sm text-muted">
                Selamat datang, {{ $user->name }}.
                @if ($dokterData)
                    &middot; {{ $dokterData['doctor']->poli?->nama ?? 'Poli' }}
                    @if ($dokterData['doctor']->spesialisasi)
                        ({{ $dokterData['doctor']->spesialisasi }})
                    @endif
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('dokter.riwayat') }}"
               class="inline-flex h-[38px] shrink-0 items-center gap-2 whitespace-nowrap rounded-[9px] border border-line bg-surface px-3.5 text-[13.5px] font-semibold text-muted no-underline hover:text-ink">
                Riwayat rekam medis
            </a>
            <a href="{{ route('dokter.scan') }}"
               class="inline-flex h-[38px] shrink-0 items-center gap-2 whitespace-nowrap rounded-[9px] border border-line bg-surface px-3.5 text-[13.5px] font-semibold text-muted no-underline hover:text-ink">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                Scan QR pasien
            </a>
            <a href="{{ route('dokter.antrean.index') }}"
               class="inline-flex h-[38px] shrink-0 items-center gap-2 whitespace-nowrap rounded-[9px] bg-primary px-3.5 text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Buka Antrean Pasien
            </a>
        </div>
    </div>

    @if (! $dokterData)
        <div class="rounded-[14px] border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
            <p class="font-semibold">Profil dokter belum tertaut</p>
            <p class="mt-1 text-amber-800">
                Akun ini memiliki role <span class="font-mono font-semibold">dokter</span>, tetapi belum terhubung ke data poli/dokter di tabel <span class="font-mono">doctors</span>. Hubungi admin untuk menautkan profil praktik.
            </p>
        </div>
    @else
        {{-- Ringkasan Statistik Hari Ini --}}
        <div class="mb-6 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <div class="rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Total Pasien Hari Ini</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-ink">{{ $dokterData['stats']['total'] }}</p>
                <span class="text-[11px] text-faint">Sudah check-in</span>
            </div>

            <div class="rounded-[14px] border border-amber-200/80 bg-amber-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-amber-900">Menunggu</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $dokterData['stats']['menunggu'] }}</p>
                <span class="text-[11px] text-amber-700">Siap dipanggil/diperiksa</span>
            </div>

            <div class="rounded-[14px] border border-blue-200/80 bg-blue-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-blue-900">Sedang Diperiksa</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-blue-950">{{ $dokterData['stats']['diperiksa'] }}</p>
                <span class="text-[11px] text-blue-700">Dalam ruang konsultasi</span>
            </div>

            <div class="rounded-[14px] border border-emerald-200/80 bg-emerald-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-emerald-900">Selesai Diperiksa</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950">{{ $dokterData['stats']['selesai'] }}</p>
                <span class="text-[11px] text-emerald-700">Lanjut farmasi / pembayaran</span>
            </div>
        </div>

        {{-- Daftar Pasien Berikutnya --}}
        <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-[17px] font-semibold tracking-tight text-ink">Antrean Pasien Aktif Hari Ini</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Pasien yang sedang diperiksa atau menunggu giliran di {{ $dokterData['doctor']->poli?->nama ?? 'poli Anda' }}.</p>
                </div>
                <a href="{{ route('dokter.antrean.index') }}" class="text-[13px] font-semibold text-primary no-underline hover:underline">
                    Lihat semua &rarr;
                </a>
            </div>

            @if ($dokterData['berikutnya']->isEmpty())
                <div class="mt-5 rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-sm text-muted">
                    Belum ada pasien aktif dalam antrean hari ini.
                </div>
            @else
                <ul class="mt-5 divide-y divide-line-soft">
                    @foreach ($dokterData['berikutnya'] as $item)
                        <li class="flex flex-wrap items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                            <div class="flex items-center gap-3.5">
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-primary-soft font-mono text-sm font-bold text-primary">
                                    #{{ $item->no_antrian ?? '-' }}
                                </span>
                                <div>
                                    <p class="text-sm font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-faint">
                                        {{ $item->patient->no_rm }} &middot; Jam {{ substr((string) $item->jam, 0, 5) }}
                                    </p>
                                    @if ($item->keluhan_awal)
                                        <p class="mt-0.5 text-xs text-muted line-clamp-1">Keluhan: {{ $item->keluhan_awal }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $item->status === 'diperiksa' ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-amber-200 bg-amber-50 text-amber-700' }}">
                                    {{ $item->status }}
                                </span>

                                @if ($item->status === 'menunggu')
                                    <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex h-8 items-center gap-1.5 rounded-[9px] bg-primary px-3 text-xs font-semibold text-white hover:bg-primary-hover">
                                            Mulai Periksa
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('dokter.kunjungan.periksa', $item) }}"
                                       class="inline-flex h-8 items-center rounded-[9px] border border-blue-200 bg-blue-50 px-3 text-xs font-semibold text-blue-700 no-underline hover:bg-blue-100">
                                        Lanjutkan Periksa
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
@endsection
