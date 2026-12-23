@extends('layouts.app')

@section('judul', 'Daftar Pasien')
@section('crumb', 'Antrean pasien')

@section('isi')
    @php
        $kpi = [
            ['label' => 'Total kunjungan', 'nilai' => $stats['total'], 'unit' => 'pasien', 'note' => 'Pada tanggal terpilih'],
            ['label' => 'Menunggu', 'nilai' => $stats['menunggu'], 'unit' => 'pasien', 'note' => 'Siap diperiksa'],
            ['label' => 'Sedang diperiksa', 'nilai' => $stats['diperiksa'], 'unit' => 'pasien', 'note' => 'Sedang ditangani'],
            ['label' => 'Selesai periksa', 'nilai' => $stats['selesai'], 'unit' => 'pasien', 'note' => 'Farmasi / pembayaran / selesai'],
        ];
        $tabStatus = [
            'aktif' => 'Aktif (Menunggu & Diperiksa)',
            'menunggu' => 'Menunggu',
            'diperiksa' => 'Sedang Diperiksa',
            'selesai_periksa' => 'Selesai Diperiksa',
            'semua' => 'Semua Status',
        ];
        $tautanStatus = fn (string $nilai) => route('dokter.antrean.index', array_filter([
            'status' => $nilai,
            'q' => $searchQuery !== '' ? $searchQuery : null,
            'tanggal' => $filterTanggal !== today()->toDateString() ? $filterTanggal : null,
        ], fn ($v) => $v !== null && $v !== ''));
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Daftar Pasien</h1>
        <p class="page-sub">
            @if ($doctor)
                {{ $doctor->poli?->nama ?? 'Poli' }}@if ($doctor->spesialisasi) · {{ $doctor->spesialisasi }}@endif — kelola pasien yang sudah check-in dan mulai pemeriksaan medis.
            @else
                Daftar kunjungan pasien yang ditugaskan kepada Anda.
            @endif
        </p>
    </div>

    @if (! $doctor)
        <div class="rounded-[14px] border border-amber-soft bg-amber-soft p-5 text-[13px] text-amber-ink">
            <p class="font-semibold">Profil dokter belum tertaut</p>
            <p class="mt-1 text-amber-800">
                Akun Anda belum terhubung ke data dokter praktik. Hubungi admin untuk menautkan profil dokter Anda ke poli terkait.
            </p>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($kpi as $k)
                <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                        <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                    </div>
                    <p class="flex items-baseline gap-1.5">
                        <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $k['nilai'] }}</span>
                        <span class="kpi-unit max-lg:text-[12px]">{{ $k['unit'] }}</span>
                    </p>
                    <p class="kpi-note max-lg:text-[11px]">{{ $k['note'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="card-lg mt-5 p-5 lg:p-6">
            {{-- Tab status --}}
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($tabStatus as $nilai => $label)
                    <a href="{{ $tautanStatus($nilai) }}"
                       class="{{ $filterStatus === $nilai || ($nilai === 'aktif' && ! in_array($filterStatus, array_keys($tabStatus), true)) ? 'bg-primary-soft text-primary' : 'border border-line bg-surface text-muted hover:text-ink' }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ route('dokter.antrean.index') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="status" value="{{ $filterStatus }}">
                <label class="relative block w-full sm:min-w-0 sm:flex-1 sm:max-w-[280px]">
                    <span class="sr-only">Cari pasien</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari nama atau No. RM..."
                           class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
                </label>
                <input type="date" name="tanggal" value="{{ $filterTanggal }}" aria-label="Tanggal kunjungan"
                       class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <button type="submit" class="btn-primary h-10 flex-1 justify-center px-4 sm:flex-none">Filter</button>
                <a href="{{ route('dokter.antrean.index') }}" class="btn-secondary h-10 flex-1 justify-center px-4 no-underline sm:flex-none">Reset</a>
            </form>

            {{-- Tabel desktop --}}
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">No.</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Keluhan awal</th>
                            <th class="px-4 py-3 font-semibold">Jadwal / Check-in</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($kunjungan as $item)
                            @php
                                [$pill, $label] = match ($item->status) {
                                    'menunggu' => ['pill-amber', 'Menunggu'],
                                    'diperiksa' => ['pill-primary', 'Diperiksa'],
                                    'farmasi' => ['pill-indigo', 'Farmasi'],
                                    'pembayaran' => ['pill-indigo', 'Pembayaran'],
                                    'selesai' => ['pill-green', 'Selesai'],
                                    default => ['pill-neutral', ucfirst((string) $item->status)],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-[13px] font-bold text-ink">{{ $item->no_antrian !== null ? '#'.$item->no_antrian : '-' }}</td>
                                <td class="px-4 py-3">
                                    <p class="cell-strong">{{ $item->patient->nama_lengkap }}</p>
                                    <p class="cell-muted font-mono">{{ $item->patient->no_rm }}</p>
                                    @if ($item->patient->alergi)
                                        <p class="mt-1 inline-flex items-center rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-700">Alergi: {{ $item->patient->alergi }}</p>
                                    @endif
                                </td>
                                <td class="max-w-xs px-4 py-3 text-[13px] text-ink">
                                    {{ $item->keluhan_awal ?: '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-mono text-[13px] text-ink">{{ $item->tgl_kunjungan?->format('d/m') }} {{ substr((string) $item->jam, 0, 5) }}</p>
                                    <p class="text-[11.5px] text-muted">Check-in {{ $item->checkin_at?->format('H.i') ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                                <td class="px-4 py-3">
                                    @if ($item->status === 'menunggu')
                                        <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Mulai Periksa</button>
                                        </form>
                                    @elseif ($item->status === 'diperiksa')
                                        <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-primary btn-sm">Lanjutkan Periksa</a>
                                    @else
                                        <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-secondary btn-sm">Lihat Rekam Medis</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada pasien pada daftar antrean untuk filter saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu mobile --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($kunjungan as $item)
                    @php
                        [$pill, $label] = match ($item->status) {
                            'menunggu' => ['pill-amber', 'Menunggu'],
                            'diperiksa' => ['pill-primary', 'Diperiksa'],
                            'farmasi' => ['pill-indigo', 'Farmasi'],
                            'pembayaran' => ['pill-indigo', 'Pembayaran'],
                            'selesai' => ['pill-green', 'Selesai'],
                            default => ['pill-neutral', ucfirst((string) $item->status)],
                        };
                    @endphp
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="pill-primary font-mono">{{ $item->no_antrian !== null ? '#'.$item->no_antrian : '-' }}</span>
                            <span class="{{ $pill }}">{{ $label }}</span>
                        </div>
                        <p class="mt-2 text-[14px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                        <p class="text-[12px] text-muted">{{ $item->patient->no_rm }} · {{ $item->keluhan_awal ?: '—' }}</p>
                        <p class="mt-0.5 text-[12px] text-muted">Jadwal {{ $item->tgl_kunjungan?->format('d/m') }} {{ substr((string) $item->jam, 0, 5) }} · Check-in {{ $item->checkin_at?->format('H.i') ?? '-' }}</p>
                        @if ($item->patient->alergi)
                            <p class="mt-1 inline-flex items-center rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-700">Alergi: {{ $item->patient->alergi }}</p>
                        @endif
                        <div class="mt-3">
                            @if ($item->status === 'menunggu')
                                <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary btn-sm w-full justify-center">Mulai Periksa</button>
                                </form>
                            @elseif ($item->status === 'diperiksa')
                                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-primary btn-sm w-full justify-center">Lanjutkan Periksa</a>
                            @else
                                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-secondary btn-sm w-full justify-center">Lihat Rekam Medis</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada pasien pada daftar antrean untuk filter saat ini.</p>
                @endforelse
            </div>

            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $kunjungan])
            </div>
        </div>
    @endif
@endsection
