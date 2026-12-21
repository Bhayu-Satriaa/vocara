@extends('layouts.app')

@section('judul', 'Data Pasien Terdaftar')

@section('isi')
    <div class="mx-auto max-w-3xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Pasien berhasil didaftarkan</h1>
                <p class="page-sub">Data pasien dan kartu QR unik telah tersimpan di sistem.</p>
            </div>
            <a href="{{ route('petugas.pasien.create') }}" class="btn-secondary shrink-0">+ Pasien baru lagi</a>
        </div>

        <div class="card p-5 lg:p-6">
            <div class="flex flex-col items-center gap-6 border-b border-line pb-6 sm:flex-row sm:items-start">
                <div class="flex shrink-0 flex-col items-center rounded-xl border border-line bg-slate-50 p-4">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(170)->margin(1)->generate($pasien->qr_token) !!}
                    <span class="mt-2 font-mono text-[11.5px] font-semibold text-muted">{{ $pasien->no_rm ?? 'RM belum terbit' }}</span>
                </div>

                <div class="min-w-0 flex-1 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="{{ $pasien->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">
                            {{ $pasien->sudahTerverifikasi() ? 'Terverifikasi (KTP sesuai)' : 'Belum verifikasi' }}
                        </span>
                        <span class="pill-neutral">Walk-in</span>
                    </div>

                    <div>
                        <h2 class="text-[20px] leading-[1.3] font-bold tracking-[-0.5px] text-ink">{{ $pasien->nama_lengkap }}</h2>
                        <p class="font-mono text-[13px] font-semibold text-primary">No. RM: {{ $pasien->no_rm ?? '—' }}</p>
                    </div>

                    <dl class="grid grid-cols-1 gap-x-4 gap-y-2.5 text-[12.5px] sm:grid-cols-2">
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-muted">Tanggal lahir</dt>
                            <dd class="text-right font-medium text-ink">{{ $pasien->tgl_lahir?->format('d-m-Y') }} ({{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})</dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-muted">No. WhatsApp</dt>
                            <dd class="text-right font-medium text-ink">{{ $pasien->no_wa }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-muted">Golongan darah</dt>
                            <dd class="text-right font-medium text-ink">{{ $pasien->golongan_darah ?: '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-muted">Riwayat alergi</dt>
                            <dd class="text-right font-medium text-ink">{{ $pasien->alergi ?: 'Tidak ada' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-2 sm:col-span-2">
                            <dt class="shrink-0 text-muted">Alamat</dt>
                            <dd class="text-right font-medium text-ink">{{ $pasien->alamat ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if (auth()->user()->punyaRole('admin'))
                        <a href="{{ route('admin.pasien.show', $pasien) }}" class="btn-secondary btn-sm">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h4"/></svg>
                            Lihat Detail Data Diri
                        </a>
                    @endif
                    <a href="{{ route('petugas.pasien.kartu', $pasien) }}" target="_blank" class="btn-secondary btn-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak kartu pasien
                    </a>
                    @if ($waLink)
                        <a href="{{ $waLink }}" target="_blank" class="btn-secondary btn-sm text-green-ink">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                            Kirim ke WhatsApp
                        </a>
                    @endif
                </div>

                <a href="{{ route('petugas.scan.hasil', $pasien) }}" class="btn-primary">Lanjut check-in antrean &rarr;</a>
            </div>
        </div>
    </div>
@endsection
