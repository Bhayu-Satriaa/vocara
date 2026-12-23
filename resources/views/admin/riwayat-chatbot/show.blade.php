@extends('layouts.app')

@section('judul', 'Detail Percakapan Chatbot')

@section('isi')
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="page-title">Detail percakapan chatbot</h1>
            <p class="page-sub">
                {{ $percakapan->user?->name ?? '-' }} ({{ $percakapan->user?->email ?? '-' }})
                &middot; {{ $percakapan->patient?->nama_lengkap ?? 'tanpa data diri' }}
                @if ($percakapan->patient?->no_rm)
                    &middot; <span class="font-mono">{{ $percakapan->patient->no_rm }}</span>
                @endif
            </p>
        </div>
        <a href="{{ route('admin.riwayat-chatbot.index') }}" class="btn-secondary btn-sm shrink-0">Kembali</a>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="mb-4 flex flex-wrap items-center gap-2 text-[12px] text-muted">
            <span>Mulai: {{ $percakapan->started_at?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}</span>
            <span>&middot;</span>
            <span>{{ $percakapan->ended_at ? 'Selesai: '.$percakapan->ended_at->locale('id')->translatedFormat('d M Y H:i') : 'Masih aktif' }}</span>
            <span>&middot;</span>
            <span>{{ $pesan->count() }} pesan</span>
        </div>

        <div class="space-y-3">
            @forelse ($pesan as $baris)
                @if ($baris->pengirim === 'pengguna')
                    <div class="flex justify-end">
                        <div class="min-w-0 max-w-[85%]">
                            <div class="break-words whitespace-pre-wrap rounded-xl bg-primary px-3 py-2 text-sm text-white">
                                {{ $baris->isi }}
                            </div>
                            @if ($baris->tipe_input === 'suara')
                                <p class="mt-1 text-right text-[11px] text-muted">via suara</p>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="flex justify-start">
                        <div class="min-w-0 max-w-[85%]">
                            <div class="break-words whitespace-pre-wrap rounded-xl bg-canvas px-3 py-2 text-sm text-ink">
                                {{ $baris->isi }}
                            </div>
                            @if ($baris->intent)
                                <p class="mt-1 text-[11px] text-muted">intent: <span class="font-mono">{{ $baris->intent }}</span></p>
                            @endif
                        </div>
                    </div>
                @endif
            @empty
                <p class="text-sm text-muted">Percakapan ini belum punya pesan.</p>
            @endforelse
        </div>
    </div>
@endsection
