@extends('layouts.app')

@section('judul', 'Pembayaran')
@section('crumb', 'Pembayaran')
@section('main-class', 'max-w-none px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div>
        <div class="mb-6">
            <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Pembayaran</h1>
            <p class="mt-1 text-sm text-muted">Tagihan kunjungan yang menunggu pembayaran dan riwayat yang sudah lunas.</p>
        </div>

        <div class="mb-4 flex gap-2">
            <a href="{{ route('petugas.pembayaran.index') }}"
               class="inline-flex h-[34px] items-center rounded-[8px] px-3.5 text-[13px] font-semibold no-underline {{ $status === 'belum' ? 'bg-primary text-white' : 'border border-line bg-surface text-muted hover:bg-slate-50' }}">
                Belum bayar
            </a>
            <a href="{{ route('petugas.pembayaran.index', ['status' => 'lunas']) }}"
               class="inline-flex h-[34px] items-center rounded-[8px] px-3.5 text-[13px] font-semibold no-underline {{ $status === 'lunas' ? 'bg-primary text-white' : 'border border-line bg-surface text-muted hover:bg-slate-50' }}">
                Lunas
            </a>
        </div>

        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            @if ($status === 'lunas')
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Tanggal bayar</th>
                                <th class="px-5 py-3 font-semibold">Kwitansi</th>
                                <th class="px-5 py-3 font-semibold">Pasien</th>
                                <th class="px-5 py-3 font-semibold">Total</th>
                                <th class="px-5 py-3 font-semibold">Metode</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-soft">
                            @forelse ($pembayaran as $p)
                                <tr class="cursor-pointer transition-colors hover:bg-slate-50/70 focus-visible:outline-none focus-visible:bg-slate-50"
                                    @if ($p->visit) data-buka-modal="modal-tagihan-{{ $p->visit_id }}" role="button" tabindex="0" aria-label="Detail tagihan {{ $p->visit->patient?->nama_lengkap ?? '-' }}" @endif>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-muted">{{ $p->dibayar_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td class="px-5 py-3.5 font-mono text-[12.5px] text-muted">{{ $p->nomor_kwitansi }}</td>
                                    <td class="px-5 py-3.5 font-medium text-ink">{{ $p->visit?->patient?->nama_lengkap ?? '-' }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-ink">Rp{{ number_format((float) $p->total_bayar, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-muted">{{ ucfirst($p->metode ?? '-') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-sm text-muted">Belum ada pembayaran lunas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                    <p class="text-[12.5px] text-muted">
                        Halaman {{ $pembayaran->currentPage() }} dari {{ $pembayaran->lastPage() }}
                    </p>
                    @include('admin._pagination', ['paginator' => $pembayaran])
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Tanggal</th>
                                <th class="px-5 py-3 font-semibold">Pasien</th>
                                <th class="px-5 py-3 font-semibold">Dokter</th>
                                <th class="px-5 py-3 font-semibold">Antrean</th>
                                <th class="px-5 py-3 font-semibold">Total tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-soft">
                            @forelse ($kunjungan as $v)
                                <tr class="cursor-pointer transition-colors hover:bg-slate-50/70 focus-visible:outline-none focus-visible:bg-slate-50"
                                    data-buka-modal="modal-tagihan-{{ $v->id }}" role="button" tabindex="0" aria-label="Detail tagihan {{ $v->patient?->nama_lengkap ?? '-' }}">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-muted">{{ $v->tgl_kunjungan?->format('d/m/Y') }} {{ substr($v->jam, 0, 5) }}</td>
                                    <td class="px-5 py-3.5 font-medium text-ink">{{ $v->patient?->nama_lengkap ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-muted">{{ $v->doctor?->user?->name ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-muted">#{{ $v->no_antrian ?? '-' }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-ink">
                                        {{ $v->payment ? 'Rp'.number_format((float) $v->payment->total_bayar, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-12 text-center text-sm text-muted">Tidak ada kunjungan yang menunggu pembayaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                    <p class="text-[12.5px] text-muted">
                        Halaman {{ $kunjungan->currentPage() }} dari {{ $kunjungan->lastPage() }}
                    </p>
                    @include('admin._pagination', ['paginator' => $kunjungan])
                </div>
            @endif
        </div>

        @foreach ($detailTagihan as $detail)
            @include('petugas.pembayaran._modal-detail', ['detail' => $detail])
        @endforeach
    </div>

    @push('scripts')
        <script>
            // Kembali dari kwitansi membuka lagi modal tagihan yang sama.
            document.addEventListener('DOMContentLoaded', () => {
                const buka = new URLSearchParams(window.location.search).get('buka');
                if (!buka) return;
                const dialog = document.getElementById('modal-tagihan-' + buka);
                if (dialog && typeof window.bukaModal === 'function') window.bukaModal(dialog.id);
            });
        </script>
    @endpush
@endsection
