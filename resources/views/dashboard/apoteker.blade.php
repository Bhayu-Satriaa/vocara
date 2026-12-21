@extends('layouts.app')

@section('judul', 'Dashboard Apoteker')
@section('crumb', 'Dashboard apoteker')

@section('isi')
    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-[28px] font-bold tracking-tight text-ink max-[820px]:text-2xl">
                Dashboard apoteker
            </h1>
            <p class="text-sm text-muted">
                Selamat datang, {{ $user->name }}.
            </p>
        </div>

        <a href="{{ route('apoteker.resep.index') }}"
           class="inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-xl bg-primary px-3.5 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs no-underline">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg>
            Buka Resep Masuk
        </a>
    </div>

    {{-- Ringkasan Statistik --}}
    <div class="mb-6 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        <a href="{{ route('apoteker.resep.index', ['status' => 'semua']) }}" class="block rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-primary/40 hover:shadow-[0_2px_8px_rgba(16,24,40,.08)] no-underline">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-muted">Total Resep</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-ink">{{ $apotekerData['stats']['total'] }}</p>
            <span class="text-[11px] text-faint">Resep 7 hari terakhir</span>
        </a>

        <a href="{{ route('apoteker.resep.index', ['status' => 'menunggu']) }}" class="block rounded-[14px] border border-amber-200/80 bg-amber-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-primary/40 hover:shadow-[0_2px_8px_rgba(16,24,40,.08)] no-underline">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-amber-900">Menunggu</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $apotekerData['stats']['menunggu'] }}</p>
            <span class="text-[11px] text-amber-700">Belum disiapkan</span>
        </a>

        <a href="{{ route('apoteker.resep.index', ['status' => 'disiapkan']) }}" class="block rounded-[14px] border border-blue-200/80 bg-blue-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-primary/40 hover:shadow-[0_2px_8px_rgba(16,24,40,.08)] no-underline">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-blue-900">Sedang Disiapkan</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-blue-950">{{ $apotekerData['stats']['disiapkan'] }}</p>
            <span class="text-[11px] text-blue-700">Obat sedang diracik</span>
        </a>

        <a href="{{ route('apoteker.resep.index', ['status' => 'selesai', 'hari' => 'ini']) }}" class="block rounded-[14px] border border-emerald-200/80 bg-emerald-50/50 p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)] transition hover:border-primary/40 hover:shadow-[0_2px_8px_rgba(16,24,40,.08)] no-underline">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-emerald-900">Diserahkan Hari Ini</span>
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950">{{ $apotekerData['stats']['selesai_hari_ini'] }}</p>
            <span class="text-[11px] text-emerald-700">Sudah diserahkan</span>
        </a>
    </div>

    {{-- Daftar Resep Aktif --}}
    <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-[17px] font-semibold tracking-tight text-ink">Resep Perlu Disiapkan</h2>
                <p class="mt-0.5 text-[13px] text-muted">Resep masuk terbaru yang belum diserahkan ke pasien.</p>
            </div>
            <a href="{{ route('apoteker.resep.index') }}" class="text-[13px] font-semibold text-primary no-underline hover:underline">
                Lihat semua &rarr;
            </a>
        </div>

        @if ($apotekerData['resep']->isEmpty())
            <div class="mt-5 rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-sm text-muted">
                Belum ada resep yang menunggu disiapkan.
            </div>
        @else
            <ul class="mt-5 divide-y divide-line-soft">
                @foreach ($apotekerData['resep'] as $item)
                    <li class="flex flex-wrap items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                        <div class="flex items-center gap-3.5">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-primary-soft text-primary">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-ink">{{ $item->visit->patient->nama_lengkap }}</p>
                                <p class="font-mono text-xs text-faint">
                                    @if ($item->visit->patient->no_rm)
                                        {{ $item->visit->patient->no_rm }} &middot;
                                    @endif
                                    {{ $item->items->count() }} obat &middot; {{ $item->visit->doctor?->user?->name ?? 'Dokter' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $item->status === 'disiapkan' ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-amber-200 bg-amber-50 text-amber-700' }}">
                                {{ $item->status }}
                            </span>
                            <a href="{{ route('apoteker.resep.show', $item) }}"
                               class="inline-flex h-8 items-center rounded-[9px] bg-primary px-3 text-xs font-semibold text-white no-underline hover:bg-primary-hover">
                                Buka Resep
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

@endsection
