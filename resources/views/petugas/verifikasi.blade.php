@extends('layouts.app')

@section('judul', 'Antrean Verifikasi')
@section('crumb', 'Antrean verifikasi')
@section('main-class', 'max-w-none px-6 xl:px-8 pt-9 pb-14 max-[1080px]:px-4 max-[1080px]:pt-7')

@section('isi')
    <div>
        <div class="mb-6">
            <h1 class="text-[24px] leading-tight font-bold tracking-tight text-ink">Antrean verifikasi</h1>
            <p class="mt-1 text-sm text-muted">
                Data diri buatan pasien yang belum dicocokkan dengan KTP. Belum masuk data master sampai diverifikasi petugas.
            </p>
        </div>

        <div class="overflow-hidden rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <p class="text-[13px] font-medium text-muted">{{ $pasien->total() }} data diri menunggu verifikasi</p>
                <form method="GET" action="{{ route('petugas.verifikasi.index') }}" class="flex items-center gap-2">
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau nomor WA..."
                           class="h-[34px] w-64 rounded-[8px] border border-line bg-white px-3 text-[13px] text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                    <button type="submit"
                            class="inline-flex h-[34px] items-center rounded-[8px] bg-primary px-3.5 text-[13px] font-semibold text-white hover:bg-primary-hover">
                        Cari
                    </button>
                    @if ($cari !== '')
                        <a href="{{ route('petugas.verifikasi.index') }}"
                           class="inline-flex h-[34px] items-center rounded-[8px] border border-line px-3 text-[13px] font-medium text-muted no-underline hover:bg-slate-50">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-sm capitalize tracking-tight text-ink/80">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nama</th>
                            <th class="px-5 py-3 font-semibold">No WA</th>
                            <th class="px-5 py-3 font-semibold">Tgl lahir</th>
                            <th class="px-5 py-3 font-semibold">Terdaftar</th>
                            <th class="w-[1%] whitespace-nowrap px-5 py-3 text-left font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($pasien as $p)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink">{{ $p->nama_lengkap }}</p>
                                    <p class="mt-0.5 text-[12px] text-muted">{{ $p->hubungan_keluarga }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-muted">{{ $p->no_wa }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-muted">{{ $p->tgl_lahir?->format('d/m/Y') ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-muted">{{ $p->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('petugas.scan.hasil', $p) }}"
                                       class="inline-flex h-[32px] items-center rounded-[8px] border border-line px-3 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                                        Buka data
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-muted">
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

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3">
                <p class="text-[12.5px] text-muted">
                    Halaman {{ $pasien->currentPage() }} dari {{ $pasien->lastPage() }}
                </p>
                @include('admin._pagination', ['paginator' => $pasien])
            </div>
        </div>
    </div>
@endsection
