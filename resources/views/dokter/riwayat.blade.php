@extends('layouts.app')

@section('judul', 'Riwayat Rekam Medis')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Riwayat Rekam Medis</h1>
        <p class="page-sub">Pemeriksaan yang sudah Anda simpan, terbaru di atas.</p>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-2.5">
            <form method="GET" action="{{ route('dokter.riwayat') }}" class="flex w-full min-w-0 flex-wrap items-center gap-2.5 sm:flex-1">
                <label class="relative block w-full sm:min-w-0 sm:flex-1 sm:max-w-[280px]">
                    <span class="sr-only">Cari riwayat</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari nama atau No. RM..."
                           class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
                </label>
                <button type="submit" class="btn-primary h-10 flex-1 justify-center px-4 sm:flex-none">Cari</button>
                <a href="{{ route('dokter.riwayat') }}" class="btn-secondary h-10 flex-1 justify-center px-4 no-underline sm:flex-none">Reset</a>
            </form>
            <p class="shrink-0 text-[12.5px] font-medium text-muted sm:ml-auto">{{ $daftar->total() }} rekam medis</p>
        </div>

        {{-- Tabel desktop --}}
        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">Diagnosis</th>
                        <th class="px-4 py-3 font-semibold">Resep</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($daftar as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <p class="text-[13px] font-semibold text-ink">{{ $item->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }}</p>
                                <p class="text-[11.5px] text-muted">{{ $item->jam ? substr($item->jam, 0, 5) : '-' }} WITA</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="cell-strong">{{ $item->patient->nama_lengkap }}</p>
                                <p class="cell-muted font-mono">{{ $item->patient->no_rm }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($item->medicalRecord?->diagnoses ?? [] as $diagnosis)
                                        <span class="rounded-md px-1.5 py-0.5 font-mono text-[10.5px] font-semibold {{ $diagnosis->tipe === 'primer' ? 'bg-primary-soft text-primary' : 'bg-slate-100 text-slate-600' }}">{{ $diagnosis->disease?->kode_icd10 }}</span>
                                    @empty
                                        <span class="text-[11.5px] text-faint">Tanpa kode ICD-10</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-[12.5px] text-muted">
                                @if ($item->prescription)
                                    {{ $item->prescription->items()->count() }} obat · {{ $item->prescription->status }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" aria-label="Buka rekam medis {{ $item->patient->nama_lengkap }}"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <p class="text-[13.5px] font-medium text-ink">Belum ada rekam medis tersimpan</p>
                                <p class="mt-0.5 text-[12px] text-faint">Rekam medis muncul setelah Anda menyimpan pemeriksaan pasien.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="mt-4 space-y-2.5 md:hidden">
            @forelse ($daftar as $item)
                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="block rounded-[12px] border border-line p-3.5 no-underline">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[12px] text-muted">{{ $item->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }} · {{ $item->jam ? substr($item->jam, 0, 5) : '-' }} WITA</p>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0 text-muted" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </div>
                    <p class="mt-1 truncate text-[14px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                    <p class="font-mono text-[11.5px] text-muted">{{ $item->patient->no_rm }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-1">
                        @forelse ($item->medicalRecord?->diagnoses ?? [] as $diagnosis)
                            <span class="rounded-md px-1.5 py-0.5 font-mono text-[10.5px] font-semibold {{ $diagnosis->tipe === 'primer' ? 'bg-primary-soft text-primary' : 'bg-slate-100 text-slate-600' }}">{{ $diagnosis->disease?->kode_icd10 }}</span>
                        @empty
                            <span class="text-[11.5px] text-faint">Tanpa kode ICD-10</span>
                        @endforelse
                    </div>
                    <p class="mt-1.5 text-[11.5px] text-muted">
                        @if ($item->prescription)
                            {{ $item->prescription->items()->count() }} obat · {{ $item->prescription->status }}
                        @else
                            —
                        @endif
                    </p>
                </a>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada rekam medis tersimpan.</p>
            @endforelse
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $daftar, 'suffix' => ' rekam medis'])
        </div>
    </div>
@endsection
