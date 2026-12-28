@php
    $selaluTampil = $selaluTampil ?? false;
    $mulai = $paginator->firstItem() ?? 0;
    $akhir = $paginator->lastItem() ?? 0;
    $teks = $paginator->total() > 0
        ? "Menampilkan {$mulai}–{$akhir} dari {$paginator->total()}".($suffix ?? '')
        : 'Tidak ada data';
@endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-[12.5px] leading-[1.45] text-muted">{{ $teks }}</p>

    @if ($selaluTampil || $paginator->lastPage() > 1)
        <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-faint opacity-50">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface text-muted no-underline hover:bg-slate-50 hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif

            <span class="px-1.5 text-[12.5px] leading-[1.45] text-muted">{{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface text-muted no-underline hover:bg-slate-50 hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @else
                <span aria-disabled="true" class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-faint opacity-50">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </span>
            @endif
        </nav>
    @endif
</div>
