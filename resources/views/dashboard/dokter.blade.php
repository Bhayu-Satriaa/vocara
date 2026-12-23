@extends('layouts.app')

@section('judul', 'Dashboard Dokter')

@section('isi')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Dashboard dokter</h1>
            <p class="page-sub">
                Selamat datang, {{ $user->name }}@if ($dokterData && $dokterData['doctor']->poli) · {{ $dokterData['doctor']->poli->nama }}@endif @if ($dokterData && $dokterData['doctor']->spesialisasi) · {{ $dokterData['doctor']->spesialisasi }}@endif
            </p>
        </div>
        <a href="{{ route('dokter.antrean.index') }}" class="btn-primary w-full justify-center sm:w-auto">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Buka Antrean Pasien
        </a>
    </div>

    @if (! $dokterData)
        <div class="rounded-[14px] border border-amber-soft bg-amber-soft p-5 text-[13px] leading-[1.5] text-amber-ink">
            <p class="font-semibold">Profil dokter belum tertaut</p>
            <p class="mt-1">Akun ini memiliki role <span class="font-mono font-semibold">dokter</span>, tetapi belum terhubung ke data poli/dokter di tabel <span class="font-mono">doctors</span>. Hubungi admin untuk menautkan profil praktik.</p>
        </div>
    @else
        @php
            $stats = [
                ['label' => 'Total pasien hari ini', 'nilai' => $dokterData['stats']['total'], 'unit' => 'pasien', 'note' => 'Sudah check-in', 'ikon' => 'users', 'href' => route('dokter.antrean.index', ['status' => 'semua'])],
                ['label' => 'Menunggu', 'nilai' => $dokterData['stats']['menunggu'], 'unit' => 'pasien', 'note' => 'Siap dipanggil / diperiksa', 'ikon' => 'kalender', 'href' => route('dokter.antrean.index', ['status' => 'menunggu'])],
                ['label' => 'Sedang diperiksa', 'nilai' => $dokterData['stats']['diperiksa'], 'unit' => 'pasien', 'note' => 'Dalam ruang konsultasi', 'ikon' => 'dokter', 'href' => route('dokter.antrean.index', ['status' => 'diperiksa'])],
                ['label' => 'Selesai diperiksa', 'nilai' => $dokterData['stats']['selesai'], 'unit' => 'pasien', 'note' => 'Lanjut farmasi / pembayaran', 'ikon' => 'kotak', 'href' => route('dokter.antrean.index', ['status' => 'selesai_periksa'])],
            ];
        @endphp

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($stats as $s)
                <a href="{{ $s['href'] }}" class="kpi max-lg:min-h-[128px] max-lg:p-3.5 no-underline">
                    <div class="flex items-start justify-between gap-2">
                        <p class="kpi-label max-lg:text-[12.5px]">{{ $s['label'] }}</p>
                        <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                            @switch($s['ikon'])
                                @case('kalender')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                    @break
                                @case('dokter')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6a3 3 0 0 1-6 0V8"/></svg>
                                    @break
                                @case('kotak')
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                                    @break
                                @default
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            @endswitch
                        </span>
                    </div>
                    <p class="flex items-baseline gap-1.5">
                        <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $s['nilai'] }}</span>
                        <span class="kpi-unit max-lg:text-[12px]">{{ $s['unit'] }}</span>
                    </p>
                    <p class="kpi-note max-lg:text-[11px]">{{ $s['note'] }}</p>
                </a>
            @endforeach
        </div>

        <section class="card-lg mt-5 p-5 lg:p-6">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Antrean pasien aktif hari ini</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Pasien yang sedang diperiksa atau menunggu giliran di {{ $dokterData['doctor']->poli?->nama ?? 'poli Anda' }}.</p>
                </div>
                <a href="{{ route('dokter.antrean.index') }}" class="shrink-0 text-[12.5px] font-semibold text-primary no-underline hover:underline sm:rounded-lg sm:border sm:border-line sm:bg-surface sm:px-3 sm:py-1.5 sm:text-muted sm:hover:text-ink">Lihat semua</a>
            </div>

            {{-- Tabel desktop --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">No.</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Keluhan awal</th>
                            <th class="px-4 py-3 font-semibold">Jadwal</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($dokterData['berikutnya'] as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-[13px] font-bold text-ink">{{ $item->no_antrian !== null ? '#'.$item->no_antrian : '-' }}</td>
                                <td class="px-4 py-3">
                                    <p class="cell-strong">{{ $item->patient->nama_lengkap }}</p>
                                    <p class="cell-muted font-mono">{{ $item->patient->no_rm }}</p>
                                </td>
                                <td class="px-4 py-3 text-[13px] text-muted">{{ $item->keluhan_awal ?: '—' }}</td>
                                <td class="px-4 py-3 font-mono text-[13px] text-ink">{{ substr((string) $item->jam, 0, 5) }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $item->status === 'diperiksa' ? 'pill-primary' : 'pill-amber' }}">{{ $item->status === 'diperiksa' ? 'Diperiksa' : 'Menunggu' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item->status === 'menunggu')
                                        <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Mulai Periksa</button>
                                        </form>
                                    @else
                                        <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-primary btn-sm">Lanjutkan Periksa</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada pasien aktif dalam antrean hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <div class="mt-2 space-y-2.5 md:hidden">
                @forelse ($dokterData['berikutnya'] as $item)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="pill-primary font-mono">{{ $item->no_antrian !== null ? '#'.$item->no_antrian : '-' }}</span>
                                <span class="text-[12px] text-muted">{{ substr((string) $item->jam, 0, 5) }}</span>
                            </div>
                            <span class="{{ $item->status === 'diperiksa' ? 'pill-primary' : 'pill-amber' }}">{{ $item->status === 'diperiksa' ? 'Diperiksa' : 'Menunggu' }}</span>
                        </div>
                        <p class="mt-2 text-[14px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                        <p class="text-[12px] text-muted">{{ $item->patient->no_rm }} · {{ $item->keluhan_awal ?: '—' }}</p>
                        <div class="mt-3">
                            @if ($item->status === 'menunggu')
                                <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary btn-sm w-full justify-center">Mulai Periksa</button>
                                </form>
                            @else
                                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-primary btn-sm w-full justify-center">Lanjutkan Periksa</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-[13px] text-muted">Belum ada pasien aktif dalam antrean hari ini.</p>
                @endforelse
            </div>
        </section>
    @endif
@endsection
