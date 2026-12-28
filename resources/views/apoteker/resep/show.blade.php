@extends('layouts.app')

@section('judul', 'Resep '.$prescription->visit->patient->nama_lengkap)
@section('crumb', 'Detail resep')

@section('isi')
    @php
        $visit = $prescription->visit;
        $pasien = $visit->patient;
        $badge = [
            'menunggu' => 'bg-amber-soft text-amber-ink border-amber-soft',
            'disiapkan' => 'bg-primary-soft text-primary border-primary-soft',
            'selesai' => 'bg-green-soft text-green-ink border-green-soft',
        ][$prescription->status] ?? 'bg-slate-100 text-ink border-line';
    @endphp

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('apoteker.resep.index') }}"
                   class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary no-underline hover:underline">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke daftar resep
                </a>
                <h1 class="page-title mt-2">Resep {{ $pasien->nama_lengkap }}</h1>
                <p class="page-sub">
                    {{ $pasien->no_rm }} &bull; {{ $visit->poli?->nama }} &bull;
                    {{ $visit->tgl_kunjungan?->translatedFormat('l, d F Y') }} {{ $visit->jam ? substr($visit->jam, 0, 5) : '' }} WITA
                </p>
            </div>
        </div>

        <div class="card-lg p-5">
            <div class="grid grid-cols-2 gap-x-6 gap-y-4 lg:grid-cols-4">
                <div>
                    <p class="text-xs text-muted">Dokter penulis resep</p>
                    <p class="mt-1.5 text-sm font-semibold leading-6 text-ink">{{ $visit->doctor?->user?->name ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">Status resep</p>
                    <p class="mt-1.5 flex h-6 items-center">
                        <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-[11px] font-semibold capitalize {{ $badge }}">{{ $prescription->status }}</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs text-muted">Status kunjungan</p>
                    <p class="mt-1.5 text-sm font-semibold capitalize leading-6 text-ink">{{ $visit->status }}</p>
                </div>
                @if ($prescription->diserahkan_at)
                    <div>
                        <p class="text-xs text-muted">Diserahkan</p>
                        <p class="mt-1.5 text-sm font-semibold leading-6 text-ink">
                            {{ $prescription->diserahkan_at->translatedFormat('d M Y H:i') }}
                            @if ($prescription->apoteker)
                                <span class="block text-[11px] font-normal leading-4 text-muted">oleh {{ $prescription->apoteker->name }}</span>
                            @endif
                        </p>
                    </div>
                @endif
            </div>

            @if ($prescription->catatan)
                <p class="mt-4 rounded-xl border border-line-soft bg-slate-50/70 px-3.5 py-2.5 text-xs text-muted">
                    <span class="font-semibold text-ink">Catatan dokter:</span> {{ $prescription->catatan }}
                </p>
            @endif
        </div>

        <div class="overflow-hidden card shadow-xs">
            <div class="border-b border-line px-4 py-3">
                <h2 class="text-sm font-bold text-ink">Daftar obat ({{ $prescription->items->count() }})</h2>
                <p class="mt-0.5 text-[11px] text-muted">Resep ditulis bebas oleh dokter — tidak memakai data master obat.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-canvas text-muted">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center font-semibold">No.</th>
                            <th class="px-4 py-3 font-semibold">Nama obat</th>
                            <th class="px-4 py-3 text-center font-semibold">Jumlah</th>
                            <th class="px-4 py-3 font-semibold">Dosis</th>
                            <th class="px-4 py-3 font-semibold">Aturan pakai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @foreach ($prescription->items as $item)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5 text-center font-mono text-muted">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3.5 text-[13px] font-semibold text-ink">{{ $item->nama_obat ?: $item->medicine?->nama }}</td>
                                <td class="px-4 py-3.5 text-center font-mono font-semibold text-ink">{{ $item->jumlah }}</td>
                                <td class="px-4 py-3.5 text-muted">{{ $item->dosis ?: '-' }}</td>
                                <td class="px-4 py-3.5 text-muted">{{ $item->aturan_pakai ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5">
            <a href="{{ route('apoteker.resep.etiket', $prescription) }}" target="_blank"
               class="inline-flex h-10 items-center gap-2 rounded-xl border border-line bg-surface px-4 text-xs font-semibold text-muted hover:text-ink no-underline">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak etiket
            </a>

            @if ($prescription->status === 'menunggu')
                <form method="POST" action="{{ route('apoteker.resep.siapkan', $prescription) }}">
                    @csrf
                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-slate-900 px-4 text-xs font-semibold text-white hover:bg-slate-800">
                        Tandai sedang disiapkan
                    </button>
                </form>
            @endif

            @if ($prescription->status === 'disiapkan')
                <form method="POST" action="{{ route('apoteker.resep.serahkan', $prescription) }}"
                      onsubmit="return confirm('Serahkan obat untuk {{ $pasien->nama_lengkap }}? Status resep akan menjadi selesai dan kunjungan masuk tahap pembayaran.');">
                    @csrf
                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-4 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                        Serahkan obat
                    </button>
                </form>
            @elseif ($prescription->status === 'selesai')
                <span class="inline-flex h-10 items-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-xs font-semibold text-emerald-700">
                    Obat sudah diserahkan
                </span>
            @endif
        </div>

        @if ($prescription->status === 'menunggu')
            <p class="text-right text-[11.5px] text-muted">
                Tandai resep sedang disiapkan dulu — setelah itu tombol Serahkan obat muncul di sini.
            </p>
        @endif
    </div>
@endsection
