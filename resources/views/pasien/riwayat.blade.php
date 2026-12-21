@extends('layouts.app')

@section('judul', 'Riwayat Kunjungan')
@section('crumb', 'Riwayat Kunjungan')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Riwayat kunjungan</h1>
        <p class="page-sub">Daftar kunjungan data diri yang sedang dipakai.</p>
    </div>

    <div>
        @include('pasien._nav-kunjungan')

        <section class="card-lg p-5 lg:p-6">
            <h2 class="section-title mb-4">Riwayat kunjungan</h2>

            @if ($riwayat->isEmpty())
                <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">Belum ada riwayat kunjungan.</p>
            @else
                <div class="space-y-3">
                    @foreach ($riwayat as $item)
                        @php
                            [$pill, $labelStatus] = match ($item->status) {
                                'booking' => ['pill-primary', 'Booking'],
                                'menunggu' => ['pill-amber', 'Menunggu antrean'],
                                'diperiksa' => ['pill-primary', 'Sedang diperiksa'],
                                'farmasi' => ['pill-indigo', 'Di farmasi'],
                                'pembayaran' => ['pill-indigo', 'Menunggu pembayaran'],
                                'selesai' => ['pill-green', 'Selesai'],
                                'batal' => ['pill-danger', 'Batal'],
                                default => ['pill-neutral', ucfirst((string) $item->status)],
                            };
                        @endphp
                        <div class="rounded-[12px] border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[14px] font-semibold text-ink">{{ $item->poli?->nama }} · {{ $item->doctor?->user?->name }}</p>
                                    <p class="mt-0.5 text-[12.5px] text-muted">
                                        {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }} · jam {{ substr((string) $item->jam, 0, 5) }}
                                        @if ($item->no_antrian) · antrean #{{ $item->no_antrian }} @endif
                                    </p>
                                    @if ($item->keluhan_awal)
                                        <p class="mt-0.5 text-[12.5px] text-muted">Keluhan awal: {{ $item->keluhan_awal }}</p>
                                    @endif
                                </div>
                                <span class="{{ $pill }} shrink-0">{{ $labelStatus }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    @include('admin._pagination', ['paginator' => $riwayat])
                </div>
            @endif
        </section>
    </div>
@endsection
