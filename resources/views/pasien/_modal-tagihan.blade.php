@php
    $labelMetode = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'bpjs' => 'BPJS'][$item->metode] ?? '-';
@endphp

<dialog id="modal-tagihan-pasien-{{ $item->id }}" class="modal-app modal-center">
    <div class="sheet-panel">
        <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
        <div class="mb-4 flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Detail tagihan</h2>
                <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted">
                    Kwitansi <span class="font-mono">{{ $item->nomor_kwitansi }}</span>
                </p>
            </div>
            <span class="shrink-0 rounded-md px-2.5 py-1 text-[11.5px] font-semibold {{ $item->lunas() ? 'bg-green-soft text-green-ink' : 'bg-amber-soft text-amber-ink' }}">
                {{ $item->lunas() ? 'Lunas' : 'Belum bayar' }}
            </span>
            <button type="button" data-tutup-modal="modal-tagihan-pasien-{{ $item->id }}" aria-label="Tutup"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <dl class="grid gap-x-4 gap-y-3 text-[13px]">
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Kunjungan</dt>
                <dd class="mt-0.5 font-medium text-ink">
                    {{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }}
                </dd>
                <dd class="text-[12px] text-muted">
                    {{ $item->visit?->poli?->nama ?? '-' }} · {{ $item->visit?->doctor?->user?->name ?? '-' }}
                </dd>
            </div>
            <div class="grid grid-cols-2 gap-3 rounded-[10px] border border-line bg-slate-50/60 px-4 py-3">
                <div class="flex justify-between gap-3">
                    <span class="text-muted">Jasa</span>
                    <span class="font-medium text-ink">Rp {{ number_format((float) $item->total_jasa, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-muted">Obat</span>
                    <span class="font-medium text-ink">Rp {{ number_format((float) $item->total_obat, 0, ',', '.') }}</span>
                </div>
                <div class="col-span-2 flex justify-between gap-3 border-t border-line-soft pt-2">
                    <span class="font-semibold text-ink">Total</span>
                    <span class="font-bold text-ink">Rp {{ number_format((float) $item->total_bayar, 0, ',', '.') }}</span>
                </div>
            </div>
            @if ($item->lunas())
                <div>
                    <dt class="text-[11.5px] font-medium text-muted">Metode</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $labelMetode }}</dd>
                </div>
                <div>
                    <dt class="text-[11.5px] font-medium text-muted">Dibayar</dt>
                    <dd class="mt-0.5 font-medium text-ink">{{ $item->dibayar_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
                </div>
                @if ($item->jumlah_bayar !== null)
                    <div>
                        <dt class="text-[11.5px] font-medium text-muted">Jumlah dibayar</dt>
                        <dd class="mt-0.5 font-medium text-ink">Rp {{ number_format((float) $item->jumlah_bayar, 0, ',', '.') }}</dd>
                    </div>
                @endif
            @else
                <p class="rounded-[10px] border border-amber-soft bg-amber-soft px-3.5 py-2.5 text-[12.5px] leading-[1.5] text-amber-ink">
                    Silakan lakukan pembayaran di kasir klinik. Status akan berubah menjadi lunas setelah kasir mencatat pembayaran.
                </p>
            @endif
        </dl>

        <div class="mt-5 flex justify-end">
            <button type="button" data-tutup-modal="modal-tagihan-pasien-{{ $item->id }}" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
        </div>
    </div>
</dialog>
