@extends('layouts.app')

@section('judul', 'Dashboard Pasien')
@section('crumb', 'Beranda')

@section('isi')
    @php
        $layanan = [
            ['label' => 'Buat Janji Temu', 'sub' => 'Pilih poli, dokter, jam', 'href' => route('pasien.janji.index'), 'ikon' => 'kalender'],
            ['label' => 'Janji Saya', 'sub' => 'Cek & batalkan janji', 'href' => route('pasien.janji.saya'), 'ikon' => 'daftar'],
            ['label' => 'Kartu QR', 'sub' => 'QR untuk check-in', 'href' => route('pasien.qr'), 'ikon' => 'kartu'],
            ['label' => 'Data Diri', 'sub' => 'Profil anggota keluarga', 'href' => route('pasien.profil'), 'ikon' => 'user'],
            ['label' => 'Tanya Asisten AI', 'sub' => 'Info/FAQ & buat janji', 'href' => route('pasien.chat'), 'ikon' => 'chat'],
        ];
        $janjiBerikut = $pasien ? ($ringkasan['janji']->first() ?? null) : null;
        $terakhir = $pasien ? $ringkasan['terakhir'] : null;
        $dxTerakhir = $terakhir?->medicalRecord?->diagnoses?->first()?->disease?->kode_icd10;
        $terverifikasi = $pasien?->sudahTerverifikasi() ?? false;
    @endphp

    @if ($pasien)
        <div class="mb-5">
            <h1 class="page-title">Halo, {{ $pasien->nama_lengkap }}</h1>
            <p class="page-sub">
                {{ now()->locale('id')->translatedFormat('l, j F Y') }} &middot;
                {{ $terverifikasi ? 'Terverifikasi' : 'Belum terverifikasi' }} &middot;
                {{ $pasien->no_rm ?? 'RM belum terbit' }}
            </p>
        </div>

        @if ($peringatan)
            @php $visitPeringatan = $peringatan['visit']; @endphp
            <div role="status"
                 class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-[12px] border border-amber-soft bg-amber-soft px-4 py-3">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-surface text-amber-ink">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <div>
                        <p class="text-[14px] font-bold text-amber-ink">
                            {{ $peringatan['lewat'] ? 'Janji temu hari ini sudah lewat' : 'Janji temu sudah dekat' }}
                        </p>
                        <p class="mt-0.5 text-[13px] text-amber-ink">
                            {{ $visitPeringatan->doctor?->user?->name }} &middot; {{ $visitPeringatan->poli?->nama }} —
                            {{ $peringatan['tanggal_teks'] }}, pukul {{ substr((string) $visitPeringatan->jam, 0, 5) }}
                            ({{ $peringatan['sisa_teks'] }}).
                            @if ($peringatan['lewat']) Segera hubungi petugas pendaftaran. @endif
                        </p>
                    </div>
                </div>
                <a href="{{ $peringatan['tautan'] }}"
                   class="inline-flex h-[34px] shrink-0 items-center rounded-[9px] border border-amber-soft bg-surface px-3 text-[12.5px] font-semibold text-amber-ink no-underline hover:bg-amber-50">
                    {{ $peringatan['tombol'] }}
                </a>
            </div>
        @endif

        {{-- 3 kartu ringkasan --}}
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="text-[12px] font-medium text-muted">Status data diri</p>
                <div class="mt-1.5">
                    <span class="{{ $terverifikasi ? 'pill-green' : 'pill-amber' }}">{{ $terverifikasi ? 'Terverifikasi' : 'Belum terverifikasi' }}</span>
                </div>
                <p class="mt-1 text-[12px] leading-[1.4] text-muted">
                    {{ $terverifikasi ? 'Identitas sudah dicocokkan petugas.' : 'Cocokkan KTP di loket saat kunjungan pertama.' }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[12px] font-medium text-muted">Janji berikutnya</p>
                <p class="mt-1.5 text-[18px] leading-[1.25] font-bold tracking-[-0.3px] text-ink">
                    {{ $janjiBerikut ? $janjiBerikut->tgl_kunjungan->locale('id')->translatedFormat('D, j M').' · '.substr((string) $janjiBerikut->jam, 0, 5) : 'Belum ada' }}
                </p>
                <p class="mt-1 truncate text-[12px] leading-[1.4] text-muted">
                    {{ $janjiBerikut ? ($janjiBerikut->doctor?->user?->name ?? 'Dokter').' · '.($janjiBerikut->poli?->nama ?? 'Poli') : 'Buat janji temu untuk memeriksakan keluhan.' }}
                </p>
            </div>
            <div class="card p-4">
                <p class="text-[12px] font-medium text-muted">Kunjungan terakhir</p>
                <p class="mt-1.5 text-[18px] leading-[1.25] font-bold tracking-[-0.3px] text-ink">
                    {{ $terakhir ? $terakhir->tgl_kunjungan->locale('id')->translatedFormat('j M Y') : 'Belum ada' }}
                </p>
                <p class="mt-1 truncate text-[12px] leading-[1.4] text-muted">
                    {{ $terakhir ? trim(($dxTerakhir ? $dxTerakhir.' · ' : '').($terakhir->doctor?->user?->name ?? ''), ' ·') : 'Belum ada riwayat kunjungan.' }}
                </p>
            </div>
        </div>

        {{-- Layanan --}}
        <section class="mt-5">
            <h2 class="section-title mb-3">Layanan</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($layanan as $item)
                    <a href="{{ $item['href'] }}"
                       class="card flex flex-col gap-2 p-4 no-underline hover:border-primary/40 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                        <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary sm:flex">
                            @switch($item['ikon'])
                                @case('daftar')
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                                    @break
                                @case('kartu')
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                    @break
                                @case('user')
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    @break
                                @case('chat')
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                    @break
                                @default
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            @endswitch
                        </span>
                        <span class="block text-[13.5px] leading-[1.35] font-semibold text-ink">{{ $item['label'] }}</span>
                        <span class="block text-[12px] leading-[1.4] text-muted">{{ $item['sub'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Ajakan AI --}}
        <a href="{{ route('pasien.chat') }}"
           class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-[14px] border border-primary-soft bg-primary-soft px-6 py-5 no-underline">
            <span class="min-w-0">
                <span class="block text-[16px] leading-[1.35] font-semibold text-ink">Butuh info klinik atau mau buat janji temu?</span>
                <span class="mt-1 block text-[13px] leading-[1.5] text-muted">Tanyakan informasi/FAQ atau buat janji temu lewat chatbot. Chatbot tidak memilihkan poli berdasarkan keluhan.</span>
            </span>
            <span class="btn-primary w-full shrink-0 justify-center sm:w-auto">Tanya chatbot</span>
        </a>
    @else
        <div class="card p-8">
            <div class="max-w-xl">
                <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-soft text-amber-ink">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </span>
                <h2 class="text-[20px] font-bold text-ink">Lengkapi profil dulu</h2>
                <p class="mt-2 text-[14px] leading-relaxed text-slate-700">
                    Nomor WA wajib diisi supaya kartu QR dan booking bisa dipakai. Verifikasinya dilakukan
                    petugas saat kamu datang, bukan lewat OTP.
                </p>
                <div class="mt-6">
                    <a href="{{ route('pasien.profil') }}" class="btn-primary">Lengkapi profil</a>
                </div>
            </div>
        </div>
    @endif
@endsection
