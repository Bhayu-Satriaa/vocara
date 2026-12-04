@extends('layouts.app')

@section('judul', 'Pasien Hari Ini')
@section('crumb', 'Dokter / Pasien hari ini')

@section('isi')
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-bold tracking-tight text-ink max-[820px]:text-2xl">Pasien Hari Ini</h1>
                <p class="text-sm text-muted">
                    {{ $dokter->poli?->nama ?? 'Poli' }} &bull; {{ $dokter->user?->name }} &bull;
                    {{ today()->locale('id')->translatedFormat('l, d F Y') }}
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('dokter.riwayat') }}"
                   class="inline-flex h-9 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-semibold text-muted hover:text-ink shadow-xs no-underline">
                    Riwayat rekam medis
                </a>
                <a href="{{ route('dokter.scan') }}"
                   class="inline-flex h-9 items-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-semibold text-white transition-all hover:bg-primary-hover shadow-xs no-underline">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                    Scan QR pasien
                </a>
            </div>
        </div>

        {{-- Statistik --}}
        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 shadow-xs">
                <span class="text-xs font-medium text-amber-900">Menunggu</span>
                <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $statistik['menunggu'] }}</p>
                <span class="text-[11px] text-amber-700">Belum masuk ruang periksa</span>
            </div>
            <div class="rounded-2xl border border-blue-200/80 bg-blue-50/50 p-4 shadow-xs">
                <span class="text-xs font-medium text-blue-900">Sedang diperiksa</span>
                <p class="mt-2 text-2xl font-bold tracking-tight text-blue-950">{{ $statistik['diperiksa'] }}</p>
                <span class="text-[11px] text-blue-700">Catatan SOAP belum disimpan</span>
            </div>
            <div class="rounded-2xl border border-indigo-200/80 bg-indigo-50/50 p-4 shadow-xs">
                <span class="text-xs font-medium text-indigo-900">Di farmasi</span>
                <p class="mt-2 text-2xl font-bold tracking-tight text-indigo-950">{{ $statistik['farmasi'] }}</p>
                <span class="text-[11px] text-indigo-700">Menunggu obat disiapkan</span>
            </div>
            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-4 shadow-xs">
                <span class="text-xs font-medium text-emerald-900">Selesai</span>
                <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950">{{ $statistik['selesai'] }}</p>
                <span class="text-[11px] text-emerald-700">Dari {{ $statistik['total'] }} kunjungan hari ini</span>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('dokter.pasien.index') }}"
              class="flex flex-wrap items-center gap-2.5 rounded-2xl border border-line bg-surface p-3.5 shadow-xs">
            <div class="relative min-w-[200px] flex-1">
                <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama pasien atau no. RM..."
                       class="h-9 w-full rounded-xl border border-line bg-canvas pl-9 pr-3 text-xs text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                <svg class="absolute left-3 top-2.5 text-muted" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-line bg-canvas px-3 text-xs text-ink focus:border-primary focus:outline-none">
                <option value="aktif" @selected($filterStatus === 'aktif')>Aktif (menunggu / diperiksa)</option>
                <option value="semua" @selected($filterStatus === 'semua')>Semua status</option>
                <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                <option value="diperiksa" @selected($filterStatus === 'diperiksa')>Diperiksa</option>
                <option value="farmasi" @selected($filterStatus === 'farmasi')>Farmasi</option>
                <option value="pembayaran" @selected($filterStatus === 'pembayaran')>Pembayaran</option>
                <option value="selesai" @selected($filterStatus === 'selesai')>Selesai</option>
            </select>
            <button type="submit" class="h-9 rounded-xl bg-slate-100 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                Filter
            </button>
            @if ($searchQuery !== '' || $filterStatus !== 'aktif')
                <a href="{{ route('dokter.pasien.index') }}" class="px-1 text-xs text-muted hover:text-red-600 no-underline">Reset</a>
            @endif
        </form>

        {{-- Tabel --}}
        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-canvas text-muted">
                        <tr>
                            <th class="w-16 px-4 py-3 text-center font-semibold">Antrean</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Jadwal</th>
                            <th class="px-4 py-3 font-semibold">Keluhan awal</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($kunjungan as $item)
                            @php
                                $badge = [
                                    'booking' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'diperiksa' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'farmasi' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'pembayaran' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'batal' => 'bg-red-50 text-red-700 border-red-200',
                                ][$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary-soft font-mono text-sm font-bold text-primary">
                                        {{ $item->no_antrian ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="text-[13px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                                    <p class="mt-0.5 font-mono text-faint">
                                        {{ $item->patient->no_rm }} &bull;
                                        {{ $item->patient->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                        @if ($item->patient->tgl_lahir)
                                            &bull; {{ $item->patient->tgl_lahir->age }} th
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-mono font-medium text-ink">{{ $item->jam ? substr($item->jam, 0, 5) : '-' }} WITA</p>
                                    <p class="text-[11px] text-faint">{{ $item->poli?->nama ?? '-' }}</p>
                                </td>
                                <td class="max-w-xs px-4 py-3.5 text-muted">
                                    <span class="italic line-clamp-2">{{ $item->keluhan_awal ?: 'Tidak dicatat' }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $badge }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($item->status === 'menunggu')
                                        <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3 text-[11.5px] font-semibold text-white hover:bg-primary-hover shadow-xs">
                                                Mulai periksa
                                            </button>
                                        </form>
                                    @elseif ($item->status === 'diperiksa')
                                        <a href="{{ route('dokter.kunjungan.show', $item) }}"
                                           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-primary px-3 text-[11.5px] font-semibold text-white hover:bg-primary-hover shadow-xs no-underline">
                                            Lanjutkan
                                        </a>
                                    @else
                                        <a href="{{ route('dokter.kunjungan.show', $item) }}"
                                           class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line px-3 text-[11.5px] font-semibold text-muted hover:text-ink no-underline">
                                            Lihat rekam medis
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-muted">
                                    <svg class="mx-auto mb-2 text-faint" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                    <p class="text-sm font-medium text-ink">Belum ada pasien yang sesuai</p>
                                    <p class="mt-0.5 text-xs text-faint">Pasien muncul di sini setelah petugas memverifikasi kedatangan (check-in).</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($kunjungan->hasPages())
                <div class="border-t border-line bg-canvas px-4 py-3">{{ $kunjungan->links() }}</div>
            @endif
        </div>
    </div>
@endsection
