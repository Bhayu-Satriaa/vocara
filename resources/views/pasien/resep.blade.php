@extends('layouts.app')

@section('judul', 'Resep Saya')
@section('crumb', 'Resep Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5">
            <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Resep saya</h1>
            <p class="text-sm text-muted">Resep dari kunjungan data diri yang sedang dipakai.</p>
        </div>

        @include('pasien._nav-kunjungan')

        @if ($resep->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Belum ada resep.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($resep as $item)
                    @php
                        $labelStatus = ['menunggu' => 'Menunggu apoteker', 'disiapkan' => 'Sedang disiapkan', 'selesai' => 'Sudah diserahkan'][$item->status] ?? $item->status;
                    @endphp
                    <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->visit?->poli?->nama }} &middot; {{ $item->visit?->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-primary-soft px-2.5 py-1 text-[11.5px] font-semibold text-primary">
                                {{ $labelStatus }}
                            </span>
                        </div>

                        @if ($item->catatan)
                            <p class="mt-3 text-[13px] text-muted">Catatan: {{ $item->catatan }}</p>
                        @endif

                        <ul class="mt-3 space-y-2 border-t border-line-soft pt-3">
                            @forelse ($item->items as $obat)
                                <li class="text-[13px] text-ink">
                                    <span class="font-semibold">{{ $obat->nama_obat ?? $obat->medicine?->nama ?? 'Obat' }}</span>
                                    @if ($obat->jumlah)
                                        &middot; {{ $obat->jumlah }}
                                    @endif
                                    @if ($obat->dosis)
                                        &middot; dosis {{ $obat->dosis }}
                                    @endif
                                    @if ($obat->aturan_pakai)
                                        &middot; {{ $obat->aturan_pakai }}
                                    @endif
                                </li>
                            @empty
                                <li class="text-[13px] text-faint">Tidak ada item obat.</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="mt-5">{{ $resep->links() }}</div>
        @endif
    </div>
@endsection
