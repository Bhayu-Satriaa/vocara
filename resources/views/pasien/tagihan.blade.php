@extends('layouts.app')

@section('judul', 'Tagihan Saya')
@section('crumb', 'Tagihan Saya')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Tagihan saya</h1>
        <p class="page-sub">Tagihan pembayaran dari kunjungan data diri yang sedang dipakai.</p>
    </div>

    @include('pasien._nav-kunjungan')

        @if ($menunggu->isNotEmpty())
        <div class="mb-4 rounded-[14px] border border-amber-soft bg-amber-soft px-4 py-3 text-[13px] text-amber-ink">
            <p class="font-semibold">Menunggu tagihan dari kasir</p>
            @foreach ($menunggu as $item)
                <p class="mt-1">
                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('d F Y') }} ·
                    {{ $item->poli?->nama }} · {{ $item->doctor?->user?->name }}
                </p>
            @endforeach
        </div>
    @endif

    <section class="card-lg p-5 lg:p-6">
        <h2 class="section-title mb-4">Tagihan saya</h2>

        @if ($tagihan->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">Belum ada tagihan.</p>
        @else
            <div class="space-y-3">
                @foreach ($tagihan as $item)
                    @php
                        $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'bpjs' => 'BPJS'][$item->metode] ?? '-';
                    @endphp
                    <div class="cursor-pointer rounded-[12px] border border-line bg-surface p-4 transition-colors hover:border-primary/30 hover:bg-slate-50/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                         data-buka-modal="modal-tagihan-pasien-{{ $item->id }}" role="button" tabindex="0" aria-label="Detail tagihan {{ $item->nomor_kwitansi }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold text-ink">{{ $item->nomor_kwitansi }}</p>
                                <p class="mt-0.5 text-[12.5px] text-muted">
                                    {{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }} ·
                                    {{ $item->visit?->poli?->nama }} · {{ $item->visit?->doctor?->user?->name }}
                                </p>
                            </div>
                            <span class="{{ $item->lunas() ? 'pill-green' : 'pill-amber' }} shrink-0">{{ $item->lunas() ? 'Lunas' : 'Belum bayar' }}</span>
                        </div>

                        <dl class="mt-3 grid gap-1 text-[13px] text-muted">
                            <div class="flex justify-between gap-3"><dt>Jasa</dt><dd>Rp {{ number_format((float) $item->total_jasa, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Obat</dt><dd>Rp {{ number_format((float) $item->total_obat, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-3 border-t border-line-soft pt-1 font-semibold text-ink"><dt>Total</dt><dd>Rp {{ number_format((float) $item->total_bayar, 0, ',', '.') }}</dd></div>
                            @if ($item->lunas())
                                <div class="flex justify-between gap-3"><dt>Metode</dt><dd>{{ $labelMetode }}</dd></div>
                                <div class="flex justify-between gap-3"><dt>Dibayar</dt><dd>{{ $item->dibayar_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</dd></div>
                            @endif
                        </dl>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $tagihan, 'suffix' => ' tagihan', 'selaluTampil' => true])
            </div>
        @endif
    </section>

    @foreach ($tagihan as $item)
        @include('pasien._modal-tagihan', ['item' => $item])
    @endforeach
@endsection
