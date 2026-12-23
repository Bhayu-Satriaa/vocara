@extends('layouts.app')

@section('judul', 'Pembatalan Janji')
@section('crumb', 'Pembatalan Janji')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Pembatalan janji</h1>
        <p class="page-sub">Pengajuan pembatalan dari pasien. Setujui untuk membebaskan janji dan blokir pasien, atau tolak agar janji tetap aktif.</p>
    </div>

    @php
        $tabAktif = 'rounded-lg bg-primary text-white px-3.5 py-2 text-[12.5px] font-semibold no-underline';
        $tabBiasa = 'rounded-lg border border-line bg-surface px-3.5 py-2 text-[12.5px] font-semibold text-muted no-underline hover:text-ink';
        $labelStatus = [
            'menunggu' => ['pill-amber', 'Menunggu'],
            'disetujui' => ['pill-green', 'Disetujui'],
            'ditolak' => ['pill-danger', 'Ditolak'],
        ];
    @endphp

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $nilai => $label)
            <a href="{{ route('petugas.pembatalan.index', ['status' => $nilai]) }}"
               class="{{ $status === $nilai ? $tabAktif : $tabBiasa }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card-lg p-5 lg:p-6">
        @forelse ($pengajuan as $item)
            @php [$pill, $teksStatus] = $labelStatus[$item->status] ?? ['pill-neutral', ucfirst((string) $item->status)]; @endphp
            <div class="mb-3 rounded-[12px] border border-line bg-surface p-4 last:mb-0">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[14px] font-semibold text-ink">{{ $item->patient?->nama_lengkap ?? 'Data diri terhapus' }}</p>
                        <p class="mt-0.5 text-[12.5px] text-muted">
                            {{ $item->visit?->doctor?->user?->name ?? '-' }} &middot; {{ $item->visit?->poli?->nama ?? '-' }} &middot;
                            {{ $item->visit?->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') ?? '-' }}
                            jam {{ substr((string) $item->visit?->jam, 0, 5) ?: '-' }}
                        </p>
                    </div>
                    <span class="{{ $pill }} shrink-0">{{ $teksStatus }}</span>
                </div>

                <p class="mt-3 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-2.5 text-[13px] text-ink">
                    <span class="font-semibold text-muted">Alasan pasien:</span> {{ $item->alasan }}
                </p>

                @if ($item->status === 'menunggu')
                    <form method="POST" action="{{ route('petugas.pembatalan.setujui', $item) }}" class="mt-3 space-y-2.5">
                        @csrf
                        <label class="block">
                            <span class="label">Catatan petugas (opsional)</span>
                            <textarea name="catatan_petugas" rows="2" maxlength="500" class="input" placeholder="Contoh: pasien berhalangan hadir">{{ old('catatan_petugas') }}</textarea>
                        </label>
                        <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button type="submit" formaction="{{ route('petugas.pembatalan.tolak', $item) }}"
                                    class="btn-danger btn-sm justify-center">Tolak pengajuan</button>
                            <button type="submit" class="btn-primary btn-sm justify-center">Setujui pembatalan</button>
                        </div>
                    </form>
                @else
                    <div class="mt-3 text-[12.5px] text-muted">
                        Diproses oleh {{ $item->pemroses?->name ?? '-' }} pada
                        {{ $item->diproses_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}
                        @if ($item->catatan_petugas)
                            &middot; Catatan: {{ $item->catatan_petugas }}
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">
                Tidak ada pengajuan pembatalan.
            </p>
        @endforelse

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $pengajuan])
        </div>
    </div>
@endsection
