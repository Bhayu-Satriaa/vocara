@extends('layouts.app')

@section('judul', 'Antrean Saya')
@section('crumb', 'Antrean Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <h1 class="page-title">Antrean saya</h1>
            <p class="page-sub">Kunjungan aktif data diri yang sedang dipakai hari ini.</p>
        </div>

        @include('pasien._nav-kunjungan')

        @if ($kunjungan->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Tidak ada antrean aktif hari ini.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($kunjungan as $item)
                    @php
                        $labelStatus = [
                            'booking' => 'Booking',
                            'menunggu' => 'Menunggu antrean',
                            'diperiksa' => 'Sedang diperiksa',
                            'farmasi' => 'Di farmasi',
                            'pembayaran' => 'Menunggu pembayaran',
                        ][$item->status] ?? $item->status;
                    @endphp
                    <div class="card p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->poli?->nama }} &middot; {{ $item->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }} jam
                                    {{ substr((string) $item->jam, 0, 5) }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-[6px] bg-primary-soft px-2.5 py-1 text-[11.5px] font-semibold text-primary">
                                {{ $labelStatus }}
                            </span>
                        </div>
                        @if ($item->no_antrian)
                            <p class="mt-3 text-[13px] text-muted">
                                Nomor antrean: <span class="text-[16px] font-bold text-ink">#{{ $item->no_antrian }}</span>
                            </p>
                        @else
                            <p class="mt-3 text-[13px] text-muted">
                                Nomor antrean terbit setelah check-in di meja pendaftaran.
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
