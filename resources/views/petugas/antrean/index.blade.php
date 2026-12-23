@extends('layouts.app')

@section('judul', 'Antrean')

@section('isi')
    @php
        $kpi = [
            ['label' => 'Total antrean', 'nilai' => $stats['total'], 'unit' => 'pasien', 'note' => 'Kunjungan hari ini', 'ikon' => 'users'],
            ['label' => 'Menunggu', 'nilai' => $stats['menunggu'], 'unit' => 'pasien', 'note' => 'Belum masuk ruang', 'ikon' => 'clock'],
            ['label' => 'Diperiksa', 'nilai' => $stats['diperiksa'], 'unit' => 'pasien', 'note' => 'Di ruang dokter', 'ikon' => 'dokter'],
            ['label' => 'Selesai', 'nilai' => $stats['selesai'], 'unit' => 'pasien', 'note' => 'Pelayanan selesai', 'ikon' => 'check'],
            ['label' => 'Booking online', 'nilai' => $stats['booking_pending'], 'unit' => 'menunggu', 'note' => 'Perlu konfirmasi', 'ikon' => 'kalender'],
        ];

        $tautanTab = fn (string $nilai) => route('petugas.antrean.index', array_filter(array_merge(
            request()->except(['tab', 'halaman', 'page']),
            ['tab' => $nilai]
        ), fn ($v) => $v !== null && $v !== ''));

        $tabAktif = 'bg-primary-soft text-primary';
        $tabBiasa = 'border border-line bg-surface text-muted hover:text-ink';
    @endphp

    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Antrean</h1>
            <p class="page-sub">Cari data pasien terdaftar sekaligus pantau antrean hari ini.</p>
        </div>
        <a href="{{ route('petugas.layar.index') }}"
           target="_blank"
           rel="noopener noreferrer"
           class="btn-primary">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            Layar Ruang Tunggu
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ($kpi as $k)
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5 {{ $loop->last ? 'max-lg:col-span-2' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @switch($k['ikon'])
                            @case('clock')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                @break
                            @case('dokter')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6a3 3 0 0 1-6 0V8"/></svg>
                                @break
                            @case('check')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                                @break
                            @case('kalender')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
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

    <div class="card-lg mt-5 p-5 lg:p-6">
        {{-- Tab: Antrean hari ini / Booking online / Data pasien --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $tautanTab('antrean') }}" class="{{ $tab === 'antrean' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Antrean hari ini</a>
            <a href="{{ $tautanTab('booking') }}" class="{{ $tab === 'booking' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Booking online ({{ $stats['booking_pending'] }})</a>
            <a href="{{ $tautanTab('cari') }}" class="{{ $tab === 'cari' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Data pasien ({{ $totalPasien }})</a>
        </div>

        <form method="GET" action="{{ route('petugas.antrean.index') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="relative block w-full sm:min-w-0 sm:flex-1 sm:max-w-[280px]">
                <span class="sr-only">Cari</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari nama, No. RM, atau No. WA..." class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            @if ($tab !== 'cari')
                <select name="poli_id" aria-label="Filter poli" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                    <option value="">Semua poli</option>
                    @foreach ($polis as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $filterPoliId === (string) $poli->id)>{{ $poli->nama }}</option>
                    @endforeach
                </select>
            @endif
            @if ($tab === 'antrean')
                <select name="status" aria-label="Filter status" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                    <option value="semua" @selected($filterStatus === 'semua')>Semua status</option>
                    @foreach (['menunggu' => 'Menunggu', 'diperiksa' => 'Diperiksa', 'selesai' => 'Selesai', 'batal' => 'Batal'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($filterStatus === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="btn-secondary h-10 flex-1 justify-center px-3 sm:flex-none">Filter</button>
        </form>

        @if ($tab === 'antrean')
            {{-- Versi mobile: daftar kartu --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($antreans as $vM)
                    @php
                        [$pillM, $labelM] = match ($vM->status) {
                            'menunggu' => ['pill-amber', 'Menunggu'],
                            'diperiksa' => ['pill-primary', 'Diperiksa'],
                            'farmasi' => ['pill-indigo', 'Farmasi'],
                            'pembayaran' => ['pill-indigo', 'Pembayaran'],
                            'selesai' => ['pill-green', 'Selesai'],
                            'batal' => ['pill-danger', 'Batal'],
                            default => ['pill-neutral', ucfirst($vM->status)],
                        };
                        $teksPanggilM = sprintf(
                            'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                            $vM->no_antrian ?? '-',
                            $vM->patient?->nama_lengkap ?? 'pasien',
                            $vM->poli?->nama ?? 'ruang pemeriksaan'
                        );
                    @endphp
                    @php
                        $inisialM = collect(explode(' ', (string) ($vM->patient?->nama_lengkap ?? 'P')))->filter()->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
                    @endphp
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-start gap-3">
                            <span class="avatar">{{ $inisialM }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $vM->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="truncate text-[12px] text-muted">{{ $vM->no_antrian !== null ? '#'.$vM->no_antrian : '—' }} · {{ $vM->patient?->no_wa ?? '—' }}</p>
                                <p class="mt-0.5 truncate text-[12px] text-muted">{{ $vM->poli?->nama ?? '—' }} · {{ $vM->doctor?->user?->name ?? '—' }}</p>
                            </div>
                            <span class="{{ $pillM }} shrink-0">{{ $labelM }}</span>
                        </div>
                        @if ($vM->status === 'menunggu')
                            <div class="mt-3 flex items-center gap-2">
                                <button type="button" class="btn-primary btn-sm flex-1 justify-center" data-panggil="{{ $vM->id }}" data-suara-url="{{ route('petugas.antrean.suara', $vM) }}" data-teks="{{ $teksPanggilM }}">Panggil</button>
                                <button type="button" class="btn-secondary btn-sm flex-1 justify-center text-danger"
                                        data-buka-batal="{{ $vM->id }}"
                                        data-nama="{{ $vM->patient?->nama_lengkap ?? 'Pasien' }}"
                                        data-nomor="{{ $vM->no_antrian ?? '-' }}">Batal</button>
                            </div>
                        @elseif ($vM->patient)
                            <div class="mt-1 flex justify-end">
                                <a href="{{ route('petugas.scan.hasil', $vM->patient) }}" aria-label="Lihat detail {{ $vM->patient->nama_lengkap }}"
                                   class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted no-underline hover:bg-slate-50 hover:text-ink">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada antrean yang cocok dengan filter.</p>
                @endforelse
            </div>
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[900px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">No. antrean</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Poli</th>
                            <th class="px-4 py-3 font-semibold">Dokter</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($antreans as $v)
                            @php
                                [$pill, $label] = match ($v->status) {
                                    'menunggu' => ['pill-amber', 'Menunggu'],
                                    'diperiksa' => ['pill-primary', 'Diperiksa'],
                                    'farmasi' => ['pill-indigo', 'Farmasi'],
                                    'pembayaran' => ['pill-indigo', 'Pembayaran'],
                                    'selesai' => ['pill-green', 'Selesai'],
                                    'batal' => ['pill-danger', 'Batal'],
                                    default => ['pill-neutral', ucfirst($v->status)],
                                };
                                $teksPanggil = sprintf(
                                    'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                                    $v->no_antrian ?? '-',
                                    $v->patient?->nama_lengkap ?? 'pasien',
                                    $v->poli?->nama ?? 'ruang pemeriksaan'
                                );
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-[13px] font-bold whitespace-nowrap text-ink">
                                    {{ $v->no_antrian !== null ? '#'.$v->no_antrian : '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="cell-strong">{{ $v->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                    <p class="cell-muted">{{ $v->patient?->no_wa ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-[13px] text-ink">{{ $v->poli?->nama ?? '—' }}</td>
                                <td class="px-4 py-3 text-[13px] text-ink">{{ $v->doctor?->user?->name ?? '—' }}</td>
                                <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-2">
                                        @if ($v->status === 'menunggu')
                                            <button type="button" class="btn-primary btn-sm"
                                                    data-panggil="{{ $v->id }}" data-suara-url="{{ route('petugas.antrean.suara', $v) }}" data-teks="{{ $teksPanggil }}">Panggil</button>
                                            <button type="button" class="btn-secondary btn-sm text-danger"
                                                    data-buka-batal="{{ $v->id }}"
                                                    data-nama="{{ $v->patient?->nama_lengkap ?? 'Pasien' }}"
                                                    data-nomor="{{ $v->no_antrian ?? '-' }}">Batal</button>
                                        @elseif ($v->patient)
                                            <a href="{{ route('petugas.scan.hasil', $v->patient) }}" aria-label="Detail {{ $v->patient->nama_lengkap }}"
                                               class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada antrean yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $antreans])
            </div>
        @elseif ($tab === 'booking')
            {{-- Versi mobile: daftar kartu --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($bookingList as $bM)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $bM->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="text-[12px] text-muted">{{ $bM->patient?->no_wa ?? '—' }}</p>
                                <p class="mt-0.5 text-[12px] text-muted">{{ $bM->poli?->nama ?? '—' }} · {{ $bM->doctor?->user?->name ?? '—' }}</p>
                            </div>
                            <span class="pill-indigo shrink-0">{{ $bM->tgl_kunjungan?->format('d/m') }} · {{ substr((string) $bM->jam, 0, 5) }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap justify-end gap-2">
                            <form method="POST" action="{{ route('petugas.antrean.konfirmasi', $bM) }}">
                                @csrf
                                <button type="submit" class="btn-primary btn-sm">Konfirmasi</button>
                            </form>
                            <button type="button" class="btn-secondary btn-sm text-danger"
                                    data-buka-batal="{{ $bM->id }}"
                                    data-judul="Tolak booking?"
                                    data-nama="{{ $bM->patient?->nama_lengkap ?? 'Pasien' }}"
                                    data-nomor="booking">Tolak</button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada booking online yang menunggu konfirmasi.</p>
                @endforelse
            </div>
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[820px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Jadwal</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Poli</th>
                            <th class="px-4 py-3 font-semibold">Dokter</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($bookingList as $b)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-[13px] font-semibold text-ink whitespace-nowrap">
                                    {{ $b->tgl_kunjungan?->format('d/m/Y') }} · {{ substr((string) $b->jam, 0, 5) }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="cell-strong">{{ $b->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                    <p class="cell-muted">{{ $b->patient?->no_wa ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3 text-[13px] text-ink">{{ $b->poli?->nama ?? '—' }}</td>
                                <td class="px-4 py-3 text-[13px] text-ink">{{ $b->doctor?->user?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-2">
                                        <form method="POST" action="{{ route('petugas.antrean.konfirmasi', $b) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Konfirmasi</button>
                                        </form>
                                        <button type="button" class="btn-secondary btn-sm text-danger"
                                                data-buka-batal="{{ $b->id }}"
                                                data-judul="Tolak booking?"
                                                data-nama="{{ $b->patient?->nama_lengkap ?? 'Pasien' }}"
                                                data-nomor="booking">Tolak</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada booking online yang menunggu konfirmasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $bookingList])
            </div>
        @else
            {{-- Versi mobile: daftar kartu --}}
            <div class="mt-4 space-y-2.5 md:hidden">
                @forelse ($pasienList as $pM)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $pM->nama_lengkap }}</p>
                                <p class="text-[12px] text-muted">{{ $pM->no_wa }} · {{ $pM->tgl_lahir?->format('d/m/Y') ?? '-' }}</p>
                                <p class="mt-0.5 font-mono text-[11.5px] text-muted">{{ $pM->no_rm ?? 'Belum ada RM' }}</p>
                            </div>
                            <span class="{{ $pM->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }} shrink-0">{{ $pM->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum' }}</span>
                        </div>
                        <div class="mt-3 flex justify-end">
                            <a href="{{ route('petugas.scan.hasil', $pM) }}" class="btn-secondary btn-sm">Buka</a>
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada pasien yang cocok.</p>
                @endforelse
            </div>
            <div class="mt-4 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">No. RM</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">No. WhatsApp</th>
                            <th class="px-4 py-3 font-semibold">Tgl lahir</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($pasienList as $p)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-[12.5px] font-semibold text-ink">{{ $p->no_rm ?? 'Belum ada RM' }}</td>
                                <td class="px-4 py-3 cell-strong">{{ $p->nama_lengkap }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-muted">{{ $p->no_wa }}</td>
                                <td class="px-4 py-3 text-[12.5px] text-muted">{{ $p->tgl_lahir?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ $p->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">{{ $p->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum' }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('petugas.scan.hasil', $p) }}" class="btn-secondary btn-sm">Buka</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada pasien yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                @include('admin._pagination', ['paginator' => $pasienList])
            </div>
        @endif
    </div>

    {{-- Modal batalkan antrean / tolak booking --}}
    <dialog id="modal-batal" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-batal">Batalkan antrean?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Kunjungan pasien akan ditandai batal dan keluar dari antrean aktif.</p>
                </div>
                <button type="button" data-tutup-modal="modal-batal" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-batal" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan-batal" class="label">Alasan pembatalan <span class="required-star text-danger" hidden>*</span></label>
                    <textarea id="alasan-batal" name="alasan" rows="2" required class="input" placeholder="Cth: Pasien tidak hadir setelah dipanggil berulang kali"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-batal" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-danger btn-lg sm:w-auto">Ya, batalkan</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const suarakanBrowser = (teks) => new Promise((resolve) => {
                    if (!('speechSynthesis' in window)) return resolve();
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance(teks);
                    u.lang = 'id-ID';
                    u.rate = 0.95;
                    u.onend = resolve;
                    u.onerror = resolve;
                    window.speechSynthesis.speak(u);
                });

                // TTS native (Gemini TTS lewat 9Router). Gagal → cadangan Web Speech browser.
                // Audio di-prefetch saat hover/fokus supaya play() sinkron di dalam gestur klik.
                const janjiAudio = new Map();
                const urlSiap = new Map();

                const ambilAudio = (url) => {
                    if (!url) return Promise.reject(new Error('url kosong'));
                    if (!janjiAudio.has(url)) {
                        const janji = fetch(url, { headers: { 'Accept': 'audio/mpeg' } })
                            .then((jawab) => {
                                if (!jawab.ok) throw new Error('tts native gagal');
                                return jawab.blob();
                            })
                            .then((blob) => {
                                const alamat = URL.createObjectURL(blob);
                                urlSiap.set(url, alamat);
                                return alamat;
                            })
                            .catch((e) => {
                                janjiAudio.delete(url);
                                throw e;
                            });
                        janjiAudio.set(url, janji);
                    }
                    return janjiAudio.get(url);
                };

                const prefetch = (btn) => {
                    const url = btn?.dataset?.suaraUrl;
                    if (url) ambilAudio(url).catch(() => {});
                };

                const suarakan = async (url, teks) => {
                    if (url) {
                        try {
                            let alamat = urlSiap.get(url);
                            let audio;
                            if (alamat) {
                                audio = new Audio(alamat); // play sinkron di dalam gestur klik
                            } else {
                                alamat = await ambilAudio(url);
                                audio = new Audio(alamat);
                            }
                            await new Promise((resolve, reject) => {
                                audio.onended = resolve;
                                audio.onerror = reject;
                                audio.play().catch(reject);
                            });
                            return;
                        } catch (e) {}
                    }
                    await suarakanBrowser(teks);
                };

                document.querySelectorAll('[data-panggil]').forEach((btn) => {
                    btn.addEventListener('pointerenter', () => prefetch(btn));
                    btn.addEventListener('focus', () => prefetch(btn));
                    btn.addEventListener('click', () => {
                        const id = btn.dataset.panggil;
                        const teks = btn.dataset.teks || '';
                        prefetch(btn);
                        fetch(`/dashboard/antrean/${id}/panggil`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        }).then((r) => r.json()).then((d) => suarakan(d.suara_url || btn.dataset.suaraUrl, d.teks_suara || teks)).catch(() => suarakan(btn.dataset.suaraUrl, teks));
                    });
                });

                const formBatal = document.getElementById('form-batal');
                document.querySelectorAll('[data-buka-batal]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formBatal.action = `/dashboard/antrean/${btn.dataset.bukaBatal}/batal`;
                        document.getElementById('judul-batal').textContent = btn.dataset.judul
                            || `Batalkan antrean #${btn.dataset.nomor} (${btn.dataset.nama})?`;
                        window.bukaModal('modal-batal');
                    });
                });

                @if (session('panggilan_suara'))
                    suarakan(@json(session('panggilan_suara_url')), @json(session('panggilan_suara')));
                @endif
            })();
        </script>
    @endpush
@endsection
