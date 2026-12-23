@extends('layouts.app')

@section('judul', 'Laporan & Log Aktivitas')
@section('crumb', 'Laporan & log aktivitas')
@section('main-class', 'max-w-none px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div class="space-y-6">
        <div>
            <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Laporan &amp; log aktivitas</h1>
            <p class="mt-1 text-sm text-muted">
                Rekap kunjungan per poli beserta status pembayarannya, dan penelusuran aktivitas pengguna.
            </p>
        </div>

        {{-- Satu filter untuk dua bagian: tanggal berlaku untuk rekap & log, aksi/cari hanya untuk log. --}}
        <form method="GET" action="{{ route('admin.laporan.index') }}"
              class="flex flex-wrap items-end gap-3 rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Dari</span>
                <input type="date" name="dari" value="{{ $dari }}"
                       class="h-[34px] rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none">
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Sampai</span>
                <input type="date" name="sampai" value="{{ $sampai }}"
                       class="h-[34px] rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none">
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Aksi (log)</span>
                <select name="aksi"
                        class="h-[34px] rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none">
                    <option value="">Semua aksi</option>
                    @foreach ($opsiAksi as $opsi)
                        <option value="{{ $opsi }}" @selected($aksi === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Cari (log)</span>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Pengguna, aksi, deskripsi..."
                       class="h-[34px] w-56 rounded-[8px] border border-line bg-white px-3 text-[13px] text-ink placeholder:text-faint focus:border-primary focus:outline-none">
            </label>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white hover:bg-primary-hover">
                    Terapkan
                </button>
                <a href="{{ route('admin.laporan.index') }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3 text-[13px] font-medium text-muted no-underline hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>

        {{-- Rekap kunjungan per poli --}}
        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="text-[15px] font-bold tracking-tight text-ink">Rekap kunjungan per poli</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Periode {{ \Carbon\Carbon::parse($dari)->locale('id')->translatedFormat('j M Y') }} – {{ \Carbon\Carbon::parse($sampai)->locale('id')->translatedFormat('j M Y') }}, tanpa kunjungan batal.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.laporan.pdf', ['dari' => $dari, 'sampai' => $sampai]) }}"
                       class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                        Ekspor PDF
                    </a>
                    <a href="{{ route('admin.laporan.excel', ['dari' => $dari, 'sampai' => $sampai]) }}"
                       class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                        Ekspor Excel
                    </a>
                    <a href="{{ route('admin.laporan.cetak', ['dari' => $dari, 'sampai' => $sampai]) }}" target="_blank"
                       class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                        Cetak laporan
                    </a>
                    <a href="{{ route('admin.laporan.ekspor', ['dari' => $dari, 'sampai' => $sampai]) }}"
                       class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                        Ekspor CSV
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Poli</th>
                            <th class="px-5 py-3 font-semibold">Total kunjungan</th>
                            <th class="px-5 py-3 font-semibold">Lunas</th>
                            <th class="px-5 py-3 font-semibold">Belum bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($rekap as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-medium text-ink">{{ $baris['poli'] }}</td>
                                <td class="px-5 py-3.5 font-semibold text-ink">{{ $baris['total'] }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $baris['lunas'] }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $baris['belum'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-muted">Belum ada kunjungan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Log aktivitas --}}
        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="text-[15px] font-bold tracking-tight text-ink">Log aktivitas</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Siapa melakukan apa dan kapan, termasuk scan QR, verifikasi, dan akses data.</p>
                </div>
                <p class="text-[13px] font-medium text-muted">{{ $log->total() }} baris</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                        <tr>
                            <th class="whitespace-nowrap px-5 py-3 font-semibold">Waktu</th>
                            <th class="px-5 py-3 font-semibold">Pengguna</th>
                            <th class="whitespace-nowrap px-5 py-3 font-semibold">Aksi</th>
                            <th class="px-5 py-3 font-semibold">Deskripsi</th>
                            <th class="whitespace-nowrap px-5 py-3 font-semibold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($log as $baris)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3 text-[12.5px] text-muted">{{ $baris->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="font-medium text-ink">{{ $baris->user?->name ?? 'Sistem' }}</span>
                                    @if ($baris->user?->role)
                                        <span class="ml-1 text-[11.5px] text-faint">{{ $baris->user->role }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11.5px] text-muted">{{ $baris->aksi }}</span>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $baris->deskripsi ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-[12px] text-faint">{{ $baris->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-muted">Tidak ada aktivitas pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                <p class="text-[12.5px] text-muted">
                    Halaman {{ $log->currentPage() }} dari {{ $log->lastPage() }}
                </p>
                @include('admin._pagination', ['paginator' => $log])
            </div>
        </div>
    </div>
@endsection
