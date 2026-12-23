@extends('layouts.app')

@section('judul', 'Riwayat Chatbot')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Riwayat percakapan chatbot</h1>
        <p class="page-sub">Daftar percakapan pasien dengan chatbot (baca saja). Riwayat ini bukan rekam medis.</p>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <form method="GET" action="{{ route('admin.riwayat-chatbot.index') }}" class="mb-4 flex flex-wrap items-center gap-2.5">
            <label class="min-w-0 flex-1 sm:max-w-[380px]">
                <span class="sr-only">Cari percakapan</span>
                <input type="search" name="cari" value="{{ $cari }}"
                       placeholder="Cari nama/email akun, nama pasien, atau No. RM..."
                       class="input h-10 w-full">
            </label>
            <button type="submit" class="btn-primary btn-sm">Cari</button>
            @if ($cari !== '')
                <a href="{{ route('admin.riwayat-chatbot.index') }}" class="btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-[13px]">
                <thead>
                    <tr class="table-head">
                        <th class="px-4 py-3 font-semibold">Mulai</th>
                        <th class="px-4 py-3 font-semibold">Akun</th>
                        <th class="px-4 py-3 font-semibold">Data diri</th>
                        <th class="px-4 py-3 font-semibold">Pesan</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($percakapan as $baris)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap text-ink">
                                {{ $baris->started_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink">{{ $baris->user?->name ?? '-' }}</p>
                                <p class="text-[12px] text-muted">{{ $baris->user?->email ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-ink">{{ $baris->patient?->nama_lengkap ?? '-' }}</p>
                                @if ($baris->patient?->no_rm)
                                    <p class="font-mono text-[12px] text-muted">{{ $baris->patient->no_rm }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-ink">{{ $baris->messages_count }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $baris->ended_at ? 'pill-neutral' : 'pill-green' }}">
                                    {{ $baris->ended_at ? 'Selesai' : 'Aktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.riwayat-chatbot.show', $baris) }}" class="btn-secondary btn-sm">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-muted">
                                {{ $cari !== '' ? 'Tidak ada percakapan cocok dengan "'.$cari.'".' : 'Belum ada percakapan chatbot.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('admin._pagination', ['paginator' => $percakapan])
    </div>
@endsection
