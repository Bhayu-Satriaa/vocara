@extends('layouts.app')

@section('judul', 'Dashboard Admin')

@section('isi')
    @php
        // Satu gradien untuk semua kartu: angka yang membedakan, bukan warna.
        $meta = [
            'Akun staf aktif' => ['ikon' => 'users', 'satuan' => 'akun', 'ket' => 'Akun staf yang bisa masuk ke sistem'],
            'Dokter' => ['ikon' => 'dokter', 'satuan' => 'orang', 'ket' => 'Dokter terdaftar di klinik'],
            'Poli' => ['ikon' => 'poli', 'satuan' => 'poli', 'ket' => 'Poli layanan aktif'],
            'Pasien terdaftar' => ['ikon' => 'users', 'satuan' => 'orang', 'ket' => 'Total data diri pasien'],
            'Kunjungan hari ini' => ['ikon' => 'kalender', 'satuan' => 'kunjungan', 'ket' => 'Kunjungan terjadwal hari ini'],
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Dashboard admin</h1>
            <p class="page-sub">Ringkasan data klinik saat ini.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 sm:pt-1.5">
            <p class="text-[13px] leading-[1.4] font-medium text-faint">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
            <a href="{{ route('petugas.pasien.create') }}" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Pasien walk-in
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ($statistik as $label => $nilai)
            @php $item = $meta[$label] ?? ['ikon' => 'users', 'satuan' => 'total', 'ket' => 'Data klinik']; @endphp
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5 {{ $loop->last ? 'max-lg:col-span-2' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $label }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @switch($item['ikon'])
                            @case('dokter')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6a3 3 0 0 1-6 0V8"/></svg>
                                @break
                            @case('poli')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4"/></svg>
                                @break
                            @case('kalender')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                @break
                            @default
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        @endswitch
                    </span>
                </div>
                <p class="flex items-baseline gap-1.5">
                    <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $nilai }}</span>
                    <span class="kpi-unit max-lg:text-[12px]">{{ $item['satuan'] }}</span>
                </p>
                <p class="kpi-note max-lg:text-[11px]">{{ $item['ket'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="card-lg mt-5 p-5 lg:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="section-title">Analitik kunjungan</h2>
                <p class="mt-0.5 text-[13px] text-muted">Rekap bulan {{ $analitik['bulanLabel'] }}, berdasar tanggal kunjungan.</p>
            </div>
            <form method="GET" action="{{ route('dashboard') }}">
                <label for="bulan" class="sr-only">Pilih bulan</label>
                <select id="bulan" name="bulan" onchange="this.form.submit()"
                        class="h-[34px] rounded-[8px] border border-line bg-surface px-3 text-[13px] font-medium text-ink focus:border-primary focus:outline-none">
                    @foreach ($analitik['opsiBulan'] as $opsi)
                        <option value="{{ $opsi['nilai'] }}" @selected($opsi['nilai'] === $analitik['bulanNilai'])>{{ $opsi['label'] }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-[10px] bg-slate-50 px-4 py-3">
                <dt class="text-[12.5px] text-muted">Total kunjungan</dt>
                <dd class="mt-0.5 text-[22px] font-bold tracking-[-0.8px] text-ink">{{ $analitik['rekap']['total'] }}</dd>
            </div>
            <div class="rounded-[10px] bg-slate-50 px-4 py-3">
                <dt class="text-[12.5px] text-muted">Rata-rata per hari</dt>
                <dd class="mt-0.5 text-[22px] font-bold tracking-[-0.8px] text-ink">{{ $analitik['rekap']['rata'] }}</dd>
            </div>
            <div class="rounded-[10px] bg-slate-50 px-4 py-3">
                <dt class="text-[12.5px] text-muted">Hari tersibuk</dt>
                <dd class="mt-0.5 text-[15px] font-semibold text-ink">
                    {{ $analitik['rekap']['tersibuk'] ?? 'Belum ada kunjungan' }}
                    @if ($analitik['rekap']['tersibuk'])
                        <span class="font-normal text-muted">({{ $analitik['rekap']['kunjunganTersibuk'] }} kunjungan)</span>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-5 grid grid-cols-1 gap-6 xl:grid-cols-5">
            <div class="xl:col-span-3">
                <p class="text-[13px] font-semibold text-ink">Kunjungan per hari</p>
                <div class="relative mt-2 h-56"><canvas id="grafik-kunjungan"></canvas></div>
            </div>
            <div class="xl:col-span-2">
                <p class="text-[13px] font-semibold text-ink">Poli tersibuk</p>
                @if ($analitik['rekap']['poliTersibuk'])
                    <p class="mt-1 text-[12.5px] text-muted">{{ $analitik['rekap']['poliTersibuk'] }} memimpin dengan {{ $analitik['rekap']['kunjunganPoliTersibuk'] }} kunjungan.</p>
                @endif
                <div class="relative mt-2 h-56"><canvas id="grafik-poli"></canvas></div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            const hari = @json($analitik['labelHari']);
            const kunjungan = @json($analitik['nilaiHari']);
            const poli = @json($analitik['labelPoli']);
            const kunjunganPoli = @json($analitik['nilaiPoli']);

            new Chart(document.getElementById('grafik-kunjungan'), {
                type: 'line',
                data: { labels: hari, datasets: [{ label: 'Kunjungan', data: kunjungan, borderColor: '#1d4ed8', backgroundColor: 'rgba(29,78,216,.12)', fill: true, tension: .35, pointRadius: 0, borderWidth: 2 }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, color: '#666666' }, grid: { color: '#e6e6e6' } }, x: { ticks: { maxTicksLimit: 8, color: '#666666' }, grid: { display: false } } } },
            });

            new Chart(document.getElementById('grafik-poli'), {
                type: 'bar',
                data: { labels: poli.length ? poli : ['Belum ada data'], datasets: [{ data: poli.length ? kunjunganPoli : [0], backgroundColor: '#1d4ed8', borderRadius: 6 }] },
                options: { responsive: true, maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0, color: '#666666' }, grid: { color: '#e6e6e6' } }, y: { ticks: { color: '#666666' }, grid: { display: false } } } },
            });
        </script>
    @endpush
@endsection
