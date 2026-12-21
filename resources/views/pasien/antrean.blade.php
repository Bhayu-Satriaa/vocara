@extends('layouts.app')

@section('judul', 'Kunjungan')
@section('crumb', 'Kunjungan')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Kunjungan</h1>
        <p class="page-sub">Kunjungan aktif data diri yang sedang dipakai hari ini. Riwayat, resep, dan tagihan ada di tab di bawah.</p>
    </div>

    <div class="mx-auto max-w-4xl">
        @include('pasien._nav-kunjungan')

        <section class="card-lg p-5 lg:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="section-title">Kunjungan aktif hari ini</h2>
                @if (! empty($pasien))
                    <span class="text-[12.5px] text-muted">Data diri: <span class="font-semibold text-ink">{{ $pasien->nama_lengkap }}</span></span>
                @endif
            </div>

            @if ($kunjungan->isEmpty())
                <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">
                    Tidak ada antrean aktif hari ini. <a href="{{ route('pasien.janji.index') }}" class="font-semibold text-primary no-underline hover:underline">Buat janji temu</a>
                </p>
            @else
                <div class="space-y-3">
                    @foreach ($kunjungan as $item)
                        @php
                            [$pill, $labelStatus] = match ($item->status) {
                                'booking' => ['pill-primary', 'Booking'],
                                'menunggu' => ['pill-amber', 'Menunggu antrean'],
                                'diperiksa' => ['pill-primary', 'Sedang diperiksa'],
                                'farmasi' => ['pill-indigo', 'Di farmasi'],
                                'pembayaran' => ['pill-indigo', 'Menunggu pembayaran'],
                                'selesai' => ['pill-green', 'Selesai'],
                                default => ['pill-neutral', ucfirst((string) $item->status)],
                            };
                        @endphp
                        <div class="rounded-[12px] border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[15px] font-semibold text-ink">
                                        {{ $item->poli?->nama }} · {{ $item->doctor?->user?->name }}
                                    </p>
                                    <p class="mt-0.5 text-[12.5px] text-muted">
                                        {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }} · jam {{ substr((string) $item->jam, 0, 5) }}
                                    </p>
                                    @if ($item->keluhan_awal)
                                        <p class="mt-0.5 text-[12.5px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                                    @endif
                                </div>
                                <span class="{{ $pill }} shrink-0">{{ $labelStatus }}</span>
                            </div>

                            <div class="mt-3 flex items-center gap-3 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-2.5">
                                @if ($item->no_antrian)
                                    <span class="pill-primary font-mono">#{{ $item->no_antrian }}</span>
                                    <span class="text-[12.5px] text-muted">Nomor antrean Anda</span>
                                @else
                                    <span class="text-[12.5px] text-muted">Nomor antrean terbit setelah check-in di meja pendaftaran.</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
