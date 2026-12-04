@extends('layouts.app')

@section('judul', 'Riwayat Rekam Medis')
@section('crumb', 'Dokter / Riwayat rekam medis')

@section('isi')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-[28px] font-bold tracking-tight text-ink max-[820px]:text-2xl">Riwayat Rekam Medis</h1>
                <p class="text-sm text-muted">Pemeriksaan yang sudah Anda simpan, terbaru di atas.</p>
            </div>
            <a href="{{ route('dokter.pasien.index') }}"
               class="inline-flex h-9 items-center gap-2 rounded-xl border border-line bg-surface px-3.5 text-xs font-semibold text-muted hover:text-ink shadow-xs no-underline">
                Pasien hari ini
            </a>
        </div>

        <form method="GET" action="{{ route('dokter.riwayat') }}"
              class="flex flex-wrap items-center gap-2.5 rounded-2xl border border-line bg-surface p-3.5 shadow-xs">
            <div class="relative min-w-[220px] flex-1">
                <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama pasien atau no. RM..."
                       class="h-9 w-full rounded-xl border border-line bg-canvas pl-9 pr-3 text-xs text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                <svg class="absolute left-3 top-2.5 text-muted" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <button type="submit" class="h-9 rounded-xl bg-slate-100 px-3.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">Cari</button>
            @if ($searchQuery !== '')
                <a href="{{ route('dokter.riwayat') }}" class="px-1 text-xs text-muted hover:text-red-600 no-underline">Reset</a>
            @endif
        </form>

        <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-canvas text-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Diagnosis</th>
                            <th class="px-4 py-3 text-center font-semibold">Resep</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-ink">{{ $item->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }}</p>
                                    <p class="font-mono text-[11px] text-faint">{{ $item->jam ? substr($item->jam, 0, 5) : '-' }} WITA</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="text-[13px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                                    <p class="font-mono text-[11px] text-faint">{{ $item->patient->no_rm }}</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($item->medicalRecord?->diagnoses ?? [] as $diagnosis)
                                            <span title="{{ $diagnosis->disease?->nama }}" class="rounded-md px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $diagnosis->tipe === 'primer' ? 'bg-primary-soft text-primary' : 'bg-slate-100 text-slate-600' }}">
                                                {{ $diagnosis->disease?->kode_icd10 }}
                                            </span>
                                        @empty
                                            <span class="text-[11px] text-faint">Tanpa kode ICD-10</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($item->prescription)
                                        <span class="rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">
                                            {{ $item->prescription->items()->count() }} obat &bull; {{ $item->prescription->status }}
                                        </span>
                                    @else
                                        <span class="text-[11px] text-faint">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('dokter.kunjungan.show', $item) }}"
                                       class="inline-flex h-8 items-center rounded-lg border border-line px-3 text-[11.5px] font-semibold text-muted hover:text-ink no-underline">
                                        Buka
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-muted">
                                    <p class="text-sm font-medium text-ink">Belum ada rekam medis tersimpan</p>
                                    <p class="mt-0.5 text-xs text-faint">Rekam medis muncul setelah Anda menyimpan pemeriksaan pasien.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftar->hasPages())
                <div class="border-t border-line bg-canvas px-4 py-3">{{ $daftar->links() }}</div>
            @endif
        </div>
    </div>
@endsection
