@extends('layouts.app')

@section('judul', 'Laporan & Log Aktivitas')

@section('isi')
    @php
        $totalRekap = [
            'total' => collect($rekap)->sum('total'),
            'lunas' => collect($rekap)->sum('lunas'),
            'belum' => collect($rekap)->sum('belum'),
        ];
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Laporan &amp; Log Aktivitas</h1>
        <p class="page-sub">Rekap kunjungan per poli dan penelusuran aktivitas pengguna.</p>
    </div>

    <div class="space-y-4">
        {{-- Panel Rekap kunjungan per poli --}}
        <section class="card-lg p-5 lg:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Rekap kunjungan per poli</h2>
                </div>
                <a href="{{ route('admin.laporan.ekspor', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary btn-sm">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                    Ekspor CSV
                </a>
            </div>

            <form method="GET" action="{{ route('admin.laporan.index') }}" class="mt-4 flex flex-wrap items-end gap-3">
                <label class="block">
                    <span class="label">Dari</span>
                    <input type="date" name="dari" value="{{ $dari }}" class="input h-[38px] w-[150px]">
                </label>
                <label class="block">
                    <span class="label">Sampai</span>
                    <input type="date" name="sampai" value="{{ $sampai }}" class="input h-[38px] w-[150px]">
                </label>
                @if ($aksi !== '')
                    <input type="hidden" name="aksi" value="{{ $aksi }}">
                @endif
                @if ($cari !== '')
                    <input type="hidden" name="cari" value="{{ $cari }}">
                @endif
                <button type="submit" class="btn-primary">Terapkan</button>
                <p class="pb-2.5 text-[12.5px] text-muted">Tanpa kunjungan batal.</p>
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Poli</th>
                            <th class="px-4 py-3 font-semibold">Total kunjungan</th>
                            <th class="px-4 py-3 font-semibold">Lunas</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Belum bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($rekap as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="cell-strong px-4 py-3">{{ $baris['poli'] }}</td>
                                <td class="px-4 py-3 text-[13px] font-semibold text-ink">{{ $baris['total'] }}</td>
                                <td class="px-4 py-3 text-[13px] text-muted">{{ $baris['lunas'] }}</td>
                                <td class="px-4 py-3 text-[13px] text-muted">{{ $baris['belum'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-[13px] text-muted">Belum ada kunjungan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($rekap) > 0)
                        <tfoot>
                            <tr class="border-t border-line">
                                <td class="px-4 py-3 text-[13px] font-bold text-ink">Total</td>
                                <td class="px-4 py-3 text-[13px] font-bold text-ink">{{ $totalRekap['total'] }}</td>
                                <td class="px-4 py-3 text-[13px] font-bold text-ink">{{ $totalRekap['lunas'] }}</td>
                                <td class="px-4 py-3 text-[13px] font-bold text-ink">{{ $totalRekap['belum'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        {{-- Panel Log aktivitas --}}
        <section class="card-lg p-5 lg:p-6">
            <h2 class="section-title">Log aktivitas</h2>

            <form method="GET" action="{{ route('admin.laporan.index') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
                <input type="hidden" name="dari" value="{{ $dari }}">
                <input type="hidden" name="sampai" value="{{ $sampai }}">
                <select name="aksi" aria-label="Filter aksi" class="h-10 rounded-[8px] border border-line bg-surface px-3 text-[13px] text-ink focus:border-primary focus:outline-none">
                    <option value="">Semua aksi</option>
                    @foreach ($opsiAksi as $opsi)
                        <option value="{{ $opsi }}" @selected($aksi === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
                <label class="relative min-w-0 flex-1 sm:max-w-[280px]">
                    <span class="sr-only">Cari log</span>
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari pengguna atau detail..." class="h-10 w-full rounded-[8px] border border-line bg-surface px-3 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
                </label>
                <button type="submit" class="btn-primary">Terapkan</button>
                <a href="{{ route('admin.laporan.index', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary">Reset</a>
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Waktu</th>
                            <th class="px-4 py-3 font-semibold">Pengguna</th>
                            <th class="px-4 py-3 font-semibold">Aksi</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($log as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-[12.5px] text-muted">{{ $baris->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-[13px] font-medium text-ink">{{ $baris->user?->name ?? 'Sistem' }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="pill-neutral">{{ $baris->aksi }}</span>
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-muted">{{ $baris->deskripsi ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada aktivitas pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $log])
            </div>
        </section>
    </div>
@endsection
