@extends('layouts.app')

@section('judul', 'Janji Temu')
@section('crumb', 'Janji Temu Online')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-start justify-between gap-4 max-[640px]:flex-col">
            <div>
                <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Buat janji temu</h1>
                <p class="text-sm text-muted">Pilih data diri, dokter, lalu tanggal. Jam yang muncul hanya jam kosong.</p>
            </div>
            <a href="{{ route('pasien.janji.saya') }}"
               class="inline-flex h-[38px] shrink-0 items-center rounded-[9px] border border-line bg-surface px-3.5 text-[13.5px] font-semibold text-ink no-underline hover:bg-slate-50">
                Janji saya
            </a>
        </div>

        @php $terverifikasi = $dataDiri->filter(fn ($p) => $p->sudahTerverifikasi()); @endphp

        {{-- Pintasan: jalur kedua untuk membuat janji, tetap lewat BookingService yang sama. --}}
        <div class="mb-6 grid gap-4 sm:grid-cols-2">
            <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <p class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Cara cepat</p>
                <p class="mt-1 text-[15px] font-semibold text-ink">Buat janji temu dengan chatbot</p>
                <p class="mt-1 mb-3 text-[13px] leading-relaxed text-muted">
                    Ceritakan keluhanmu, chatbot memilihkan poli dan jam, lalu membuat janji di sistem yang sama.
                </p>
                <a href="{{ route('pasien.chat') }}"
                   class="inline-flex h-[36px] items-center rounded-[9px] bg-primary px-3.5 text-[13px] font-semibold text-white no-underline hover:bg-primary-hover">
                    Buka chatbot
                </a>
            </div>

            <div class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <p class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Cara manual</p>
                <p class="mt-1 text-[15px] font-semibold text-ink">Pilih dokter dan jam sendiri</p>
                <p class="mt-1 mb-3 text-[13px] leading-relaxed text-muted">
                    Tentukan poli, dokter, tanggal, lalu pilih jam kosong. Hasilnya sama-sama tercatat sebagai janji temu.
                </p>
                <a href="{{ route('pasien.janji.saya') }}"
                   class="inline-flex h-[36px] items-center rounded-[9px] border border-line bg-surface px-3.5 text-[13px] font-semibold text-ink no-underline hover:bg-slate-50">
                    Lihat janji saya
                </a>
            </div>
        </div>

        @if ($terverifikasi->isEmpty())
            <div class="rounded-[14px] border border-amber-soft bg-amber-soft/50 p-5 text-[13.5px] leading-relaxed text-slate-700">
                <p class="font-semibold text-ink">Belum ada data diri yang terverifikasi.</p>
                <p class="mt-1">
                    Janji temu online hanya untuk data diri yang sudah dicocokkan petugas dengan KTP.
                    Datang ke klinik dengan membawa kartu QR ({{ route('pasien.qr') }}) — petugas memverifikasi
                    identitas sekaligus menerbitkan nomor rekam medis. Setelah itu form ini bisa dipakai.
                </p>
            </div>
        @else
            <form method="GET" action="{{ route('pasien.janji.index') }}" class="mb-6 rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm">
                        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Data diri</span>
                        <select name="pasien_id" class="h-[38px] w-full rounded-[9px] border border-line bg-surface px-3 text-sm text-ink">
                            @foreach ($terverifikasi as $p)
                                <option value="{{ $p->id }}" @selected($pasienId === $p->id)>
                                    {{ $p->nama_lengkap }} ({{ $p->hubungan_keluarga }})
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm">
                        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Dokter</span>
                        <select name="dokter_id" class="h-[38px] w-full rounded-[9px] border border-line bg-surface px-3 text-sm text-ink">
                            <option value="">-- pilih dokter --</option>
                            @foreach ($dokter as $d)
                                <option value="{{ $d->id }}" @selected($dokterPilihan?->id === $d->id)>
                                    {{ $d->user->name }} — {{ $d->poli?->nama }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block text-sm">
                        <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Tanggal</span>
                        <input type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->toDateString() }}"
                               class="h-[38px] w-full rounded-[9px] border border-line bg-surface px-3 text-sm text-ink">
                    </label>

                    <div class="flex items-end">
                        <button type="submit"
                                class="h-[38px] cursor-pointer rounded-[9px] bg-slate-800 px-3.5 text-[13.5px] font-semibold text-white hover:bg-slate-700">
                            Lihat jam kosong
                        </button>
                    </div>
                </div>
            </form>

            @if ($dokterPilihan && $tanggal)
                <div class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <h2 class="mb-1 text-[17px] font-semibold tracking-tight text-ink">
                        {{ $dokterPilihan->user->name }} — {{ $dokterPilihan->poli?->nama }}
                    </h2>
                    <p class="mb-4 text-xs text-muted">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, d F Y') }}</p>

                    @error('jam')
                        <p class="mb-3 rounded-[10px] border border-red-200 bg-red-50 p-3 text-[13px] text-red-800">{{ $message }}</p>
                    @enderror

                    @if ($slot === [])
                        <p class="text-sm text-muted">Tidak ada jam kosong pada tanggal itu. Coba tanggal lain.</p>
                    @else
                        <form method="POST" action="{{ route('pasien.janji.simpan') }}">
                            @csrf
                            <input type="hidden" name="pasien_id" value="{{ old('pasien_id', $pasienId ?: $terverifikasi->first()->id) }}">
                            <input type="hidden" name="dokter_id" value="{{ $dokterPilihan->id }}">
                            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                            <div class="mb-4 flex flex-wrap gap-2">
                                @foreach ($slot as $jam)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="jam" value="{{ $jam }}" class="peer sr-only" @checked(old('jam') === $jam)>
                                        <span class="inline-flex h-[36px] items-center rounded-[9px] border border-line px-3 text-[13px] font-semibold text-ink peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:text-primary">
                                            {{ $jam }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <label class="mb-4 block text-sm">
                                <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Keluhan awal (opsional)</span>
                                <input type="text" name="keluhan_awal" value="{{ old('keluhan_awal') }}" maxlength="255"
                                       class="h-[38px] w-full rounded-[9px] border border-line bg-surface px-3 text-sm text-ink"
                                       placeholder="mis. demam 3 hari">
                            </label>

                            <button type="submit"
                                    class="h-[38px] cursor-pointer rounded-[9px] bg-primary px-4 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
                                Simpan janji
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
