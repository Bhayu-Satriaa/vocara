@extends('layouts.app')

@section('judul', 'Daftar Resep')
@section('crumb', 'Daftar resep')

@section('isi')
    @php
        $kpi = [
            ['label' => 'Total resep', 'nilai' => $statistik['total'], 'unit' => 'resep', 'note' => 'Masuk hari ini'],
            ['label' => 'Resep menunggu', 'nilai' => $statistik['menunggu'], 'unit' => 'resep', 'note' => 'Belum disiapkan'],
            ['label' => 'Sedang disiapkan', 'nilai' => $statistik['disiapkan'], 'unit' => 'resep', 'note' => 'Di meja racik'],
            ['label' => 'Selesai hari ini', 'nilai' => $statistik['selesai_hari_ini'], 'unit' => 'resep', 'note' => 'Siap diserahkan'],
        ];

        $tautanStatus = function (string $nilai) use ($searchQuery, $filterPoli, $filterTanggal, $filterDokter) {
            return route('apoteker.resep.index', array_filter([
                'status' => $nilai,
                'q' => $searchQuery !== '' ? $searchQuery : null,
                'poli' => $filterPoli,
                'tanggal' => $filterTanggal !== '' ? $filterTanggal : null,
                'dokter' => $filterDokter,
            ], fn ($v) => $v !== null && $v !== ''));
        };
        $tabAktif = 'bg-primary-soft text-primary';
        $tabBiasa = 'border border-line bg-surface text-muted hover:text-ink';
        $statusAktif = $filterStatus === 'aktif' ? 'semua' : $filterStatus;
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Daftar resep</h1>
        <p class="page-sub">Resep masuk dari dokter.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($kpi as $k)
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @if ($loop->first)
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        @elseif ($loop->index === 1)
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        @elseif ($loop->index === 2)
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6"/></svg>
                        @else
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                        @endif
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
            @foreach (['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disiapkan' => 'Disiapkan', 'selesai' => 'Selesai'] as $nilai => $label)
                <a href="{{ $tautanStatus($nilai) }}"
                   class="{{ $statusAktif === $nilai ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">
                    {{ $label }} ({{ $jumlahTab[$nilai] }})
                </a>
            @endforeach
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('apoteker.resep.index') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="status" value="{{ $filterStatus }}">
            <label class="relative block w-full sm:min-w-0 sm:flex-1 sm:max-w-[280px]">
                <span class="sr-only">Cari resep</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari nama pasien atau No. resep..." oninput="clearTimeout(window.__qT); const el = this; window.__qT = setTimeout(() => el.form.submit(), 500)" class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <select name="poli" aria-label="Filter poli" onchange="this.form.submit()" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <option value="">Semua poli</option>
                @foreach ($daftarPoli as $poli)
                    <option value="{{ $poli->id }}" @selected((int) $filterPoli === $poli->id)>{{ $poli->nama }}</option>
                @endforeach
            </select>
            <select name="dokter" aria-label="Filter dokter" onchange="this.form.submit()" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <option value="">Semua dokter</option>
                @foreach ($daftarDokter as $dok)
                    <option value="{{ $dok->id }}" @selected((int) $filterDokter === $dok->id)>{{ $dok->user->name }} — {{ $dok->poli?->nama ?? 'Poli' }}</option>
                @endforeach
            </select>
            <select name="tanggal" aria-label="Filter tanggal" onchange="this.form.submit()" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <option value="hari_ini" @selected($filterTanggal === 'hari_ini')>Hari ini</option>
                <option value="" @selected($filterTanggal === '')>7 hari terakhir</option>
            </select>
            <button type="submit" class="btn-primary h-10 flex-1 justify-center px-4 sm:flex-none">Filter</button>
        </form>

        {{-- Tabel desktop --}}
        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full min-w-[880px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">No. resep</th>
                        <th class="px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">Dokter</th>
                        <th class="px-4 py-3 font-semibold">Resep</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($resep as $item)
                        @php
                            $kode = 'RSP-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
                            $obatPertama = $item->items->first();
                            [$pill, $label] = match ($item->status) {
                                'menunggu' => ['pill-amber', 'Menunggu'],
                                'disiapkan' => ['pill-primary', 'Disiapkan'],
                                'selesai' => ['pill-green', 'Selesai'],
                                default => ['pill-neutral', ucfirst((string) $item->status)],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <p class="font-mono text-[13px] font-semibold text-ink">{{ $kode }}</p>
                                <p class="text-[11.5px] text-muted">{{ $item->created_at?->format('H.i') }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="cell-strong">{{ $item->visit->patient->nama_lengkap }}</p>
                                <p class="cell-muted">{{ $item->visit->patient->no_rm ?? 'RM belum terbit' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-[13px] font-medium text-ink">{{ $item->visit->doctor?->user?->name ?? '—' }}</p>
                                <p class="cell-muted">{{ $item->visit->poli?->nama ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($obatPertama)
                                    <p class="text-[13px] font-semibold text-ink">{{ $obatPertama->nama_obat ?: $obatPertama->medicine?->nama }}</p>
                                    <p class="cell-muted">{{ $item->items->count() }} obat · {{ $obatPertama->dosis ?: 'dosis —' }} · {{ $obatPertama->aturan_pakai ?: 'aturan pakai —' }}</p>
                                @else
                                    <p class="text-[13px] text-muted">Belum ada obat</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5"><span class="{{ $pill }}">{{ $label }}</span></td>
                            <td class="px-4 py-3.5">
                                @if ($item->status === 'menunggu')
                                    <a href="{{ route('apoteker.resep.show', $item) }}" class="btn-primary btn-sm">Proses</a>
                                @else
                                    <a href="{{ route('apoteker.resep.show', $item) }}" aria-label="Detail {{ $kode }}"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-[13px] text-muted">
                                Tidak ada resep pada filter ini. Resep muncul setelah dokter menyimpan pemeriksaan dengan obat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="mt-4 space-y-2.5 md:hidden">
            @forelse ($resep as $item)
                @php
                    $kode = 'RSP-'.str_pad((string) $item->id, 4, '0', STR_PAD_LEFT);
                    $obatPertama = $item->items->first();
                    [$pill, $label] = match ($item->status) {
                        'menunggu' => ['pill-amber', 'Menunggu'],
                        'disiapkan' => ['pill-primary', 'Disiapkan'],
                        'selesai' => ['pill-green', 'Selesai'],
                        default => ['pill-neutral', ucfirst((string) $item->status)],
                    };
                @endphp
                <div class="rounded-[12px] border border-line p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <span class="pill-primary font-mono">{{ $kode }}</span>
                        <span class="{{ $pill }} shrink-0">{{ $label }}</span>
                    </div>
                    <p class="mt-2 truncate text-[14px] font-semibold text-ink">{{ $item->visit->patient->nama_lengkap }}</p>
                    <p class="text-[12px] text-muted">
                        {{ $item->visit->patient->no_rm ?? 'RM belum terbit' }} · {{ $item->visit->doctor?->user?->name ?? '—' }} · {{ $item->visit->poli?->nama ?? '—' }}
                    </p>
                    @if ($obatPertama)
                        <p class="mt-2 text-[12.5px] font-semibold text-ink">{{ $obatPertama->nama_obat ?: $obatPertama->medicine?->nama }}</p>
                        <p class="text-[12px] text-muted">{{ $item->items->count() }} obat · {{ $obatPertama->aturan_pakai ?: 'aturan pakai —' }}</p>
                    @endif
                    @if ($item->status === 'menunggu')
                        <a href="{{ route('apoteker.resep.show', $item) }}" class="btn-primary btn-sm mt-3 w-full justify-center">Proses</a>
                    @endif
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada resep pada filter ini.</p>
            @endforelse
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $resep])
        </div>
    </div>
@endsection
