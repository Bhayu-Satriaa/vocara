<dialog id="modal-laporan-bayar-{{ $p->id }}" class="modal-app modal-center">
    <div class="sheet-panel">
        <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
        <div class="mb-4 flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Detail pembayaran</h2>
                <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted">
                    Kwitansi <span class="font-mono">{{ $p->nomor_kwitansi }}</span>
                </p>
            </div>
            <span class="shrink-0 rounded-md px-2.5 py-1 text-[11.5px] font-semibold {{ $p->lunas() ? 'bg-green-soft text-green-ink' : 'bg-rose-50 text-rose-600' }}">
                {{ $p->lunas() ? 'Lunas' : 'Belum bayar' }}
            </span>
            <button type="button" data-tutup-modal="modal-laporan-bayar-{{ $p->id }}" aria-label="Tutup"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <dl class="grid gap-x-4 gap-y-3 text-[13px] sm:grid-cols-2">
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Tanggal</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ ($p->dibayar_at ?? $p->created_at)?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Metode</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $p->metode ? ucfirst($p->metode) : '-' }}</dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Pasien</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $p->visit?->patient?->nama_lengkap ?? '-' }}</dd>
                @if ($p->visit?->patient?->no_rm)
                    <dd class="font-mono text-[11.5px] text-muted">{{ $p->visit->patient->no_rm }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Poli &amp; dokter</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $p->visit?->poli?->nama ?? '-' }}</dd>
                <dd class="text-[12px] text-muted">{{ $p->visit?->doctor?->user?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Total tagihan</dt>
                <dd class="mt-0.5 font-semibold text-ink">Rp{{ number_format((float) $p->total_bayar, 0, ',', '.') }}</dd>
                <dd class="text-[11.5px] text-muted">
                    Jasa Rp{{ number_format((float) $p->total_jasa, 0, ',', '.') }} · Obat Rp{{ number_format((float) $p->total_obat, 0, ',', '.') }}
                </dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Jumlah bayar</dt>
                <dd class="mt-0.5 font-semibold text-ink">
                    {{ $p->jumlah_bayar !== null ? 'Rp'.number_format((float) $p->jumlah_bayar, 0, ',', '.') : '-' }}
                </dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Kasir</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $p->kasir?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-[11.5px] font-medium text-muted">Dibayar pada</dt>
                <dd class="mt-0.5 font-medium text-ink">{{ $p->dibayar_at?->format('d/m/Y H:i') ?? '-' }}</dd>
            </div>
        </dl>

        <div class="mt-5 flex justify-end">
            <button type="button" data-tutup-modal="modal-laporan-bayar-{{ $p->id }}" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
        </div>
    </div>
</dialog>
