@extends('layouts.app')

@section('judul', 'Riwayat Kunjungan')
@section('crumb', 'Riwayat Kunjungan')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Riwayat kunjungan</h1>
            <p class="text-sm text-muted">Daftar kunjungan data diri yang sedang dipakai.</p>
        </div>

        @include('pasien._nav-kunjungan')

        @if ($riwayat->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Belum ada riwayat kunjungan.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($riwayat as $item)
                    @php
                        $labelStatus = [
                            'booking' => 'Booking',
                            'menunggu' => 'Menunggu antrean',
                            'diperiksa' => 'Sedang diperiksa',
                            'farmasi' => 'Di farmasi',
                            'pembayaran' => 'Menunggu pembayaran',
                            'selesai' => 'Selesai',
                            'batal' => 'Batal',
                        ][$item->status] ?? $item->status;
                        $warnaStatus = match ($item->status) {
                            'selesai' => 'bg-green-soft text-green-ink',
                            'batal' => 'bg-red-50 text-red-700',
                            default => 'bg-primary-soft text-primary',
                        };
                    @endphp
                    <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->poli?->nama }} &middot; {{ $item->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }} jam
                                    {{ substr((string) $item->jam, 0, 5) }}
                                    @if ($item->no_antrian)
                                        &middot; antrean #{{ $item->no_antrian }}
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-semibold {{ $warnaStatus }}">
                                {{ $labelStatus }}
                            </span>
                        </div>
                        @if ($item->keluhan_awal)
                            <p class="mt-3 text-[13px] text-muted">Keluhan awal: {{ $item->keluhan_awal }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-5">{{ $riwayat->links() }}</div>
        @endif
    </div>
@endsection
