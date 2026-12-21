@extends('layouts.app')

@section('judul', 'Janji Saya')
@section('crumb', 'Janji Temu Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-start justify-between gap-4 max-[640px]:flex-col">
            <div>
                <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Janji temu saya</h1>
                <p class="text-sm text-muted">Pembatalan janji diajukan dulu dan menunggu persetujuan petugas; slot bebas setelah disetujui.</p>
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
                            @php $ajuan = $pembatalan[$item->id] ?? null; @endphp
                            @if ($ajuan)
                                <div class="rounded-[10px] border border-amber-soft bg-amber-soft px-3.5 py-3 text-[13px] text-amber-ink">
                                    <p class="font-semibold">Menunggu persetujuan petugas</p>
                                    <p class="mt-0.5">Alasan: {{ $ajuan->alasan }}</p>
                                </div>
                            @else
                                <form method="POST" action="{{ route('pasien.janji.batal', $item) }}" class="space-y-2">
                                    @csrf
                                    <div>
                                        <label for="alasan-{{ $item->id }}" class="sr-only">Alasan pembatalan</label>
                                        <textarea id="alasan-{{ $item->id }}" name="alasan" rows="2" maxlength="255" required
                                                  placeholder="Alasan pembatalan (wajib)"
                                                  class="w-full rounded-lg border border-line px-3 py-2 text-sm">{{ old('alasan') }}</textarea>
                                        @error('alasan')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <button type="submit"
                                            class="h-[36px] cursor-pointer rounded-[9px] border border-line bg-surface px-3.5 text-[13px] font-semibold text-red-700 hover:bg-red-50">
                                        Ajukan pembatalan
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
