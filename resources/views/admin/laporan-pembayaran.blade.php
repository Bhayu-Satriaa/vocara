@extends('layouts.app')

@section('judul', 'Laporan Pembayaran')
@section('crumb', 'Laporan pembayaran')
@section('main-class', 'max-w-none px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Laporan pembayaran</h1>
                <p class="mt-1 text-sm text-muted">
                    Daftar tagihan kunjungan beserta status dan metodenya. Transaksi pembayaran dilakukan oleh petugas.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.laporan-pembayaran.pdf', array_filter(['status' => $status, 'cari' => $cari])) }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                    Ekspor PDF
                </a>
                <a href="{{ route('admin.laporan-pembayaran.excel', array_filter(['status' => $status, 'cari' => $cari])) }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                    Ekspor Excel
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-[14px] border border-line bg-surface p-4">
                <p class="text-[12.5px] font-medium text-muted">Jumlah transaksi</p>
                <p class="mt-1 text-[24px] font-bold tracking-tight text-ink">{{ $ringkasan['transaksi'] }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-surface p-4">
                <p class="text-[12.5px] font-medium text-muted">Total lunas</p>
                <p class="mt-1 text-[24px] font-bold tracking-tight text-ink">Rp{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-[14px] border border-line bg-surface p-4">
                <p class="text-[12.5px] font-medium text-muted">Total belum bayar</p>
                <p class="mt-1 text-[24px] font-bold tracking-tight text-ink">Rp{{ number_format($ringkasan['total_belum'], 0, ',', '.') }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.laporan-pembayaran.index') }}"
              class="flex flex-wrap items-end gap-3 rounded-[14px] border border-line bg-surface p-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Status</span>
                <select name="status"
                        class="h-[34px] rounded-[8px] border border-line bg-white px-2.5 text-[13px] text-ink focus:border-primary focus:outline-none">
                    <option value="semua" @selected($status === 'semua')>Semua</option>
                    <option value="belum_bayar" @selected($status === 'belum_bayar')>Belum bayar</option>
                    <option value="lunas" @selected($status === 'lunas')>Lunas</option>
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Cari</span>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Kwitansi atau nama pasien..."
                       class="h-[34px] w-64 rounded-[8px] border border-line bg-white px-3 text-[13px] text-ink placeholder:text-faint focus:border-primary focus:outline-none">
            </label>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white hover:bg-primary-hover">
                    Terapkan
                </button>
                <a href="{{ route('admin.laporan-pembayaran.index') }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3 text-[13px] font-medium text-muted no-underline hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>

        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            {{-- Versi mobile: daftar kartu --}}
            <div class="space-y-2.5 p-3.5 md:hidden">
                @forelse ($pembayaran as $p)
                    <div class="cursor-pointer rounded-[12px] border border-line p-3.5 transition-colors hover:border-primary/30 hover:bg-slate-50/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                         data-buka-modal="modal-laporan-bayar-{{ $p->id }}" role="button" tabindex="0"
                         aria-label="Detail pembayaran {{ $p->nomor_kwitansi }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-mono text-[13px] font-semibold text-ink">{{ $p->nomor_kwitansi }}</p>
                                <p class="mt-1 truncate text-[14px] font-semibold text-ink">{{ $p->visit?->patient?->nama_lengkap ?? '-' }}</p>
                                <p class="mt-0.5 truncate text-[12px] text-muted">
                                    {{ ($p->dibayar_at ?? $p->created_at)?->format('d/m/Y H:i') ?? '-' }}
                                    &middot; {{ $p->visit?->poli?->nama ?? '-' }}
                                    &middot; {{ ucfirst($p->metode ?? '-') }}
                                </p>
                                <p class="mt-0.5 text-[12px] text-muted">Kasir: {{ $p->kasir?->name ?? '-' }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $p->lunas() ? 'bg-green-soft text-green-ink' : 'bg-rose-50 text-rose-600' }}">
                                    {{ $p->lunas() ? 'Lunas' : 'Belum bayar' }}
                                </span>
                                <p class="text-[14px] font-bold text-ink">Rp{{ number_format((float) $p->total_bayar, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada data pembayaran pada filter ini.</p>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-5 py-3 font-semibold">Tanggal</th>
                            <th class="px-5 py-3 font-semibold">Kwitansi</th>
                            <th class="px-5 py-3 font-semibold">Pasien</th>
                            <th class="px-5 py-3 font-semibold">Poli</th>
                            <th class="px-5 py-3 font-semibold">Metode</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Total</th>
                            <th class="px-5 py-3 font-semibold">Jumlah bayar</th>
                            <th class="rounded-r-lg px-5 py-3 font-semibold">Kasir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($pembayaran as $p)
                            <tr class="cursor-pointer transition-colors hover:bg-slate-50/70 focus-visible:outline-none focus-visible:bg-slate-50"
                                data-buka-modal="modal-laporan-bayar-{{ $p->id }}" role="button" tabindex="0"
                                aria-label="Detail pembayaran {{ $p->nomor_kwitansi }}">
                                <td class="whitespace-nowrap px-5 py-3.5 text-muted">
                                    {{ ($p->dibayar_at ?? $p->created_at)?->format('d/m/Y H:i') ?? '-' }}
                                </td>
                                <td class="px-5 py-3.5 font-mono text-[12.5px] text-muted">{{ $p->nomor_kwitansi }}</td>
                                <td class="px-5 py-3.5 font-medium text-ink">{{ $p->visit?->patient?->nama_lengkap ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $p->visit?->poli?->nama ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ ucfirst($p->metode ?? '-') }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="rounded-md px-2.5 py-1 text-[11.5px] font-semibold {{ $p->lunas() ? 'bg-green-soft text-green-ink' : 'bg-rose-50 text-rose-600' }}">
                                        {{ $p->lunas() ? 'Lunas' : 'Belum bayar' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-ink">Rp{{ number_format((float) $p->total_bayar, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $p->jumlah_bayar !== null ? 'Rp'.number_format((float) $p->jumlah_bayar, 0, ',', '.') : '-' }}</td>
                                <td class="px-5 py-3.5 text-muted">{{ $p->kasir?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-12 text-center text-sm text-muted">Belum ada data pembayaran pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-5 py-3">
                @include('admin._pagination', ['paginator' => $pembayaran, 'suffix' => ' pembayaran', 'selaluTampil' => true])
            </div>
        </div>
    </div>

    @foreach ($pembayaran as $p)
        @include('admin._modal-detail-pembayaran', ['p' => $p])
    @endforeach
@endsection
