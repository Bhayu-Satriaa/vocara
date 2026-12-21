@extends('layouts.app')

@section('judul', 'Jadwal Dokter')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Jadwal dokter</h1>
        <p class="page-sub">Pilih dokter untuk mengatur hari praktiknya.</p>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">Poli</th>
                        <th class="px-4 py-3 font-semibold">Hari aktif</th>
                        <th class="rounded-r-lg px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($dokter as $d)
                        @php $inisial = collect(explode(' ', $d->user->name ?? '-'))->filter()->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode(''); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="avatar">{{ $inisial }}</span>
                                    <span class="cell-strong">{{ $d->user->name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-muted">{{ $d->poli->nama ?? '-' }}</td>
                            <td class="px-4 py-3 text-[12.5px] text-muted">{{ $d->jadwal_aktif_count }} hari</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.jadwal-dokter.show', $d) }}" class="btn-secondary btn-sm">Atur jadwal</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada dokter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $dokter, 'suffix' => ' dokter'])
        </div>
    </div>
@endsection
