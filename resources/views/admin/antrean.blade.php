@extends('layouts.app')

@section('judul', 'Antrean')

@section('isi')
    @php
        $kpi = [
            ['label' => 'Total antrean', 'nilai' => $stats['total'], 'unit' => 'pasien', 'note' => 'Kunjungan hari ini', 'ikon' => 'users'],
            ['label' => 'Perlu verifikasi', 'nilai' => $stats['perlu_verifikasi'], 'unit' => 'pasien', 'note' => 'Data diri belum dicek', 'ikon' => 'cek'],
            ['label' => 'Menunggu', 'nilai' => $stats['menunggu'], 'unit' => 'pasien', 'note' => 'Belum masuk ruang', 'ikon' => 'clock'],
            ['label' => 'Diperiksa', 'nilai' => $stats['diperiksa'], 'unit' => 'pasien', 'note' => 'Di ruang dokter', 'ikon' => 'dokter'],
            ['label' => 'Selesai', 'nilai' => $stats['selesai'], 'unit' => 'pasien', 'note' => 'Pelayanan selesai', 'ikon' => 'check'],
        ];
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Antrean</h1>
        <p class="page-sub">Kelola antrean pasien hari ini dan verifikasi data diri pendaftar walk-in.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ($kpi as $k)
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5 {{ $loop->last ? 'max-lg:col-span-2' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @switch($k['ikon'])
                            @case('cek')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                                @break
                            @case('clock')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                @break
                            @case('dokter')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6a3 3 0 0 1-6 0V8"/></svg>
                                @break
                            @case('check')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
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
        {{-- Tab: Semua / Perlu verifikasi / Booking online --}}
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabAktif = 'bg-primary-soft text-primary';
                $tabBiasa = 'border border-line bg-surface text-muted hover:text-ink';
                $tautanTab = fn ($nilai) => route('petugas.antrean.index', array_filter(array_merge(
                    request()->except(['tab', 'page']),
                    ['tab' => $nilai]
                ), fn ($v) => $v !== null && $v !== ''));
            @endphp
            <a href="{{ $tautanTab('semua') }}" class="{{ $tab === 'semua' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Semua antrean</a>
            <a href="{{ $tautanTab('perlu_verifikasi') }}" class="{{ $tab === 'perlu_verifikasi' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Perlu verifikasi ({{ $stats['perlu_verifikasi'] }})</a>
            <a href="{{ $tautanTab('booking') }}" class="{{ $tab === 'booking' ? $tabAktif : $tabBiasa }} rounded-lg px-3.5 py-2 text-[12.5px] font-semibold no-underline">Booking online ({{ $stats['booking'] }})</a>
        </div>

        <form method="GET" action="{{ route('petugas.antrean.index') }}" class="mt-4 flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="relative min-w-0 flex-1 sm:max-w-[260px]">
                <span class="sr-only">Cari antrean</span>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Cari nama atau No. WA..." class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <select name="poli_id" aria-label="Filter poli" class="h-10 rounded-[8px] border border-line bg-surface px-3 text-[13px] text-ink focus:border-primary focus:outline-none">
                <option value="">Semua poli</option>
                @foreach ($polis as $poli)
                    <option value="{{ $poli->id }}" @selected((string) $filterPoliId === (string) $poli->id)>{{ $poli->nama }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter status" class="h-10 rounded-[8px] border border-line bg-surface px-3 text-[13px] text-ink focus:border-primary focus:outline-none">
                <option value="semua" @selected($filterStatus === 'semua')>Semua status</option>
                @foreach (['menunggu' => 'Menunggu', 'diperiksa' => 'Diperiksa', 'selesai' => 'Selesai', 'batal' => 'Batal', 'booking' => 'Booking'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filterStatus === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Filter</button>
        </form>


        {{-- Versi mobile: daftar kartu --}}
        <div class="mt-4 space-y-2.5 md:hidden">
            @forelse ($antreans as $v)
                @php
                    $pasienM = $v->patient;
                    $belumVerifM = $pasienM && ! $pasienM->sudahTerverifikasi();

                    if ($v->status === 'booking') {
                        [$pillM, $labelM] = ['pill-indigo', 'Booking'];
                    } elseif ($belumVerifM && ! in_array($v->status, ['selesai', 'batal'])) {
                        [$pillM, $labelM] = ['pill-danger', 'Perlu verifikasi'];
                    } else {
                        [$pillM, $labelM] = match ($v->status) {
                            'menunggu' => ['pill-amber', 'Menunggu'],
                            'diperiksa' => ['pill-primary', 'Diperiksa'],
                            'farmasi' => ['pill-indigo', 'Farmasi'],
                            'pembayaran' => ['pill-indigo', 'Pembayaran'],
                            'selesai' => ['pill-green', 'Selesai'],
                            'batal' => ['pill-neutral', 'Batal'],
                            default => ['pill-neutral', ucfirst($v->status)],
                        };
                    }

                    $teksPanggilM = sprintf(
                        'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                        $v->no_antrian ?? '-',
                        $pasienM?->nama_lengkap ?? 'pasien',
                        $v->poli?->nama ?? 'ruang pemeriksaan'
                    );
                @endphp
                <div class="rounded-[12px] border border-line p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-[13px] font-bold text-ink">{{ $v->no_antrian !== null ? '#'.$v->no_antrian : '—' }}</span>
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $pasienM?->nama_lengkap ?? 'Pasien' }}</p>
                            </div>
                            @if ($pasienM?->no_rm)
                                <p class="font-mono text-[11.5px] text-muted">{{ $pasienM->no_rm }}</p>
                            @else
                                <p class="text-[12px] font-medium text-amber-ink">Belum ada RM</p>
                            @endif
                        </div>
                        <span class="{{ $pillM }} shrink-0">{{ $labelM }}</span>
                    </div>

                    <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1.5 text-[12px]">
                        <div>
                            <dt class="text-muted">Kontak</dt>
                            <dd class="text-ink">{{ $pasienM?->no_wa ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Tgl lahir</dt>
                            <dd class="text-ink">{{ $pasienM?->tgl_lahir?->format('d/m/Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Poli</dt>
                            <dd class="text-ink">{{ $v->poli?->nama ?? '—' }}@if ($v->doctor?->user?->name) · {{ $v->doctor->user->name }}@endif</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Terdaftar</dt>
                            <dd class="text-ink">{{ $v->created_at?->format('H.i') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3 flex flex-wrap justify-end gap-2">
                        @if ($belumVerifM && ! in_array($v->status, ['selesai', 'batal', 'booking']))
                            <button type="button" class="btn-primary btn-sm"
                                    data-buka-verifikasi
                                    data-url="{{ route('petugas.scan.verifikasi', $pasienM) }}"
                                    data-nama="{{ $pasienM->nama_lengkap }}"
                                    data-wa="{{ $pasienM->no_wa }}"
                                    data-lahir="{{ $pasienM->tgl_lahir?->format('d/m/Y') ?? '-' }}">Verifikasi</button>
                            <button type="button" class="btn-secondary btn-sm text-danger"
                                    data-buka-tolak
                                    data-url="{{ route('petugas.antrean.batal', $v) }}"
                                    data-nama="{{ $pasienM->nama_lengkap }}"
                                    data-wa="{{ $pasienM->no_wa }}">Tolak</button>
                        @elseif ($v->status === 'menunggu')
                            <button type="button" class="btn-primary btn-sm"
                                    data-panggil="{{ $v->id }}"
                                    data-teks="{{ $teksPanggilM }}">Panggil</button>
                        @elseif ($v->status === 'booking')
                            <form method="POST" action="{{ route('petugas.antrean.konfirmasi', $v) }}">
                                @csrf
                                <button type="submit" class="btn-primary btn-sm">Konfirmasi</button>
                            </form>
                        @elseif ($pasienM)
                            <button type="button" data-detail-pasien="{{ $pasienM->id }}"
                                    data-detail-url="{{ route('admin.pasien.show', $pasienM) }}"
                                    class="btn-secondary btn-sm">Lihat detail</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">
                    @if ($tab === 'booking')
                        Tidak ada booking online untuk hari ini.
                    @elseif ($tab === 'perlu_verifikasi')
                        Tidak ada data diri yang perlu diverifikasi.
                    @else
                        Belum ada antrean pasien hari ini.
                    @endif
                </p>
            @endforelse
        </div>

        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full min-w-[980px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">No.</th>
                        <th class="px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">Kontak &amp; tgl lahir</th>
                        <th class="px-4 py-3 font-semibold">Poli</th>
                        <th class="px-4 py-3 font-semibold">Terdaftar</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($antreans as $v)
                        @php
                            $pasien = $v->patient;
                            $belumVerif = $pasien && ! $pasien->sudahTerverifikasi();

                            if ($v->status === 'booking') {
                                [$pill, $label] = ['pill-indigo', 'Booking'];
                            } elseif ($belumVerif && ! in_array($v->status, ['selesai', 'batal'])) {
                                [$pill, $label] = ['pill-danger', 'Perlu verifikasi'];
                            } else {
                                [$pill, $label] = match ($v->status) {
                                    'menunggu' => ['pill-amber', 'Menunggu'],
                                    'diperiksa' => ['pill-primary', 'Diperiksa'],
                                    'farmasi' => ['pill-indigo', 'Farmasi'],
                                    'pembayaran' => ['pill-indigo', 'Pembayaran'],
                                    'selesai' => ['pill-green', 'Selesai'],
                                    'batal' => ['pill-neutral', 'Batal'],
                                    default => ['pill-neutral', ucfirst($v->status)],
                                };
                            }

                            $teksPanggil = sprintf(
                                'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                                $v->no_antrian ?? '-',
                                $pasien?->nama_lengkap ?? 'pasien',
                                $v->poli?->nama ?? 'ruang pemeriksaan'
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-[13px] font-bold text-ink whitespace-nowrap">
                                {{ $v->no_antrian !== null ? '#'.$v->no_antrian : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="cell-strong">{{ $pasien?->nama_lengkap ?? 'Pasien' }}</p>
                                @if ($pasien?->no_rm)
                                    <p class="cell-muted font-mono">{{ $pasien->no_rm }}</p>
                                @else
                                    <p class="text-[12px] font-medium text-amber-ink">Belum ada RM</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-[12.5px] text-ink">{{ $pasien?->no_wa ?? '—' }}</p>
                                <p class="cell-muted">Lahir {{ $pasien?->tgl_lahir?->format('d/m/Y') ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-[13px] text-ink">{{ $v->poli?->nama ?? '—' }}</p>
                                @if ($v->doctor?->user?->name)
                                    <p class="cell-muted">{{ $v->doctor->user->name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[12.5px] text-muted whitespace-nowrap">{{ $v->created_at?->format('H.i') }}</td>
                            <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($belumVerif && ! in_array($v->status, ['selesai', 'batal', 'booking']))
                                        <button type="button" class="btn-primary btn-sm"
                                                data-buka-verifikasi
                                                data-url="{{ route('petugas.scan.verifikasi', $pasien) }}"
                                                data-nama="{{ $pasien->nama_lengkap }}"
                                                data-wa="{{ $pasien->no_wa }}"
                                                data-lahir="{{ $pasien->tgl_lahir?->format('d/m/Y') ?? '-' }}">Verifikasi</button>
                                        <button type="button" class="btn-secondary btn-sm text-danger"
                                                data-buka-tolak
                                                data-url="{{ route('petugas.antrean.batal', $v) }}"
                                                data-nama="{{ $pasien->nama_lengkap }}"
                                                data-wa="{{ $pasien->no_wa }}">Tolak</button>
                                    @elseif ($v->status === 'menunggu')
                                        <button type="button" class="btn-primary btn-sm"
                                                data-panggil="{{ $v->id }}"
                                                data-teks="{{ $teksPanggil }}">Panggil</button>
                                    @elseif ($v->status === 'booking')
                                        <form method="POST" action="{{ route('petugas.antrean.konfirmasi', $v) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Konfirmasi</button>
                                        </form>
                                    @elseif ($pasien)
                                        <button type="button" data-detail-pasien="{{ $pasien->id }}"
                                                data-detail-url="{{ route('admin.pasien.show', $pasien) }}"
                                                aria-label="Detail {{ $pasien->nama_lengkap }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-muted hover:bg-slate-50 hover:text-ink">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-[13px] text-muted">
                                @if ($tab === 'booking')
                                    Tidak ada booking online untuk hari ini.
                                @elseif ($tab === 'perlu_verifikasi')
                                    Tidak ada data diri yang perlu diverifikasi.
                                @else
                                    Belum ada antrean pasien hari ini.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $antreans])
        </div>
    </div>

    {{-- Modal Verifikasi data diri (Figma 04a) --}}
    <dialog id="modal-verifikasi-diri" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Verifikasi data diri</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Cocokkan data pendaftar dengan KTP sebelum masuk antrean.</p>
                </div>
                <button type="button" data-tutup-modal="modal-verifikasi-diri" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-verifikasi-diri">
                @csrf
                <input type="hidden" name="kembali" value="antrean">
                <dl class="space-y-2.5 rounded-[12px] border border-line bg-slate-50 p-4 text-[13px]">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-muted">Nama</dt>
                        <dd class="text-right font-semibold text-ink" id="ver-nama">—</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-muted">No. WhatsApp</dt>
                        <dd class="text-right font-semibold text-ink" id="ver-wa">—</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-muted">Tanggal lahir</dt>
                        <dd class="text-right font-semibold text-ink" id="ver-lahir">—</dd>
                    </div>
                </dl>
                <label class="mt-4 flex cursor-pointer items-start gap-2.5 text-[13px] font-medium text-ink">
                    <input type="checkbox" id="cek-ktp" required class="mt-0.5 h-4 w-4 rounded border-line accent-primary">
                    Identitas fisik sudah cocok dengan KTP
                </label>
                <p class="mt-1 text-[12px] leading-[1.45] text-muted">Nama, tanggal lahir, dan alamat sudah dicocokkan dengan KTP.</p>
                <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-verifikasi-diri" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" id="tombol-verifikasi-diri" class="btn-primary btn-lg sm:w-auto">Verifikasi &amp; Check-in</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal Tolak pendaftaran (Figma 04b) --}}
    <dialog id="modal-tolak-pendaftaran" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Tolak pendaftaran?</h2>
                    <p class="mt-1 text-[13px] leading-[1.45] text-muted" id="teks-tolak-pendaftaran">—</p>
                </div>
                <button type="button" data-tutup-modal="modal-tolak-pendaftaran" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-tolak-pendaftaran" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan-tolak" class="label">Alasan penolakan (Opsional)</label>
                    <textarea id="alasan-tolak" name="alasan" rows="2" maxlength="255" class="input" placeholder="Mis. identitas tidak sesuai KTP, data ganda"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-tolak-pendaftaran" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-danger btn-lg sm:w-auto">Tolak pendaftaran</button>
                </div>
            </form>
        </div>
    </dialog>

    @include('admin._modal-detail-pasien')

    @push('scripts')
        <script>
            (() => {
                const formVerifikasi = document.getElementById('form-verifikasi-diri');
                const cekKtp = document.getElementById('cek-ktp');

                document.querySelectorAll('[data-buka-verifikasi]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formVerifikasi.action = btn.dataset.url;
                        cekKtp.checked = false;
                        document.getElementById('ver-nama').textContent = btn.dataset.nama || '—';
                        document.getElementById('ver-wa').textContent = btn.dataset.wa || '—';
                        document.getElementById('ver-lahir').textContent = btn.dataset.lahir || '—';
                        window.bukaModal('modal-verifikasi-diri');
                    });
                });

                const formTolak = document.getElementById('form-tolak-pendaftaran');
                document.querySelectorAll('[data-buka-tolak]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formTolak.action = btn.dataset.url;
                        formTolak.reset();
                        document.getElementById('teks-tolak-pendaftaran').textContent =
                            `${btn.dataset.nama} (${btn.dataset.wa}) akan ditandai tidak valid dan tidak masuk antrean hari ini.`;
                        window.bukaModal('modal-tolak-pendaftaran');
                    });
                });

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
                        }).then(() => setTimeout(() => window.location.reload(), 500)).catch(() => {});
                    });
                });

                @if (session('panggilan_suara'))
                    suarakan(@json(session('panggilan_suara')));
                @endif
            })();
        </script>
    @endpush
@endsection
