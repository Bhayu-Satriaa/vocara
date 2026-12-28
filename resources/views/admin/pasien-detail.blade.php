@extends('layouts.app')

@section('judul', 'Detail Data Pasien')

@section('isi')
    @php
        $inisial = collect(explode(' ', (string) $pasien->nama_lengkap))->filter()
            ->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
    @endphp

    <div class="mx-auto max-w-4xl">
        <div class="mb-5">
            <a href="{{ route('admin.pasien.index') }}" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-primary no-underline hover:underline"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke daftar pasien</a>
            <div class="mt-3 flex items-start gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-semibold text-primary">{{ $inisial }}</span>
                <div class="min-w-0 flex-1">
                    <h1 class="page-title">{{ $pasien->nama_lengkap }}</h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <span class="pill-neutral font-mono">No. RM: {{ $pasien->no_rm ?? 'belum terbit' }}</span>
                        <span class="{{ $pasien->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">
                            {{ $pasien->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum verifikasi' }}
                        </span>
                        <span class="pill-neutral capitalize">{{ $pasien->hubungan_keluarga }}</span>
                        @if ($pasien->is_utama)
                            <span class="pill-primary">Profil utama akun</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="card p-5">
                <h2 class="section-title">Data diri</h2>
                <dl class="mt-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[12.5px] text-muted">Tanggal lahir</dt>
                        <dd class="text-right text-[13px] font-medium text-ink">{{ $pasien->tgl_lahir?->format('d/m/Y') }} ({{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[12.5px] text-muted">Golongan darah</dt>
                        <dd class="text-right text-[13px] font-medium text-ink">{{ $pasien->golongan_darah ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[12.5px] text-muted">Alergi</dt>
                        <dd class="text-right text-[13px] font-medium text-ink">{{ $pasien->alergi ?: 'Tidak ada' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card p-5">
                <h2 class="section-title">Kontak &amp; alamat</h2>
                <dl class="mt-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-[12.5px] text-muted">Nomor WhatsApp</dt>
                        <dd class="text-right text-[13px] font-medium text-ink">{{ $pasien->no_wa }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-[12.5px] text-muted">Alamat</dt>
                        <dd class="text-right text-[13px] font-medium text-ink">{{ $pasien->alamat ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card p-5 lg:col-span-2">
                <h2 class="section-title">Akun &amp; verifikasi</h2>
                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-[12.5px] text-muted">Akun pemilik</dt>
                        <dd class="mt-0.5 text-[13px] font-medium text-ink">{{ $pasien->user->name ?? '-' }}</dd>
                        <dd class="text-[12px] text-faint">{{ $pasien->user->email ?? 'Didaftarkan walk-in oleh petugas' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[12.5px] text-muted">Verifikasi KTP</dt>
                        <dd class="mt-0.5 text-[13px] font-medium text-ink">
                            @if ($pasien->sudahTerverifikasi())
                                {{ $pasien->verifier->name ?? 'Petugas' }} · {{ $pasien->verified_at?->format('d/m/Y H:i') }}
                            @else
                                Belum diverifikasi
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
