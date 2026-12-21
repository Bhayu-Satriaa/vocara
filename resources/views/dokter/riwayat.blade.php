@extends('layouts.app')

@section('judul', 'Riwayat Rekam Medis')

@section('isi')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Riwayat rekam medis</h1>
            <p class="page-sub">Pemeriksaan yang sudah Anda simpan, terbaru di atas.</p>
        </div>
        <a href="{{ route('dokter.antrean.index') }}" class="btn-secondary shrink-0">Pasien hari ini</a>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <form method="GET" action="{{ route('dokter.riwayat') }}" class="mb-4 flex flex-wrap items-center gap-2.5">
            <label class="relative min-w-0 flex-1 sm:max-w-[340px]">
                <span class="sr-only">Cari riwayat</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama pasien atau no. RM..."
                       class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <button type="submit" class="btn-primary">Cari</button>
            @if ($searchQuery !== '')
                <a href="{{ route('dokter.riwayat') }}" class="btn-secondary">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Tanggal</th>
                        <th class="px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">Diagnosis</th>
                        <th class="px-4 py-3 text-center font-semibold">Resep</th>
                        <th class="rounded-r-lg px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($daftar as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="text-[13px] font-semibold text-ink">{{ $item->tgl_kunjungan?->translatedFormat('d M Y') }}</p>
                                <p class="font-mono text-[11px] text-faint">{{ $item->jam ? substr($item->jam, 0, 5) : '-' }} WITA</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="cell-strong">{{ $item->patient->nama_lengkap }}</p>
                                <p class="font-mono text-[11px] text-faint">{{ $item->patient->no_rm }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($item->medicalRecord?->diagnoses ?? [] as $diagnosis)
                                        <span class="rounded-md px-1.5 py-0.5 font-mono text-[10.5px] font-semibold {{ $diagnosis->tipe === 'primer' ? 'bg-primary-soft text-primary' : 'bg-slate-100 text-slate-600' }}">{{ $diagnosis->disease?->kode_icd10 }}</span>
                                    @empty
                                        <span class="text-[11.5px] text-faint">Tanpa kode ICD-10</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($item->prescription)
                                    <span class="pill-indigo">{{ $item->prescription->items()->count() }} obat · {{ $item->prescription->status }}</span>
                                @else
                                    <span class="text-[11.5px] text-faint">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-secondary btn-sm">Buka</a>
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

        @if ($daftar->hasPages())
            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $daftar, 'suffix' => ' rekam medis'])
            </div>
        @endif
    </div>
@endsection
