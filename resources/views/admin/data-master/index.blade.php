@extends('layouts.app')

@section('judul', 'Data Master')
@section('crumb', 'Data master')
@section('main-class', 'max-w-none px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div>
        <div class="mb-6">
            <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Data master</h1>
            <p class="mt-1 text-sm text-muted">Kelola data referensi klinik yang dipakai pendaftaran, pemeriksaan, dan pembayaran.</p>
        </div>

        @php
            $daftarMaster = [
                'poli' => 'Poli',
                'dokter' => 'Dokter',
                'layanan' => 'Layanan & tarif',
                'icd10' => 'Kode ICD-10',
            ];
        @endphp

        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($daftarMaster as $kunci => $label)
                <a href="{{ route('admin.data-master.index', $kunci) }}"
                   class="inline-flex h-[34px] items-center rounded-[8px] px-3.5 text-[13px] font-semibold no-underline {{ $master === $kunci ? 'bg-primary text-white' : 'border border-line bg-surface text-muted hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <p class="text-[13px] font-medium text-muted">{{ $items->total() }} {{ strtolower($judul) }}</p>
                <a href="{{ route('admin.data-master.create', $master) }}"
                   class="inline-flex h-[34px] items-center gap-2 rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white no-underline hover:bg-primary-hover">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah {{ strtolower($judul) }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                        <tr>
                            @foreach ($kolom as $k)
                                <th class="px-5 py-3 font-semibold">{{ $k['label'] }}</th>
                            @endforeach
                            <th class="w-[1%] whitespace-nowrap px-5 py-3 text-left font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($items as $item)
                            <tr class="hover:bg-slate-50/70">
                                @foreach ($kolom as $k)
                                    <td class="max-w-[280px] px-5 py-3.5 text-ink">{{ ($k['nilai'])($item) }}</td>
                                @endforeach
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.data-master.edit', [$master, $item->id]) }}"
                                           aria-label="Ubah {{ $judul }}"
                                           class="flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-slate-100 hover:text-ink">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                        </a>
                                        <form method="POST" action="{{ route('admin.data-master.destroy', [$master, $item->id]) }}"
                                              onsubmit="return confirm('Hapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus {{ $judul }}"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($kolom) + 1 }}" class="px-5 py-12 text-center text-sm text-muted">Belum ada data {{ strtolower($judul) }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                <p class="text-[12.5px] text-muted">
                    Halaman {{ $items->currentPage() }} dari {{ $items->lastPage() }}
                </p>
                @include('admin._pagination', ['paginator' => $items])
            </div>
        </div>
    </div>
@endsection
