@extends('layouts.app')

@section('judul', 'Dashboard Petugas')

@section('isi')
    @php
        $stats = $petugasData['stats'] ?? ['menunggu' => 0, 'diperiksa' => 0, 'booking_pending' => 0, 'belum_verifikasi' => 0, 'scan_hari_ini' => 0];
        $antrean = $petugasData['antrean'] ?? collect();
        $booking = $petugasData['booking'] ?? collect();
        $perluVerifikasi = $petugasData['perluVerifikasi'] ?? collect();
        $namaDepan = explode(' ', trim($user->name))[0] ?? $user->name;

        $kpi = [
            ['label' => 'Antrean menunggu', 'nilai' => $stats['menunggu'], 'unit' => 'pasien', 'note' => 'Menunggu dipanggil ke poli', 'ikon' => 'users'],
            ['label' => 'Sedang diperiksa', 'nilai' => $stats['diperiksa'], 'unit' => 'pasien', 'note' => 'Sedang dilayani dokter', 'ikon' => 'dokter'],
            ['label' => 'Booking menunggu', 'nilai' => $stats['booking_pending'], 'unit' => 'booking', 'note' => 'Perlu konfirmasi petugas', 'ikon' => 'kalender'],
            ['label' => 'Verifikasi KTP', 'nilai' => $stats['belum_verifikasi'], 'unit' => 'pasien', 'note' => 'Menunggu pencocokan KTP', 'ikon' => 'kartu'],
            ['label' => 'Scan QR hari ini', 'nilai' => $stats['scan_hari_ini'], 'unit' => 'scan', 'note' => 'Check-in lewat pemindaian QR', 'ikon' => 'scan'],
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Dashboard petugas</h1>
            <p class="page-sub">Selamat datang kembali, {{ $namaDepan }}. Berikut ringkasan antrean dan pendaftaran hari ini.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ($kpi as $k)
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5 {{ $loop->last ? 'max-lg:col-span-2' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @switch($k['ikon'])
                            @case('dokter')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6a3 3 0 0 1-6 0V8"/></svg>
                                @break
                            @case('kalender')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                @break
                            @case('kartu')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                                @break
                            @case('scan')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                                @break
                            @default
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        @endswitch
                    </span>
                </div>
                <p class="flex items-baseline gap-1.5">
                    <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $k['nilai'] }}</span>
                    <span class="kpi-unit max-lg:text-[12px]">{{ $k['unit'] }}</span>
                </p>
                <p class="kpi-note max-lg:text-[11px]">{{ $k['note'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="card-lg p-5 lg:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('petugas.antrean.index') }}" class="bg-primary-soft text-primary rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Antrean</a>
                    <a href="{{ route('petugas.booking.index') }}" class="border border-line bg-surface text-muted hover:text-ink rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Booking online</a>
                    <a href="{{ route('petugas.verifikasi.index') }}" class="border border-line bg-surface text-muted hover:text-ink rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Verifikasi KTP</a>
                </div>
                <a href="{{ route('petugas.antrean.index') }}" class="btn-secondary btn-sm">Filter lanjutan</a>
            </div>

            <div class="mt-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="section-title">Antrean hari ini</h2>
                    <p class="mt-0.5 text-[12.5px] text-muted">{{ $antrean->count() }} antrean terbaru dari {{ $stats['menunggu'] }} pasien menunggu</p>
                </div>
                <a href="{{ route('petugas.antrean.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Lihat semua</a>
            </div>


            {{-- Versi mobile: daftar kartu --}}
            <div class="mt-3 space-y-2.5 md:hidden">
                @forelse ($antrean as $visitM)
                    @php
                        [$pillM, $labelM] = match ($visitM->status) {
                            'menunggu' => ['pill-amber', 'Menunggu'],
                            'diperiksa' => ['pill-primary', 'Sedang diperiksa'],
                            'farmasi', 'pembayaran' => ['pill-indigo', ucfirst($visitM->status)],
                            default => ['pill-green', ucfirst($visitM->status)],
                        };
                        $teksPanggilM = sprintf(
                            'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                            $visitM->no_antrian ?? '-',
                            $visitM->patient?->nama_lengkap ?? 'pasien',
                            $visitM->poli?->nama ?? 'ruang pemeriksaan'
                        );
                        $inisialM = collect(explode(' ', (string) ($visitM->patient?->nama_lengkap ?? 'P')))->filter()->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
                    @endphp
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-start gap-3">
                            <span class="avatar">{{ $inisialM }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $visitM->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="text-[12px] text-muted">{{ $visitM->no_antrian !== null ? '#'.$visitM->no_antrian : '-' }} · {{ $visitM->patient?->no_rm ?? 'RM belum terbit' }}</p>
                                <p class="mt-0.5 text-[12px] text-muted">{{ $visitM->poli?->nama ?? '—' }} · {{ $visitM->doctor?->user?->name ?? '—' }}</p>
                            </div>
                            <span class="{{ $pillM }} shrink-0">{{ $labelM }}</span>
                        </div>
                        <div class="mt-3 flex justify-end">
                            @if ($visitM->status === 'menunggu')
                                <button type="button" class="btn-primary btn-sm" data-panggil="{{ $visitM->id }}" data-teks="{{ $teksPanggilM }}">Panggil</button>
                            @elseif ($visitM->patient)
                                <a href="{{ route('petugas.scan.hasil', $visitM->patient) }}" class="btn-secondary btn-sm">Lihat detail</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada antrean aktif hari ini.</p>
                @endforelse
            </div>

            <div class="mt-3 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[560px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Poli &amp; dokter</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($antrean as $visit)
                            @php
                                [$pill, $label] = match ($visit->status) {
                                    'menunggu' => ['pill-amber', 'Menunggu'],
                                    'diperiksa' => ['pill-primary', 'Sedang diperiksa'],
                                    'farmasi', 'pembayaran' => ['pill-indigo', ucfirst($visit->status)],
                                    default => ['pill-green', ucfirst($visit->status)],
                                };
                                $teksPanggil = sprintf(
                                    'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                                    $visit->no_antrian ?? '-',
                                    $visit->patient?->nama_lengkap ?? 'pasien',
                                    $visit->poli?->nama ?? 'ruang pemeriksaan'
                                );
                                $inisial = collect(explode(' ', (string) ($visit->patient?->nama_lengkap ?? 'P')))->filter()->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <span class="avatar">{{ $inisial }}</span>
                                        <div class="min-w-0">
                                            <p class="cell-strong truncate">{{ $visit->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                            <p class="cell-muted">{{ $visit->no_antrian !== null ? '#'.$visit->no_antrian : '-' }} · {{ $visit->patient?->no_rm ?? 'RM belum terbit' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-[13px] text-ink">{{ $visit->poli?->nama ?? '—' }}</p>
                                    <p class="cell-muted">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                                <td class="px-4 py-3">
                                    @if ($visit->status === 'menunggu')
                                        <button type="button" class="btn-primary btn-sm" data-panggil="{{ $visit->id }}" data-teks="{{ $teksPanggil }}">Panggil</button>
                                    @elseif ($visit->patient)
                                        <a href="{{ route('petugas.scan.hasil', $visit->patient) }}" aria-label="Detail {{ $visit->patient->nama_lengkap }}"
                                           class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada antrean aktif hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <section class="card p-5">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <h2 class="section-title">Booking menunggu</h2>
                    <a href="{{ route('petugas.booking.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Kelola</a>
                </div>
                <p class="mb-2 text-[12px] text-muted">Perlu konfirmasi kedatangan</p>
                @forelse ($booking as $b)
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft py-2.5 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $b->patient?->nama_lengkap ?? 'Pasien' }}</p>
                            <p class="truncate text-[12px] text-muted">{{ $b->poli?->nama ?? 'Poli' }} · {{ $b->tgl_kunjungan?->format('d/m/Y') }} {{ substr((string) $b->jam, 0, 5) }}</p>
                        </div>
                        <span class="pill-amber shrink-0">Booking</span>
                    </div>
                @empty
                    <p class="text-[12.5px] text-muted">Tidak ada booking yang menunggu.</p>
                @endforelse
            </section>

            <section class="card p-5">
                <div class="mb-1 flex items-center justify-between gap-3">
                    <h2 class="section-title">Verifikasi KTP</h2>
                    <a href="{{ route('petugas.verifikasi.index') }}" class="text-[12.5px] font-semibold text-primary no-underline hover:underline">Lihat</a>
                </div>
                <p class="mb-2 text-[12px] text-muted">Menunggu pencocokan KTP</p>
                @forelse ($perluVerifikasi as $p)
                    <div class="flex items-center justify-between gap-3 border-b border-line-soft py-2.5 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $p->nama_lengkap }}</p>
                            <p class="truncate text-[12px] text-muted">{{ $p->no_wa }}</p>
                        </div>
                        <a href="{{ route('petugas.scan.hasil', $p) }}" class="btn-secondary btn-sm shrink-0">Buka</a>
                    </div>
                @empty
                    <p class="text-[12.5px] text-muted">Semua data diri sudah terverifikasi.</p>
                @endforelse
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const suarakan = (teks) => {
                    if (!('speechSynthesis' in window)) return;
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance(teks);
                    u.lang = 'id-ID';
                    u.rate = 0.95;
                    window.speechSynthesis.speak(u);
                };

                document.querySelectorAll('[data-panggil]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        suarakan(btn.dataset.teks || '');
                        fetch(`/dashboard/antrean/${btn.dataset.panggil}/panggil`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        }).catch(() => {});
                    });
                });

                @if (session('panggilan_suara'))
                    suarakan(@json(session('panggilan_suara')));
                @endif
            })();
        </script>
    @endpush
@endsection
