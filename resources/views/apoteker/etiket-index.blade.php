@extends('layouts.app')

@section('judul', 'Cetak Etiket')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Cetak etiket</h1>
        <p class="page-sub">Pilih resep lalu cetak etiket obat untuk diserahkan ke pasien.</p>
    </div>

    @if ($daftar->isEmpty())
        <div class="card p-8 text-center">
            <p class="text-[14px] font-semibold text-ink">Belum ada resep dalam 7 hari terakhir</p>
            <p class="mt-1 text-[13px] text-muted">Etiket bisa dicetak setelah dokter membuat resep untuk pasien.</p>
        </div>
    @else
        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
            <div class="space-y-4">
                <form method="GET" action="{{ route('apoteker.etiket.index') }}" class="card p-4">
                    <label for="resep" class="label">Resep / pasien</label>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <select id="resep" name="resep" onchange="this.form.submit()" class="input h-[40px] max-w-full flex-1">
                            @foreach ($daftar as $r)
                                <option value="{{ $r->id }}" @selected($pilihan && $pilihan->id === $r->id)>
                                    RSP-{{ str_pad((string) $r->id, 4, '0', STR_PAD_LEFT) }} · {{ $r->visit->patient?->nama_lengkap }} — {{ $r->visit->doctor?->user?->name }}
                                </option>
                            @endforeach
                        </select>
                        @if ($q !== '')
                            <input type="hidden" name="q" value="{{ $q }}">
                        @endif
                    </div>
                </form>

                @if ($pilihan)
                    <div class="card-lg p-5 lg:p-6">
                        <h3 class="mb-4 text-[13px] font-semibold text-ink">Pratinjau etiket</h3>
                        <div class="space-y-3">
                            @forelse ($pilihan->items as $item)
                                <div class="rounded-[10px] border border-line bg-surface px-4 py-3.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-[13px] font-semibold tracking-[.02em] text-ink">APOTEK VOCARA</p>
                                        <p class="text-[12.5px] text-muted">No. RSP-{{ str_pad((string) $pilihan->id, 4, '0', STR_PAD_LEFT) }}</p>
                                    </div>
                                    <p class="mt-1 text-[13px] font-semibold text-ink">{{ $pilihan->visit->patient?->nama_lengkap }} · {{ $pilihan->visit->patient?->no_rm ?? 'RM belum terbit' }}</p>
                                    <p class="mt-1.5 text-[16px] leading-[1.3] font-semibold text-ink">{{ $item->nama_obat ?: $item->medicine?->nama }}</p>
                                    <p class="mt-1 text-[13px] text-ink">
                                        {{ $item->dosis ?: 'Dosis belum ditulis' }} · {{ $item->aturan_pakai ?: 'Aturan pakai belum ditulis' }} · habiskan {{ $item->jumlah }} {{ $item->medicine?->satuan ?? '' }}
                                    </p>
                                    <p class="mt-1 text-[12.5px] text-muted">{{ $pilihan->created_at?->locale('id')->translatedFormat('d M Y') }} · {{ $pilihan->visit->doctor?->user?->name }}</p>
                                </div>
                            @empty
                                <p class="text-[13px] text-muted">Resep ini belum berisi obat, jadi belum ada etiket yang bisa dicetak.</p>
                            @endforelse
                        </div>

                        @if ($pilihan->items->isNotEmpty())
                            <div class="mt-5 flex sm:justify-end">
                                <a href="{{ route('apoteker.resep.etiket', $pilihan) }}" target="_blank" class="btn-primary w-full justify-center sm:w-auto">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                    Cetak {{ $pilihan->items->count() }} etiket
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if ($pilihan)
                <aside class="space-y-4">
                <section class="card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="section-title">Status resep</h2>
                        <span class="{{ ['menunggu' => 'pill-amber', 'disiapkan' => 'pill-primary', 'selesai' => 'pill-green'][$pilihan->status] ?? 'pill-neutral' }}">{{ ucfirst($pilihan->status) }}</span>
                    </div>
                    <p class="mt-2 text-[14px] font-semibold text-ink">RSP-{{ str_pad((string) $pilihan->id, 4, '0', STR_PAD_LEFT) }} · {{ $pilihan->visit->patient?->nama_lengkap }}</p>
                    <p class="mt-0.5 text-[12.5px] text-muted">{{ $pilihan->visit->doctor?->user?->name }} · {{ $pilihan->visit->poli?->nama }}</p>
                    <p class="mt-3 text-[12.5px] leading-[1.5] text-muted">Etiket bisa dicetak sebelum obat diserahkan ke pasien.</p>
                </section>

                <section class="card p-5">
                    <h3 class="text-[14px] font-semibold text-ink">Isi etiket</h3>
                    <ul class="mt-2.5 space-y-2 text-[12.5px] leading-[1.45] text-muted">
                        @foreach (['Nama pasien dan nomor rekam medis.', 'Nama obat, dosis, dan aturan pakai.', 'Tanggal resep dan nama dokter.', 'Serahkan obat hanya dengan etiket.'] as $isi)
                            <li class="flex items-start gap-2">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0 text-green-ink" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                <span>{{ $isi }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
                </aside>
            @endif
        </div>
    @endif
@endsection
