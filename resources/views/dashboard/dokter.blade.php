@extends('layouts.app')

@section('judul', 'Dashboard Dokter')

@section('isi')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Dashboard dokter</h1>
            <p class="page-sub">
                Selamat datang, {{ $user->name }}.
                @if ($dokterData)
                    · {{ $dokterData['doctor']->poli?->nama ?? 'Poli' }}@if ($dokterData['doctor']->spesialisasi) ({{ $dokterData['doctor']->spesialisasi }})@endif
                @endif
            </p>
        </div>
        <a href="{{ route('dokter.antrean.index') }}" class="btn-primary shrink-0">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Buka antrean pasien
        </a>
    </div>

    @if (! $dokterData)
        <div class="rounded-[14px] border border-amber-soft bg-amber-soft p-5 text-[13px] leading-[1.5] text-amber-ink">
            <p class="font-semibold">Profil dokter belum tertaut</p>
            <p class="mt-1">Akun ini memiliki role <span class="font-mono font-semibold">dokter</span>, tetapi belum terhubung ke data poli/dokter di tabel <span class="font-mono">doctors</span>. Hubungi admin untuk menautkan profil praktik.</p>
        </div>
    @else
        @php
            $stats = [
                ['label' => 'Total pasien hari ini', 'nilai' => $dokterData['stats']['total'], 'warna' => 'bg-primary-soft text-primary', 'href' => route('dokter.antrean.index', ['status' => 'semua']), 'ket' => 'Sudah check-in'],
                ['label' => 'Menunggu', 'nilai' => $dokterData['stats']['menunggu'], 'warna' => 'bg-amber-soft text-amber-ink', 'href' => route('dokter.antrean.index', ['status' => 'menunggu']), 'ket' => 'Siap dipanggil / diperiksa'],
                ['label' => 'Sedang diperiksa', 'nilai' => $dokterData['stats']['diperiksa'], 'warna' => 'bg-indigo-soft text-indigo-ink', 'href' => route('dokter.antrean.index', ['status' => 'diperiksa']), 'ket' => 'Dalam ruang konsultasi'],
                ['label' => 'Selesai diperiksa', 'nilai' => $dokterData['stats']['selesai'], 'warna' => 'bg-green-soft text-green-ink', 'href' => route('dokter.antrean.index', ['status' => 'selesai_periksa']), 'ket' => 'Lanjut farmasi / pembayaran'],
            ];
        @endphp

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($stats as $s)
                <a href="{{ $s['href'] }}" class="card flex items-center gap-3 p-4 no-underline hover:border-primary/40">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] {{ $s['warna'] }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-[12px] text-muted">{{ $s['label'] }}</span>
                        <span class="block text-[22px] leading-[1.2] font-bold tracking-[-0.8px] text-ink">{{ $s['nilai'] }}</span>
                        <span class="block truncate text-[11.5px] text-faint max-lg:hidden">{{ $s['ket'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        <section class="card-lg mt-5 p-5 lg:p-6">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <h2 class="section-title">Antrean pasien aktif hari ini</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">Pasien yang sedang diperiksa atau menunggu giliran di {{ $dokterData['doctor']->poli?->nama ?? 'poli Anda' }}.</p>
                </div>
                <a href="{{ route('dokter.antrean.index') }}" class="shrink-0 text-[12.5px] font-semibold text-primary no-underline hover:underline">Lihat semua &rarr;</a>
            </div>

            @forelse ($dokterData['berikutnya'] as $item)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft py-3 last:border-0 last:pb-0">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-primary-soft font-mono text-[12px] font-bold text-primary">#{{ $item->no_antrian ?? '-' }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $item->patient->nama_lengkap }}</p>
                            <p class="truncate font-mono text-[11.5px] text-faint">{{ $item->patient->no_rm }} · Jam {{ substr((string) $item->jam, 0, 5) }}</p>
                            @if ($item->keluhan_awal)
                                <p class="mt-0.5 line-clamp-1 text-[12px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="{{ $item->status === 'diperiksa' ? 'pill-primary' : 'pill-amber' }} capitalize">{{ $item->status }}</span>
                        @if ($item->status === 'menunggu')
                            <form method="POST" action="{{ route('dokter.kunjungan.mulai', $item) }}">
                                @csrf
                                <button type="submit" class="btn-primary btn-sm">Mulai periksa</button>
                            </form>
                        @else
                            <a href="{{ route('dokter.kunjungan.periksa', $item) }}" class="btn-secondary btn-sm text-primary">Lanjutkan periksa</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-line bg-slate-50 px-4 py-8 text-center text-[13px] text-muted">
                    Belum ada pasien aktif dalam antrean hari ini.
                </div>
            @endforelse
        </section>
    @endif
@endsection
