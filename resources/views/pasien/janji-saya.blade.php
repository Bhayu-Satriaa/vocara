@extends('layouts.app')

@section('judul', 'Janji Saya')
@section('crumb', 'Janji Temu Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-start justify-between gap-4 max-[640px]:flex-col">
            <div>
                <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Janji temu saya</h1>
                <p class="text-sm text-muted">Janji berstatus booking bisa dibatalkan sendiri; slotnya langsung bebas lagi.</p>
            </div>
            <a href="{{ route('pasien.janji.index') }}"
               class="inline-flex h-[38px] shrink-0 items-center rounded-[9px] bg-primary px-3.5 text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                Buat janji
            </a>
        </div>

        @if ($janji->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Belum ada janji temu aktif.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($janji as $item)
                    <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <div class="mb-3 flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->patient->nama_lengkap }} &middot; {{ $item->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->poli?->nama }} &middot;
                                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }} jam
                                    {{ substr((string) $item->jam, 0, 5) }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-semibold {{ $item->status === 'booking' ? 'bg-primary-soft text-primary' : 'bg-green-soft text-green-ink' }}">
                                {{ $item->status === 'booking' ? 'booking' : 'sudah check-in' }}
                            </span>
                        </div>

                        @if ($item->keluhan_awal)
                            <p class="mb-3 text-[13px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                        @endif

                        @if ($item->status === 'booking')
                            <form method="POST" action="{{ route('pasien.janji.batal', $item) }}">
                                @csrf
                                <button type="submit"
                                        class="h-[36px] cursor-pointer rounded-[9px] border border-line bg-surface px-3.5 text-[13px] font-semibold text-red-700 hover:bg-red-50">
                                    Batalkan janji
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
