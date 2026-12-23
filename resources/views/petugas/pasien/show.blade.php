@extends('layouts.app')

@section('judul', 'Pasien Terdaftar')

@section('isi')
    @php
        $inisial = collect(explode(' ', (string) $pasien->nama_lengkap))->filter()
            ->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
        $umur = $pasien->tgl_lahir ? $pasien->tgl_lahir->age : null;
        $terverifikasi = $pasien->sudahTerverifikasi();
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Pasien Berhasil Didaftarkan</h1>
        <p class="page-sub">Data pasien dan kartu QR unik telah tersimpan di sistem.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="card-lg p-5 lg:p-6">
            <div class="flex items-start gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-bold text-primary">{{ $inisial }}</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[20px] leading-[1.3] font-bold tracking-[-0.4px] text-ink">{{ $pasien->nama_lengkap }}</h2>
                    <p class="mt-0.5 text-[13px] text-muted">
                        {{ $pasien->no_rm ?? 'RM belum terbit' }}@if ($umur !== null) · {{ $umur }} tahun @endif
                    </p>
                    <span class="{{ $terverifikasi ? 'pill-green' : 'pill-amber' }} mt-2">{{ $terverifikasi ? 'Terverifikasi' : 'Belum verifikasi' }}</span>
                </div>
            </div>

            <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-start">
                <div class="flex shrink-0 flex-col items-center rounded-[12px] border border-line bg-slate-50 p-4 sm:w-[200px]">
                    <div class="flex h-[150px] w-[150px] items-center justify-center rounded-lg bg-surface">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(140)->margin(1)->generate($pasien->qr_token ?: ($pasien->no_rm ?: (string) $pasien->id)) !!}
                    </div>
                    <p class="mt-2 text-[11.5px] text-muted">Token unik pasien</p>
                </div>

                <dl class="min-w-0 flex-1 space-y-2.5 text-[13px]">
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Tanggal Lahir</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->tgl_lahir?->format('d/m/Y') }} ({{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">No. WhatsApp</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->no_wa }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Golongan Darah</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->golongan_darah ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Riwayat Alergi</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->alergi ?: 'Tidak ada' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-muted">Alamat</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->alamat ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-line pt-5">
                <a href="{{ route('petugas.pasien.create') }}" class="btn-secondary btn-sm">Pasien Baru Lagi</a>
                <a href="{{ route('petugas.pasien.kartu', $pasien) }}" target="_blank" class="btn-secondary btn-sm">Cetak Kartu</a>
                @if ($waLink)
                    <a href="{{ $waLink }}" target="_blank" class="btn-secondary btn-sm text-green-ink">Kirim ke WhatsApp</a>
                @endif
                @if (auth()->user()->punyaRole('admin'))
                    <a href="{{ route('admin.pasien.show', $pasien) }}" class="btn-secondary btn-sm">Lihat Detail Data Diri</a>
                @endif
                <a href="{{ route('petugas.scan.hasil', $pasien) }}" class="btn-primary btn-sm sm:ml-auto">Lanjut Check-in Antrean</a>
            </div>
        </div>

        <aside class="card p-5">
            <h2 class="section-title">Ringkasan pasien</h2>
            <dl class="mt-4 space-y-3 text-[13px]">
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Nomor RM</dt>
                    <dd class="text-right font-mono font-semibold text-ink">{{ $pasien->no_rm ?? 'Belum terbit' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Token QR</dt>
                    <dd class="text-right font-semibold text-ink">{{ $pasien->qr_token ? 'Aktif' : 'Belum ada' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Kunjungan</dt>
                    <dd class="text-right font-semibold text-ink">{{ $sudahCheckin ? 'Sudah check-in' : 'Belum check-in' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Verifikasi KTP</dt>
                    <dd class="text-right">
                        <span class="{{ $terverifikasi ? 'pill-green' : 'pill-amber' }}">{{ $terverifikasi ? 'Terverifikasi' : 'Belum verifikasi' }}</span>
                    </dd>
                </div>
            </dl>
            <p class="mt-4 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-3 text-[12.5px] leading-[1.5] text-muted">
                Tunjukkan kartu QR saat check-in di loket.
            </p>
        </aside>
    </div>
@endsection
