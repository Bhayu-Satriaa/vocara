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
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.laporan.pdf', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary btn-sm">Ekspor PDF</a>
                    <a href="{{ route('admin.laporan.excel', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary btn-sm">Ekspor Excel</a>
                    <a href="{{ route('admin.laporan.cetak', ['dari' => $dari, 'sampai' => $sampai]) }}" target="_blank" class="btn-secondary btn-sm">Cetak laporan</a>
                    <a href="{{ route('admin.laporan.ekspor', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary btn-sm">Ekspor CSV</a>
                </div>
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

            <div class="mt-4 hidden overflow-x-auto md:block">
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

            {{-- Versi mobile rekap: daftar kartu --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($rekap as $baris)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <p class="text-[14px] font-semibold text-ink">{{ $baris['poli'] }}</p>
                        <div class="mt-2 grid grid-cols-3 gap-2 text-[12px]">
                            <div>
                                <p class="text-muted">Total</p>
                                <p class="font-semibold text-ink">{{ $baris['total'] }}</p>
                            </div>
                            <div>
                                <p class="text-muted">Lunas</p>
                                <p class="font-semibold text-ink">{{ $baris['lunas'] }}</p>
                            </div>
                            <div>
                                <p class="text-muted">Belum bayar</p>
                                <p class="font-semibold text-ink">{{ $baris['belum'] }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada kunjungan pada periode ini.</p>
                @endforelse
                @if (count($rekap) > 0)
                    <div class="rounded-[12px] border border-line bg-slate-50 p-3.5">
                        <p class="text-[13px] font-bold text-ink">Total</p>
                        <div class="mt-1.5 grid grid-cols-3 gap-2 text-[12px]">
                            <p class="font-bold text-ink">{{ $totalRekap['total'] }}</p>
                            <p class="font-bold text-ink">{{ $totalRekap['lunas'] }}</p>
                            <p class="font-bold text-ink">{{ $totalRekap['belum'] }}</p>
                        </div>
                    </div>
                @endif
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

            <div class="mt-4 hidden overflow-x-auto md:block">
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


            {{-- Versi mobile log: daftar kartu --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($log as $baris)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[13px] font-semibold text-ink">{{ $baris->user?->name ?? 'Sistem' }}</p>
                            <span class="pill-neutral">{{ $baris->aksi }}</span>
                        </div>
                        <p class="mt-1.5 text-[12.5px] leading-[1.45] text-muted">{{ $baris->deskripsi ?? '-' }}</p>
                        <p class="mt-1 text-[11.5px] text-faint">{{ $baris->created_at?->format('d/m/Y H:i') }}</p>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada aktivitas pada filter ini.</p>
                @endforelse
            </div>

            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $log])
            </div>
        </section>
    </div>
@endsection