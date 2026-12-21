@extends('layouts.app')

@section('judul', 'Dashboard Apoteker')
@section('crumb', 'Dashboard apoteker')

@section('isi')
    @php
        $stats = $apotekerData['stats'] ?? ['menunggu' => 0, 'disiapkan' => 0, 'selesai_hari_ini' => 0, 'stok_menipis' => 0];
        $kpi = [
            ['label' => 'Resep menunggu', 'nilai' => $stats['menunggu'], 'unit' => 'resep', 'note' => 'Belum disiapkan', 'ikon' => 'users', 'href' => route('apoteker.resep.index', ['status' => 'menunggu'])],
            ['label' => 'Sedang disiapkan', 'nilai' => $stats['disiapkan'], 'unit' => 'resep', 'note' => 'Di meja racik', 'ikon' => 'dokumen', 'href' => route('apoteker.resep.index', ['status' => 'disiapkan'])],
            ['label' => 'Selesai hari ini', 'nilai' => $stats['selesai_hari_ini'], 'unit' => 'resep', 'note' => 'Siap diserahkan', 'ikon' => 'kotak', 'href' => route('apoteker.resep.index', ['status' => 'selesai', 'hari' => 'ini'])],
            ['label' => 'Stok menipis', 'nilai' => $stats['stok_menipis'], 'unit' => 'obat', 'note' => 'Di bawah stok minimum', 'ikon' => 'kalender', 'href' => route('apoteker.stok.index', ['status' => 'menipis'])],
        ];
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Dashboard apoteker</h1>
        <p class="page-sub">Selamat datang, {{ $user->name }}. Resep masuk dan tugas farmasi hari ini.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($kpi as $k)
            <a href="{{ $k['href'] }}" class="kpi max-lg:min-h-[128px] max-lg:p-3.5 no-underline">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @switch($k['ikon'])
                            @case('dokumen')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
                                @break
                            @case('kotak')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                                @break
                            @case('kalender')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                @break
                            @default
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        @endswitch
                    </span>
                </div>
                <p class="flex items-baseline gap-1.5">
                    <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $k['nilai'] }}</span>
                    <span class="kpi-unit max-lg:text-[12px]">{{ $k['unit'] }}</span>
                </p>
                <p class="kpi-note max-lg:text-[11px]">{{ $k['note'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="card-lg mt-5 p-5 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="section-title">Resep masuk terbaru</h2>
            <a href="{{ route('apoteker.resep.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline sm:rounded-lg sm:border sm:border-line sm:bg-surface sm:px-3 sm:py-1.5 sm:text-muted sm:hover:text-ink">Lihat semua resep</a>
        </div>

        @if ($apotekerData['resep']->isEmpty())
            <p class="mt-4 rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-[13px] text-muted">
                Belum ada resep yang perlu disiapkan.
            </p>
        @else
            <div class="mt-4 space-y-2.5">
                @foreach ($apotekerData['resep'] as $item)
                    @php
                        $kode = 'RSP-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
                        [$pill, $label] = match ($item->status) {
                            'menunggu' => ['pill-amber', 'Menunggu'],
                            'disiapkan' => ['pill-primary', 'Disiapkan'],
                            'selesai' => ['pill-green', 'Selesai'],
                            default => ['pill-neutral', ucfirst((string) $item->status)],
                        };
                    @endphp
                    <div class="rounded-[12px] border border-line px-4 py-3">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 truncate text-[14px] font-semibold text-ink">{{ $kode }} · {{ $item->visit->patient->nama_lengkap }}</p>
                            <span class="{{ $pill }} shrink-0">{{ $label }}</span>
                        </div>
                        <p class="mt-0.5 truncate text-[12.5px] text-muted">
                            {{ $item->visit->doctor?->user?->name ?? 'Dokter' }} · {{ $item->visit->poli?->nama ?? 'Poli' }} · {{ $item->created_at?->format('H.i') }}
                        </p>
                        @if ($item->status === 'menunggu')
                            <div class="mt-3 flex justify-end">
                                <a href="{{ route('apoteker.resep.show', $item) }}" class="btn-primary btn-sm w-full justify-center sm:w-auto">Proses</a>
                            </div>
                        @else
                            <div class="mt-1 flex justify-end">
                                <a href="{{ route('apoteker.resep.show', $item) }}" aria-label="Buka {{ $kode }}"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted no-underline hover:bg-slate-50 hover:text-ink">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
