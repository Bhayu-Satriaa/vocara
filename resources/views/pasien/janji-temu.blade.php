@extends('layouts.app')

@section('judul', 'Janji Temu')
@section('crumb', 'Janji Temu Online')

@section('isi')
    @php
        $terverifikasi = $dataDiri->filter(fn ($p) => $p->sudahTerverifikasi());
        $profilSiap = $terverifikasi->first();
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Buat janji temu</h1>
        <p class="page-sub">Pilih data diri, dokter, lalu tanggal. Jam yang muncul hanya jam kosong.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-4">
            {{-- Banner chatbot --}}
            <div class="flex flex-col items-stretch gap-3 rounded-[14px] border border-primary-soft bg-primary-soft px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="min-w-0">
                    <p class="text-[15px] font-semibold text-ink">Buat janji temu dengan chatbot</p>
                    <p class="mt-0.5 text-[13px] leading-[1.5] text-muted">Tanyakan informasi/FAQ klinik atau buat janji temu lewat chatbot. Chatbot tidak memilihkan poli berdasarkan keluhan.</p>
                </div>
                <a href="{{ route('pasien.chat') }}" class="btn-primary w-full shrink-0 justify-center sm:w-auto">Buka chatbot</a>
            </div>

            {{-- Form booking manual --}}
            <section class="card-lg p-5 lg:p-6">
                <h2 class="section-title">Pilih dokter dan jam sendiri</h2>
                <p class="mt-0.5 text-[13px] leading-[1.5] text-muted">Tentukan poli, dokter, tanggal, lalu pilih jam kosong.</p>

                @error('janji')
                    <p class="mt-4 rounded-[10px] border border-danger/25 bg-danger-soft p-3 text-[13px] text-danger">{{ $message }}</p>
                @enderror

                @if ($terverifikasi->isEmpty())
                    <div class="mt-4 rounded-[10px] border border-amber-soft bg-amber-soft/50 p-4 text-[13.5px] leading-relaxed text-amber-ink">
                        <p class="font-semibold">Belum ada data diri yang terverifikasi.</p>
                        <p class="mt-1">
                            Janji temu online hanya untuk data diri yang sudah dicocokkan petugas dengan KTP.
                            Datang ke klinik dengan membawa kartu QR ({{ route('pasien.qr') }}) — petugas memverifikasi
                            identitas sekaligus menerbitkan nomor rekam medis. Setelah itu form ini bisa dipakai.
                        </p>
                    </div>
                @else
                    <form method="GET" action="{{ route('pasien.janji.index') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="label">Data diri</span>
                            <select name="pasien_id" class="input">
                                @foreach ($terverifikasi as $p)
                                    <option value="{{ $p->id }}" @selected($terpilih?->id === $p->id)>
                                        {{ $p->nama_lengkap }} ({{ $p->hubungan_keluarga }})
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="label">Dokter</span>
                            <select name="dokter_id" class="input">
                                <option value="">-- pilih dokter --</option>
                                @foreach ($dokter as $d)
                                    <option value="{{ $d->id }}" @selected($dokterPilihan?->id === $d->id)>
                                        {{ $d->user->name }} — {{ $d->poli?->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block sm:max-w-[240px]">
                            <span class="label">Tanggal</span>
                            <input type="date" name="tanggal" value="{{ $tanggal }}" min="{{ now()->toDateString() }}" class="input">
                        </label>

                        <div class="flex items-end sm:col-span-2">
                            <button type="submit" class="btn-secondary w-full justify-center sm:w-auto">Lihat jam kosong</button>
                        </div>
                    </form>

                    @if ($janjiAktif)
                        <div class="mt-4 rounded-[10px] border border-amber-soft bg-amber-soft/50 p-4 text-[13.5px] leading-relaxed text-amber-ink">
                            <p class="font-semibold">Masih ada janji aktif</p>
                            <p class="mt-1">
                                Data diri <strong>{{ $terpilih->nama_lengkap }}</strong> masih punya janji/kunjungan aktif
                                pada {{ $janjiAktif->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }}
                                jam {{ substr((string) $janjiAktif->jam, 0, 5) }} ({{ $janjiAktif->status }}).
                                Selesaikan atau batalkan dulu sebelum membuat janji baru.
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('pasien.janji.saya') }}" class="btn-secondary btn-sm">Lihat janji saya</a>
                                <a href="{{ route('pasien.riwayat') }}" class="btn-secondary btn-sm">Riwayat kunjungan</a>
                            </div>
                        </div>
                    @endif

                    @if ($dokterPilihan && $tanggal && ! $janjiAktif)
                        <div class="mt-5 border-t border-line-soft pt-5">
                            <h3 class="text-[15px] font-semibold text-ink">{{ $dokterPilihan->user->name }} — {{ $dokterPilihan->poli?->nama }}</h3>
                            <p class="mt-0.5 text-[12.5px] text-muted">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y') }}</p>

                            @error('jam')
                                <p class="mt-3 rounded-[10px] border border-danger/25 bg-danger-soft p-3 text-[13px] text-danger">{{ $message }}</p>
                            @enderror

                            @if ($slot === [])
                                <p class="page-sub mt-3">Tidak ada jam kosong pada tanggal itu. Coba tanggal lain.</p>
                            @else
                                <form method="POST" action="{{ route('pasien.janji.simpan') }}" class="mt-4">
                                    @csrf
                                    <input type="hidden" name="patient_id" value="{{ old('patient_id', $terpilih?->id ?? $terverifikasi->first()->id) }}">
                                    <input type="hidden" name="dokter_id" value="{{ $dokterPilihan->id }}">
                                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                                    <p class="label">Jam kosong</p>
                                    <div class="mb-4 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                                        @foreach ($slot as $jam)
                                            <label class="block cursor-pointer">
                                                <input type="radio" name="jam" value="{{ $jam }}" class="peer sr-only" @checked(old('jam') === $jam)>
                                                <span class="flex h-[38px] w-full items-center justify-center rounded-[9px] border border-line bg-surface px-3 text-[13px] font-semibold text-ink transition peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white sm:w-auto">
                                                    {{ $jam }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>

                                    <label class="mb-4 block">
                                        <span class="label">Keluhan awal (Opsional)</span>
                                        <textarea name="keluhan_awal" rows="2" maxlength="255" class="input" placeholder="Mis. demam 3 hari, batuk berdahak">{{ old('keluhan_awal') }}</textarea>
                                    </label>

                                    <div class="flex sm:justify-end">
                                        <button type="submit" class="btn-primary w-full justify-center sm:w-auto">Simpan janji</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif
                @endif
            </section>
        </div>

        {{-- Kolom kanan --}}
        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Syarat janji temu online</h2>
                <ul class="mt-3 space-y-2 text-[12.5px] leading-[1.5] text-muted">
                    <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span><span>Hanya untuk data diri yang sudah terverifikasi KTP.</span></li>
                    <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span><span>Jam yang tampil hanya slot kosong dokter.</span></li>
                    <li class="flex items-start gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span><span>Bisa juga lewat chatbot — hasil tercatat sama.</span></li>
                </ul>
            </section>

            <section class="card p-5">
                <h2 class="section-title">Data diri terverifikasi</h2>
                @if ($profilSiap)
                    <p class="mt-3 text-[13.5px] font-semibold text-ink">{{ $profilSiap->nama_lengkap }} · {{ $profilSiap->hubungan_keluarga }}</p>
                    <p class="mt-0.5 text-[12.5px] text-muted"><span class="font-mono">{{ $profilSiap->no_rm ?? 'RM belum terbit' }}</span> · siap booking</p>
                @else
                    <p class="mt-3 text-[12.5px] leading-[1.5] text-muted">Belum ada data diri terverifikasi. Datang ke klinik untuk verifikasi KTP di kunjungan pertama.</p>
                @endif
            </section>
        </aside>
    </div>
@endsection
