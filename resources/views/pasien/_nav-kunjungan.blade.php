{{-- Navigasi bersama halaman kunjungan pasien (data diri aktif). --}}
<div class="mb-4 flex flex-wrap items-center gap-2">
    @foreach ([
        ['label' => 'Antrean', 'route' => 'pasien.antrean'],
        ['label' => 'Riwayat kunjungan', 'route' => 'pasien.riwayat'],
        ['label' => 'Resep saya', 'route' => 'pasien.resep'],
        ['label' => 'Tagihan saya', 'route' => 'pasien.tagihan'],
    ] as $tab)
        <a href="{{ route($tab['route']) }}"
           class="inline-flex h-[34px] items-center rounded-[9px] border px-3 text-[13px] font-semibold no-underline {{ request()->routeIs($tab['route']) ? 'border-primary bg-primary-soft text-primary' : 'border-line bg-surface text-ink hover:bg-slate-50' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
    @if (! empty($pasien))
        <span class="ml-auto text-[12.5px] text-faint">Data diri aktif: {{ $pasien->nama_lengkap }}</span>
    @endif
</div>
