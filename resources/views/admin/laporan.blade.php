@extends('layouts.app')

@section('judul', 'Laporan & Log Aktivitas')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Laporan &amp; log aktivitas</h1>
        <p class="page-sub">Rekap kunjungan per poli beserta status pembayarannya, dan penelusuran aktivitas pengguna.</p>
    </div>

    <div class="space-y-4">
        {{-- Satu filter untuk dua bagian: tanggal berlaku untuk rekap & log, aksi/cari hanya untuk log. --}}
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <label class="block">
                <span class="label">Dari</span>
                <input type="date" name="dari" value="{{ $dari }}" class="input h-[38px] w-[150px]">
            </label>
            <label class="block">
                <span class="label">Sampai</span>
                <input type="date" name="sampai" value="{{ $sampai }}" class="input h-[38px] w-[150px]">
            </label>
            <label class="block">
                <span class="label">Aksi (log)</span>
                <select name="aksi" class="input h-[38px] w-[170px]">
                    <option value="">Semua aksi</option>
                    @foreach ($opsiAksi as $opsi)
                        <option value="{{ $opsi }}" @selected($aksi === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block min-w-[180px] flex-1">
                <span class="label">Cari (log)</span>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Pengguna, aksi, deskripsi..." class="input h-[38px]">
            </label>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">Terapkan</button>
                <a href="{{ route('admin.laporan.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        {{-- Rekap kunjungan per poli --}}
        <div class="card-lg p-5 lg:p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Rekap kunjungan per poli</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Periode {{ \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('j M Y') }} – {{ \Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y') }}, tanpa kunjungan batal.</p>
                </div>
                <a href="{{ route('admin.laporan.ekspor', ['dari' => $dari, 'sampai' => $sampai]) }}" class="btn-secondary btn-sm">Ekspor CSV</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left">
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
                                <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada kunjungan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Log aktivitas --}}
        <div class="card-lg p-5 lg:p-6">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="section-title">Log aktivitas</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Siapa melakukan apa dan kapan, termasuk scan QR, verifikasi, dan akses data.</p>
                </div>
                <p class="text-[12.5px] font-medium text-muted">{{ $log->total() }} baris</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Waktu</th>
                            <th class="px-4 py-3 font-semibold">Pengguna</th>
                            <th class="px-4 py-3 font-semibold">Aksi</th>
                            <th class="px-4 py-3 font-semibold">Deskripsi</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($log as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-[12px] text-muted">{{ $baris->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="text-[13px] font-medium text-ink">{{ $baris->user?->name ?? 'Sistem' }}</span>
                                    @if ($baris->user?->role)
                                        <span class="ml-1 text-[11.5px] text-faint">{{ $baris->user->role }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11.5px] text-muted">{{ $baris->aksi }}</span>
                                </td>
                                <td class="px-4 py-3 text-[12.5px] text-muted">{{ $baris->deskripsi ?? '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-[12px] text-faint">{{ $baris->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada aktivitas pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $log, 'suffix' => ' baris log'])
            </div>
        </div>
    </div>
@endsection
