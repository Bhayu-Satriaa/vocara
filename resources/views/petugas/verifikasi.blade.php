@extends('layouts.app')

@section('judul', 'Antrean Verifikasi')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Antrean verifikasi</h1>
        <p class="page-sub">Data diri buatan pasien yang belum dicocokkan dengan KTP. Belum masuk data master sampai diverifikasi petugas.</p>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <form method="GET" action="{{ route('petugas.verifikasi.index') }}" class="mb-4 flex flex-wrap items-center gap-2.5">
            <label class="relative min-w-0 flex-1 sm:max-w-[340px]">
                <span class="sr-only">Cari data diri</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau nomor WA..."
                       class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <button type="submit" class="btn-primary">Cari</button>
            @if ($cari !== '')
                <a href="{{ route('petugas.verifikasi.index') }}" class="btn-secondary">Reset</a>
            @endif
        </form>


        {{-- Versi mobile: daftar kartu --}}
        <div class="space-y-2.5 md:hidden">
            @forelse ($pasien as $pM)
                <div class="cursor-pointer rounded-[12px] border border-line p-3.5 transition-colors hover:border-primary/30 hover:bg-slate-50/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                     data-buka-url="{{ route('petugas.scan.hasil', $pM) }}" role="link" tabindex="0" aria-label="Detail {{ $pM->nama_lengkap }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $pM->nama_lengkap }}</p>
                            <p class="text-[12px] text-muted">{{ $pM->hubungan_keluarga }} · {{ $pM->no_wa }}</p>
                        </div>
                        <span class="pill-amber shrink-0">Belum verifikasi</span>
                    </div>
                    <p class="mt-2 text-[12px] text-muted">Lahir {{ $pM->tgl_lahir?->format('d/m/Y') ?? '-' }}</p>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">
                    @if ($cari !== '')
                        Tidak ada data diri cocok dengan "{{ $cari }}".
                    @else
                        Tidak ada data diri yang menunggu verifikasi.
                    @endif
                </p>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[720px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">No. WA</th>
                        <th class="px-4 py-3 font-semibold">Tgl lahir</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Terdaftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($pasien as $p)
                        <tr class="cursor-pointer transition-colors hover:bg-slate-50/70 focus-visible:outline-none focus-visible:bg-slate-50"
                            data-buka-url="{{ route('petugas.scan.hasil', $p) }}" role="link" tabindex="0" aria-label="Detail {{ $p->nama_lengkap }}">
                            <td class="px-4 py-3">
                                <p class="cell-strong">{{ $p->nama_lengkap }}</p>
                                <p class="cell-muted">{{ $p->hubungan_keluarga }}</p>
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-muted">{{ $p->no_wa }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-muted">{{ $p->tgl_lahir?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-muted">{{ $p->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">
                                @if ($cari !== '')
                                    Tidak ada data diri cocok dengan "{{ $cari }}".
                                @else
                                    Tidak ada data diri yang menunggu verifikasi.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $pasien, 'suffix' => ' data diri'])
        </div>
    </div>
@endsection
