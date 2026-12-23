@extends('layouts.app')

@section('judul', 'Pencarian Admin')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Pencarian</h1>
        <p class="page-sub">Cari pasien, akun staf, atau log aktivitas di seluruh sistem.</p>
    </div>

    <div class="card p-4 lg:p-5">
        <form method="GET" action="{{ route('admin.cari') }}" class="flex flex-wrap items-center gap-2.5">
            <label class="relative min-w-0 flex-1">
                <span class="sr-only">Kata kunci</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $q }}" autofocus placeholder="Nama pasien, No. RM, nama/email akun, atau isi log..."
                       class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <button type="submit" class="btn-primary">Cari</button>
        </form>
    </div>

    @if ($q === '')
        <p class="mt-5 text-[13px] text-muted">Ketik kata kunci untuk mulai mencari.</p>
    @else
        <div class="mt-5 space-y-4">
            <section class="card p-4 lg:p-5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="section-title">Pasien <span class="text-[13px] font-normal text-muted">({{ $pasien->count() }})</span></h2>
                    <a href="{{ route('admin.pasien.index', ['cari' => $q]) }}" class="text-[12.5px] font-medium text-primary no-underline hover:underline">Lihat di Data pasien</a>
                </div>
                @forelse ($pasien as $p)
                    <a href="{{ route('admin.pasien.show', $p) }}" class="list-item mb-2 no-underline last:mb-0 hover:bg-slate-50">
                        <span class="avatar">{{ collect(explode(' ', $p->nama_lengkap))->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('') }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $p->nama_lengkap }}</span>
                            <span class="block truncate text-[12px] text-muted">{{ $p->no_rm ?? 'RM belum terbit' }} · {{ $p->no_wa }}</span>
                        </span>
                        <span class="{{ $p->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">{{ $p->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum' }}</span>
                    </a>
                @empty
                    <p class="text-[13px] text-muted">Tidak ada pasien cocok.</p>
                @endforelse
            </section>

            <section class="card p-4 lg:p-5">
                <h2 class="section-title mb-3">Akun staf <span class="text-[13px] font-normal text-muted">({{ $akun->count() }})</span></h2>
                @forelse ($akun as $u)
                    <a href="{{ route('admin.akun-staf.edit', $u) }}" class="list-item mb-2 no-underline last:mb-0 hover:bg-slate-50">
                        <span class="avatar">{{ collect(explode(' ', $u->name))->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('') }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14px] font-semibold text-ink">{{ $u->name }}</span>
                            <span class="block truncate text-[12px] text-muted">{{ $u->email }} · {{ ucfirst($u->role) }}</span>
                        </span>
                        <span class="{{ $u->is_active ? 'pill-green' : 'pill-neutral' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </a>
                @empty
                    <p class="text-[13px] text-muted">Tidak ada akun staf cocok.</p>
                @endforelse
            </section>

            <section class="card p-4 lg:p-5">
                <h2 class="section-title mb-3">Log aktivitas <span class="text-[13px] font-normal text-muted">({{ $log->count() }})</span></h2>
                @forelse ($log as $l)
                    <div class="border-b border-line-soft py-2.5 last:border-0">
                        <p class="text-[13.5px] text-ink">{{ $l->deskripsi }}</p>
                        <p class="mt-0.5 text-[12px] text-muted">
                            {{ $l->created_at?->locale('id')->translatedFormat('d M Y, H:i') }} · {{ $l->user->name ?? 'Sistem' }} · {{ $l->aksi }}
                        </p>
                    </div>
                @empty
                    <p class="text-[13px] text-muted">Tidak ada log cocok.</p>
                @endforelse
            </section>
        </div>
    @endif
@endsection
