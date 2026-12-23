@extends('layouts.app')

@section('judul', 'Resep Masuk')
@section('crumb', 'Resep masuk')

@section('isi')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-bold tracking-tight text-ink max-[820px]:text-2xl">Resep Masuk</h1>
                <p class="text-sm text-muted">Resep dari dokter 7 hari terakhir. Siapkan obat, serahkan, lalu cetak etiket.</p>
            </div>
            <a href="{{ route('apoteker.scan') }}"
               class="inline-flex h-9 items-center gap-2 rounded-xl bg-primary px-3.5 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs no-underline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                Scan QR serah obat
            </a>
        </div>

        <div class="grid grid-cols-2 gap-3.5 lg:grid-cols-4">
            <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-muted">Total Resep</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-ink">{{ $statistik['total'] }}</p>
                <span class="text-[11px] text-faint">Resep 7 hari terakhir</span>
            </div>

            <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-amber-900">Menunggu Disiapkan</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-amber-950">{{ $statistik['menunggu'] }}</p>
                <span class="text-[11px] text-amber-700">Belum disiapkan</span>
            </div>

            <div class="rounded-2xl border border-blue-200/80 bg-blue-50/50 p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-blue-900">Sedang Disiapkan</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-blue-950">{{ $statistik['disiapkan'] }}</p>
                <span class="text-[11px] text-blue-700">Obat sedang diracik</span>
            </div>

            <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/50 p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-emerald-900">Diserahkan Hari Ini</span>
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-950">{{ $statistik['selesai_hari_ini'] }}</p>
                <span class="text-[11px] text-emerald-700">Sudah diserahkan</span>
            </div>
        </div>

        <form method="GET" action="{{ route('apoteker.resep.index') }}"
              class="flex flex-wrap items-center gap-2.5 rounded-2xl border border-line bg-surface p-3.5 shadow-xs">
            <div class="relative min-w-[220px] flex-1">
                <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama pasien atau no. RM..."
                       class="h-9 w-full rounded-xl border border-line bg-canvas pl-9 pr-3 text-xs text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                <svg class="absolute left-3 top-2.5 text-muted" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-line bg-canvas px-3 text-xs text-ink focus:border-primary focus:outline-none">
                <option value="aktif" @selected($filterStatus === 'aktif')>Aktif (menunggu / disiapkan)</option>
                <option value="semua" @selected($filterStatus === 'semua')>Semua status</option>
                <option value="menunggu" @selected($filterStatus === 'menunggu')>Menunggu</option>
                <option value="disiapkan" @selected($filterStatus === 'disiapkan')>Disiapkan</option>
                <option value="selesai" @selected($filterStatus === 'selesai')>Selesai</option>
            </select>
            <select name="dokter" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-line bg-canvas px-3 text-xs text-ink focus:border-primary focus:outline-none">
                <option value="">Semua dokter</option>
                @foreach ($daftarDokter as $dokter)
                    <option value="{{ $dokter->id }}" @selected((int) $filterDokter === $dokter->id)>
                        {{ $dokter->user->name }}@if ($dokter->poli) — {{ $dokter->poli->nama }}@endif
                    </option>
                @endforeach
            </select>
            <button type="submit" class="h-9 rounded-xl bg-slate-100 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">Filter</button>
            @if ($searchQuery !== '' || $filterStatus !== 'aktif' || $filterDokter)
                <a href="{{ route('apoteker.resep.index') }}" class="px-1 text-xs text-muted hover:text-red-600 no-underline">Reset</a>
            @endif
        </form>

        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-canvas text-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Dokter</th>
                            <th class="px-4 py-3 text-center font-semibold">Jumlah obat</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($resep as $item)
                            @php
                                $badge = [
                                    'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'disiapkan' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                ][$item->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-ink">{{ $item->visit->tgl_kunjungan?->translatedFormat('d M Y') }}</p>
                                    <p class="font-mono text-[11px] text-faint">{{ $item->created_at?->format('H:i') }} WITA</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="text-[13px] font-semibold text-ink">{{ $item->visit->patient->nama_lengkap }}</p>
                                    <p class="font-mono text-[11px] text-faint">{{ $item->visit->patient->no_rm }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-ink">{{ $item->visit->doctor?->user?->name ?? '-' }}</p>
                                    <p class="text-[11px] text-faint">{{ $item->visit->poli?->nama }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="font-mono text-sm font-semibold text-ink">{{ $item->items->count() }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $badge }}">{{ $item->status }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('apoteker.resep.show', $item) }}"
                                       class="inline-flex h-8 items-center rounded-lg bg-primary px-3 text-[11.5px] font-semibold text-white hover:bg-primary-hover no-underline">
                                        Buka resep
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-muted">
                                    <p class="text-sm font-medium text-ink">Tidak ada resep pada filter ini</p>
                                    <p class="mt-0.5 text-xs text-faint">Resep muncul setelah dokter menyimpan pemeriksaan dengan obat.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($resep->hasPages())
                <div class="border-t border-line bg-canvas px-4 py-3">{{ $resep->links() }}</div>
            @endif
        </div>
    </div>
@endsection
