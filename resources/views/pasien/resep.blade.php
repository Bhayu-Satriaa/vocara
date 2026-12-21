@extends('layouts.app')

@section('judul', 'Resep Saya')
@section('crumb', 'Resep Saya')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Resep saya</h1>
        <p class="page-sub">Resep dari kunjungan data diri yang sedang dipakai.</p>
    </div>

    <div>
        @include('pasien._nav-kunjungan')

        <section class="card-lg p-5 lg:p-6">
            <h2 class="section-title mb-4">Resep saya</h2>

            @if ($resep->isEmpty())
                <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">Belum ada resep.</p>
            @else
                <div class="space-y-3">
                    @foreach ($resep as $item)
                        @php
                            [$pill, $labelStatus] = match ($item->status) {
                                'menunggu' => ['pill-amber', 'Menunggu apoteker'],
                                'disiapkan' => ['pill-primary', 'Sedang disiapkan'],
                                'selesai' => ['pill-green', 'Sudah diserahkan'],
                                default => ['pill-neutral', ucfirst((string) $item->status)],
                            };
                        @endphp
                        <div class="rounded-[12px] border border-line bg-surface p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[14px] font-semibold text-ink">{{ $item->visit?->poli?->nama }} · {{ $item->visit?->doctor?->user?->name }}</p>
                                    <p class="mt-0.5 text-[12.5px] text-muted">{{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }}</p>
                                </div>
                                <span class="{{ $pill }} shrink-0">{{ $labelStatus }}</span>
                            </div>

                            @if ($item->catatan)
                                <p class="mt-2 text-[12.5px] text-muted">Catatan: {{ $item->catatan }}</p>
                            @endif

                            <ul class="mt-3 space-y-1.5 border-t border-line-soft pt-3">
                                @forelse ($item->items as $obat)
                                    <li class="text-[13px] text-ink">
                                        <span class="font-semibold">{{ $obat->nama_obat ?? $obat->medicine?->nama ?? 'Obat' }}</span>
                                        @if ($obat->jumlah) · {{ $obat->jumlah }} @endif
                                        @if ($obat->dosis) · dosis {{ $obat->dosis }} @endif
                                        @if ($obat->aturan_pakai) · {{ $obat->aturan_pakai }} @endif
                                    </li>
                                @empty
                                    <li class="text-[13px] text-faint">Tidak ada item obat.</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    @include('admin._pagination', ['paginator' => $resep])
                </div>
            @endif
        </section>
    </div>
@endsection
