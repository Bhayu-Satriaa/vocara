{{-- Panel dropdown profil (dipakai topbar desktop & mobile). Butuh: $uid, $user, $inisial, $peranBadge, $peranPanjang. --}}
<div data-dropdown-panel role="menu" aria-label="Detail profil pengguna"
     class="dropdown-panel absolute right-0 top-[calc(100%+8px)] z-50 w-[min(288px,calc(100vw-32px))] rounded-xl border border-line bg-surface p-4 shadow-[0_12px_32px_rgba(15,23,42,.12)]">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $warnaPeran }} text-[12.5px] leading-[1.3] font-semibold">{{ $inisial }}</span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-[14px] leading-[1.4] font-semibold text-ink">{{ $user->name }}</p>
            <p class="truncate text-[12px] leading-[1.45] text-muted">{{ $user->email }}</p>
        </div>
        <span class="shrink-0 rounded-[6px] px-2 py-0.5 text-[11px] leading-[1.3] font-semibold {{ $warnaPeran }}">{{ $peranBadge }}</span>
    </div>

    <div class="mt-3 border-t border-line-soft"></div>
    <dl class="space-y-1.5 py-2.5 text-[12.5px] leading-[1.45]">
        <div class="flex items-start justify-between gap-3">
            <dt class="text-muted">Nama lengkap</dt>
            <dd class="max-w-[168px] truncate text-right font-medium text-ink">{{ $user->name }}</dd>
        </div>
        <div class="flex items-start justify-between gap-3">
            <dt class="text-muted">Email</dt>
            <dd class="max-w-[168px] truncate text-right font-medium text-ink">{{ $user->email }}</dd>
        </div>
        @if (($user->role ?? null) !== 'pasien')
            <div class="flex items-start justify-between gap-3">
                <dt class="text-muted">Peran</dt>
                <dd class="text-right font-medium text-ink">{{ $peranPanjang }}</dd>
            </div>
        @endif
        <div class="flex items-start justify-between gap-3">
            <dt class="text-muted">Status akun</dt>
            <dd class="text-right font-medium text-ink">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
        </div>
    </dl>

    <div class="border-t border-line-soft pt-2">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" role="menuitem"
                    class="flex h-10 w-full items-center gap-2.5 rounded-lg px-2 text-[13.5px] font-medium text-ink hover:bg-slate-50">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="text-muted" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                Keluar
            </button>
        </form>
    </div>
</div>
