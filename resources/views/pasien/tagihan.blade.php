@extends('layouts.app')

@section('judul', 'Tagihan Saya')
@section('crumb', 'Tagihan Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Tagihan saya</h1>
            <p class="text-sm text-muted">Tagihan pembayaran dari kunjungan data diri yang sedang dipakai.</p>
        </div>

        @include('pasien._nav-kunjungan')

        @if ($menunggu->isNotEmpty())
            <div class="mb-4 rounded-[14px] border border-amber-soft bg-amber-soft px-4 py-3 text-[13px] text-amber-ink">
                <p class="font-semibold">Menunggu tagihan dari kasir</p>
                @foreach ($menunggu as $item)
                    <p class="mt-1">
                        {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('d F Y') }} &middot;
                        {{ $item->poli?->nama }} &middot; {{ $item->doctor?->user?->name }}
                    </p>
                @endforeach
            </div>
        @endif

        @if ($tagihan->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Belum ada tagihan.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($tagihan as $item)
                    @php
                        $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'bpjs' => 'BPJS'][$item->metode] ?? '-';
                    @endphp
                    <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->nomor_kwitansi }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }} &middot;
                                    {{ $item->visit?->poli?->nama }} &middot; {{ $item->visit?->doctor?->user?->name }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-semibold {{ $item->lunas() ? 'bg-green-soft text-green-ink' : 'bg-amber-soft text-amber-ink' }}">
                                {{ $item->lunas() ? 'Lunas' : 'Belum bayar' }}
                            </span>
                        </div>

                        <dl class="mt-3 space-y-1 text-[13px] text-muted">
                            <div class="flex justify-between"><dt>Jasa</dt><dd>Rp {{ number_format((float) $item->total_jasa, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between"><dt>Obat</dt><dd>Rp {{ number_format((float) $item->total_obat, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between border-t border-line-soft pt-1 font-semibold text-ink"><dt>Total</dt><dd>Rp {{ number_format((float) $item->total_bayar, 0, ',', '.') }}</dd></div>
                            @if ($item->lunas())
                                <div class="flex justify-between"><dt>Metode</dt><dd>{{ $labelMetode }}</dd></div>
                                <div class="flex justify-between"><dt>Dibayar</dt><dd>{{ $item->dibayar_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</dd></div>
                            @endif
                        </dl>
                    </div>
                @endforeach
            </div>
            <div class="mt-5">{{ $tagihan->links() }}</div>
        @endif
    </div>
@endsection
