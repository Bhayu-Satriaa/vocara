@extends('layouts.app')

@section('judul', 'Kartu QR')
@section('crumb', 'Kartu QR Pasien')

@section('isi')
    @php $terverifikasi = $pasien->sudahTerverifikasi(); @endphp

    <div class="mb-5">
        <h1 class="page-title">Kartu QR</h1>
        <p class="page-sub">Tunjukkan kode ini ke petugas. Setiap pemindaian tercatat di sistem.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
        {{-- Kartu QR --}}
        <section class="card-lg p-5 lg:p-6">
            <div class="flex flex-col items-center text-center">
                <p class="text-[12px] font-medium text-muted">Nama</p>
                <p class="mt-0.5 text-[20px] leading-[1.3] font-bold tracking-[-0.4px] text-ink">
                    {{ $pasien->nama_lengkap }}
                    @if ($pasien->hubungan_keluarga !== 'diri sendiri')
                        <span class="text-[13px] font-normal text-muted">({{ $pasien->hubungan_keluarga }})</span>
                    @endif
                </p>
                <p class="mt-0.5 text-[13px] text-muted">Nomor rekam medis · <span class="font-mono font-semibold text-ink">{{ $pasien->no_rm ?? 'Belum terbit' }}</span></p>

                <span class="{{ $terverifikasi ? 'pill-green' : 'pill-amber' }} mt-3">
                    {{ $terverifikasi ? 'Data Diri Terverifikasi' : 'Menunggu verifikasi KTP' }}
                </span>

                <div class="mt-5 flex w-fit justify-center rounded-[12px] border border-line bg-white p-3">
                    {{-- Isi QR = token acak UUID. Data identitas dan data medis tidak boleh masuk QR. --}}
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                        ->size(220)
                        ->margin(1)
                        ->generate($pasien->qr_token) !!}
                </div>

                <p class="mt-4 text-[12px] font-medium text-muted">Token QR</p>
                <p class="mt-1 max-w-full break-all rounded-[8px] border border-line-soft bg-slate-50 px-3 py-1.5 font-mono text-[12px] text-ink">{{ $pasien->qr_token }}</p>

                <button type="button" onclick="window.print()" class="btn-primary mt-5 w-full justify-center sm:w-auto sm:px-6">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak kartu QR
                </button>
            </div>
        </section>

        {{-- Kolom kanan --}}
        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="text-[14px] leading-[1.4] font-semibold text-ink">Kartu ini memakai data diri {{ $pasien->nama_lengkap }}</h2>
                <p class="mt-1 text-[12.5px] leading-[1.45] text-muted">Ganti data diri kalau yang mau dipakai orang lain.</p>
                @if ($jumlahProfil > 1)
                    <a href="{{ route('pasien.profil') }}" class="btn-secondary btn-sm mt-3">Ganti data diri</a>
                @else
                    <a href="{{ route('pasien.profil') }}" class="btn-secondary btn-sm mt-3">Kelola data diri</a>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="section-title">Tentang kode QR ini</h2>
                <ul class="mt-3 space-y-2 text-[12.5px] leading-[1.45] text-muted">
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                        <span>Isi QR hanya token acak — bukan data identitas, bukan data medis.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                        <span>Petugas memindai kode ini di halaman Scan QR pasien untuk check-in.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary"></span>
                        <span>Setiap pemindaian tercatat di sistem.</span>
                    </li>
                </ul>
            </section>

            @if ($terverifikasi)
                <div class="rounded-[14px] border border-green-soft bg-green-soft px-4 py-3.5">
                    <p class="text-[13px] font-semibold text-green-ink">Data diri sudah terverifikasi</p>
                    <p class="mt-0.5 text-[12.5px] leading-[1.45] text-green-ink">Kartu QR aktif untuk check-in di meja pendaftaran.</p>
                </div>
            @else
                <div class="rounded-[14px] border border-amber-soft bg-amber-soft px-4 py-3.5">
                    <p class="text-[13px] font-semibold text-amber-ink">Data diri belum terverifikasi</p>
                    <p class="mt-0.5 text-[12.5px] leading-[1.45] text-amber-ink">Tunjukkan KTP di meja pendaftaran saat kunjungan pertama. Petugas akan mencocokkan data dan menerbitkan nomor rekam medis.</p>
                </div>
            @endif
        </aside>
    </div>
@endsection
