@extends('layouts.app')

@section('judul', 'Data Pasien')

@section('isi')
    @php
        $inisial = fn ($nama) => collect(explode(' ', (string) $nama))->filter()
            ->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Data pasien</h1>
            <p class="page-sub">Data master pasien terverifikasi di klinik. Data diri yang belum verifikasi ada di antrean verifikasi petugas.</p>
        </div>
        <button type="button" data-buka-modal="modal-pasien-baru" class="btn-primary shrink-0 max-sm:w-full max-sm:justify-center">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Pasien Baru
        </button>
    </div>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
        <div class="kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="kpi-label">Total pasien</p>
                <span class="kpi-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
            </div>
            <p class="flex items-baseline gap-1.5">
                <span class="kpi-value">{{ $ringkasan['total'] }}</span>
                <span class="kpi-unit">pasien</span>
            </p>
            <p class="kpi-note">Total data diri pasien</p>
        </div>
        <div class="kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="kpi-label">Terverifikasi</p>
                <span class="kpi-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                </span>
            </div>
            <p class="flex items-baseline gap-1.5">
                <span class="kpi-value">{{ $ringkasan['terverifikasi'] }}</span>
                <span class="kpi-unit">pasien</span>
            </p>
            <p class="kpi-note">Sudah dicocokkan dengan KTP</p>
        </div>
        <div class="kpi">
            <div class="flex items-start justify-between gap-3">
                <p class="kpi-label">Belum terverifikasi</p>
                <span class="kpi-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
            </div>
            <p class="flex items-baseline gap-1.5">
                <span class="kpi-value">{{ $ringkasan['belum'] }}</span>
                <span class="kpi-unit">pasien</span>
            </p>
            <p class="kpi-note">Menunggu verifikasi petugas</p>
        </div>
    </div>

    <div class="card-lg mt-5 p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.pasien.index') }}" class="flex flex-wrap items-center gap-2.5">
            <label class="relative min-w-0 flex-1 sm:max-w-[340px]">
                <span class="sr-only">Cari pasien</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, No. RM, atau WA..."
                       class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>

            <select name="status" aria-label="Filter status verifikasi" onchange="this.form.submit()"
                    class="h-10 rounded-[8px] border border-line bg-surface px-3 text-[13px] font-semibold text-ink focus:border-primary focus:outline-none">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="terverifikasi" @selected($status === 'terverifikasi')>Terverifikasi</option>
                <option value="belum" @selected($status === 'belum')>Belum terverifikasi</option>
            </select>

            <details class="relative ml-auto">
                <summary class="flex h-10 cursor-pointer list-none items-center gap-2 rounded-[8px] border border-line bg-surface px-3 text-[13px] font-semibold text-ink hover:bg-slate-50 [&::-webkit-details-marker]:hidden">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                    Filter lanjutan
                </summary>
                <div class="absolute right-0 z-20 mt-2 w-48 rounded-xl border border-line bg-surface p-1.5 shadow-[0_12px_32px_rgba(15,23,42,.12)]">
                    <p class="px-2 py-1 text-[11px] font-semibold text-faint">Jenis kelamin</p>
                    @foreach (['' => 'Semua', 'L' => 'Laki-laki', 'P' => 'Perempuan'] as $val => $label)
                        <a href="{{ request()->fullUrlWithQuery(['jk' => $val ?: null, 'page' => null]) }}"
                           class="flex h-8 items-center rounded-lg px-2 text-[12.5px] no-underline {{ ($jk ?? '') === $val ? 'bg-primary-soft font-semibold text-primary' : 'text-ink hover:bg-slate-50' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </details>

            @if ($cari !== '' || $status !== 'semua' || ($jk ?? '') !== '')
                <a href="{{ route('admin.pasien.index') }}" class="text-[12.5px] font-medium text-primary hover:underline">Reset</a>
            @endif
        </form>


        {{-- Versi mobile: daftar kartu --}}
        <div class="mt-4 space-y-2.5 md:hidden">
            @forelse ($pasien as $p)
                <div class="flex items-start gap-3 rounded-[12px] border border-line p-3.5">
                    <span class="avatar">{{ $inisial($p->nama_lengkap) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14px] font-semibold text-ink">{{ $p->nama_lengkap }}</p>
                        <p class="text-[12px] text-muted">{{ $p->no_wa }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="pill-neutral font-mono">{{ $p->no_rm ?? '—' }}</span>
                            <span class="text-[12px] text-muted">{{ $p->tgl_lahir?->format('d/m/Y') }}</span>
                            <span class="{{ $p->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">{{ $p->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum' }}</span>
                        </div>
                    </div>
                    <button type="button" data-detail-pasien="{{ $p->id }}" data-detail-url="{{ route('admin.pasien.show', $p) }}"
                            data-nama="{{ $p->nama_lengkap }}" aria-label="Detail {{ $p->nama_lengkap }}"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-line text-muted hover:bg-slate-50 hover:text-ink">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </button>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">
                    @if ($cari !== '')
                        Tidak ada pasien cocok dengan "{{ $cari }}".
                    @else
                        Belum ada data pasien.
                    @endif
                </p>
            @endforelse
        </div>

        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">No. RM</th>
                        <th class="px-4 py-3 font-semibold">Tgl lahir</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($pasien as $p)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="avatar">{{ $inisial($p->nama_lengkap) }}</span>
                                    <div class="min-w-0">
                                        <p class="cell-strong truncate">{{ $p->nama_lengkap }}</p>
                                        <p class="cell-muted">{{ $p->no_wa ?? '' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[12.5px] font-semibold text-ink">{{ $p->no_rm ?? '—' }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-ink">{{ $p->tgl_lahir?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $p->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">
                                    {{ $p->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" data-detail-pasien="{{ $p->id }}" data-detail-url="{{ route('admin.pasien.show', $p) }}"
                                        data-nama="{{ $p->nama_lengkap }}"
                                        aria-label="Detail {{ $p->nama_lengkap }}"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-[13px] text-muted">
                                @if ($cari !== '')
                                    Tidak ada pasien cocok dengan "{{ $cari }}".
                                @else
                                    Belum ada data pasien.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $pasien, 'suffix' => ' pasien'])
        </div>
    </div>

    {{-- Modal Pasien Baru: pendaftaran walk-in digabung ke halaman Data pasien. --}}
    <dialog id="modal-pasien-baru" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Pasien baru</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Daftarkan pasien walk-in; kartu QR & nomor RM dibuat otomatis.</p>
                </div>
                <button type="button" data-tutup-modal="modal-pasien-baru" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            @include('petugas.pasien._form', [
                'aksi' => route('petugas.pasien.store'),
                'tombol' => 'Daftarkan & Buat Kartu QR',
                'batalUrl' => route('admin.pasien.index'),
            ])
        </div>
    </dialog>

    @include('admin._modal-detail-pasien')

    @if ($errors->any())
        @push('scripts')
            <script>window.bukaModal('modal-pasien-baru');</script>
        @endpush
    @endif
@endsection
