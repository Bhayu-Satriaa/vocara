@extends('layouts.app')

@section('judul', 'Daftar Pasien')
@section('crumb', 'Antrean pasien')

@section('isi')
    <div class="space-y-6">
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-bold tracking-tight text-ink max-[820px]:text-2xl">
                    Daftar Pasien
                </h1>
                <p class="text-sm text-muted">
                    @if ($doctor)
                        {{ $doctor->poli?->nama ?? 'Poli' }}
                        @if ($doctor->spesialisasi)
                            &middot; {{ $doctor->spesialisasi }}
                        @endif
                        &mdash; Kelola pasien yang sudah check-in dan mulai pemeriksaan medis.
                    @else
                        Daftar kunjungan pasien yang ditugaskan kepada Anda.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2.5 shrink-0">
                <a href="{{ route('dokter.riwayat') }}"
                   class="inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border border-line bg-surface px-3.5 text-xs font-semibold text-muted hover:text-ink shadow-xs no-underline">
                    Riwayat rekam medis
                </a>
                <a href="{{ route('dokter.scan') }}"
                   class="inline-flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-xl bg-primary px-3.5 text-xs font-semibold text-white transition-all hover:bg-primary-hover shadow-xs no-underline">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                    Scan QR pasien
                </a>
            </div>
        </div>

        @if (! $doctor)
            <div class="rounded-[14px] border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
                <p class="font-semibold">Profil dokter belum tertaut</p>
                <p class="mt-1 text-amber-800">
                    Akun Anda belum terhubung ke data dokter praktik. Hubungi admin untuk menautkan profil dokter Anda ke poli terkait.
                </p>
            </div>
        @else
            {{-- Kartu Statistik Ringkas --}}
            <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
                <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-muted">Total Kunjungan</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-ink">{{ $stats['total'] }}</p>
                    <span class="text-[11px] text-faint">Pada tanggal terpilih</span>
                </div>

                <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-amber-900">Menunggu</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $stats['menunggu'] }}</p>
                    <span class="text-[11px] text-amber-700">Siap diperiksa</span>
                </div>

                <div class="rounded-2xl border border-blue-200/80 bg-blue-50/50 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-blue-900">Diperiksa</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-blue-950">{{ $stats['diperiksa'] }}</p>
                    <span class="text-[11px] text-blue-700">Sedang ditangani</span>
                </div>

                <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-4 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-medium text-emerald-900">Selesai Periksa</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950">{{ $stats['selesai'] }}</p>
                    <span class="text-[11px] text-emerald-700">Farmasi / pembayaran / selesai</span>
                </div>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('dokter.antrean.index') }}"
                  class="flex flex-wrap items-center gap-2.5 rounded-2xl border border-line bg-surface p-3.5 shadow-xs">
                <div class="relative min-w-[200px] flex-1">
                    <input type="text" name="q" value="{{ $searchQuery }}"
                           placeholder="Cari nama pasien, no. RM, atau nomor antrean..."
                           class="h-9 w-full rounded-xl border border-line bg-canvas pl-9 pr-3 text-xs text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                    <svg class="absolute left-3 top-2.5 text-muted" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>

                <div class="w-full sm:w-auto">
                    <select name="status" onchange="this.form.submit()"
                            class="h-9 w-full rounded-xl border border-line bg-canvas px-3 text-xs text-ink focus:border-primary focus:outline-none">
                        <option value="aktif" @selected($filterStatus === 'aktif')>Aktif (Menunggu &amp; Diperiksa)</option>
                        <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                        <option value="diperiksa" @selected($filterStatus === 'diperiksa')>Sedang Diperiksa</option>
                        <option value="selesai_periksa" @selected($filterStatus === 'selesai_periksa')>Selesai Diperiksa</option>
                        <option value="semua" @selected($filterStatus === 'semua')>Semua Status</option>
                    </select>
                </div>

                <div class="w-full sm:w-auto">
                    <input type="date" name="tanggal" value="{{ $filterTanggal }}" onchange="this.form.submit()"
                           class="h-9 w-full rounded-xl border border-line bg-canvas px-3 text-xs text-ink focus:border-primary focus:outline-none">
                </div>

                <button type="submit"
                        class="h-9 rounded-xl bg-slate-100 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition-colors">
                    Filter
                </button>

                @if ($searchQuery !== '' || $filterStatus !== 'aktif' || $filterTanggal !== today()->toDateString())
                    <a href="{{ route('dokter.antrean.index') }}"
                       class="px-1 text-xs text-muted no-underline hover:text-red-600">
                        Reset
                    </a>
                @endif
            </form>

            {{-- Tabel Daftar Pasien --}}
            <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-line bg-canvas text-muted">
                            <tr>
                                <th class="w-16 px-4 py-3 text-center font-semibold">No.</th>
                                <th class="px-4 py-3 font-semibold">Pasien</th>
                                <th class="px-4 py-3 font-semibold">Keluhan Awal</th>
                                <th class="px-4 py-3 text-center font-semibold">Jadwal / Check-in</th>
                                <th class="px-4 py-3 text-center font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-soft">
                            @forelse ($kunjungan as $item)
                                @php
                                    $statusClasses = [
                                        'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'diperiksa' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'farmasi' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'pembayaran' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    ];
                                    $badgeClass = $statusClasses[$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft font-mono text-sm font-bold text-primary">
                                            #{{ $item->no_antrian ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="text-[13px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                                        <p class="mt-0.5 font-mono text-faint">
                                            {{ $item->patient->no_rm }}
                                            &bull; {{ $item->patient->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                            @if ($item->patient->tgl_lahir)
                                                &bull; {{ $item->patient->tgl_lahir->age }} thn
                                            @endif
                                        </p>
                                        @if ($item->patient->alergi)
                                            <p class="mt-1 inline-flex items-center rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-700">
                                                Alergi: {{ $item->patient->alergi }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 max-w-xs">
                                        @if ($item->keluhan_awal)
                                            <p class="text-ink line-clamp-2">{{ $item->keluhan_awal }}</p>
                                        @else
                                            <span class="text-faint italic">Tidak ada catatan keluhan awal</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="font-mono font-medium text-slate-700">
                                            {{ substr((string) $item->jam, 0, 5) }}
                                        </span>
                                        <span class="block text-[10.5px] text-faint">
                                            Check-in: {{ $item->checkin_at ? $item->checkin_at->format('H:i') : '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $badgeClass }}">
                                            {{ $item->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        @if ($item->status === 'menunggu')
                                            <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}" class="inline">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3 text-[11.5px] font-semibold text-white shadow-xs transition-colors hover:bg-primary-hover">
                                                    Mulai Periksa
                                                </button>
                                            </form>
                                        @elseif ($item->status === 'diperiksa')
                                            <a href="{{ route('dokter.kunjungan.periksa', $item) }}"
                                               class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 text-[11.5px] font-semibold text-blue-700 no-underline transition-colors hover:bg-blue-100">
                                                Lanjutkan Periksa
                                            </a>
                                        @else
                                            <a href="{{ route('dokter.kunjungan.periksa', $item) }}"
                                               class="inline-flex h-8 items-center rounded-lg border border-line bg-surface px-3 text-[11.5px] font-medium text-muted no-underline transition-colors hover:bg-slate-50 hover:text-ink">
                                                Lihat Rekam Medis
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-muted">
                                        Tidak ada pasien pada daftar antrean untuk filter saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($kunjungan->hasPages())
                    <div class="border-t border-line px-4 py-3">
                        {{ $kunjungan->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
