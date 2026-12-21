@extends('layouts.app')

@section('judul', 'Pendaftaran Pasien Walk-in')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Pendaftaran Pasien Walk-in</h1>
        <p class="page-sub">Daftarkan pasien yang datang langsung ke klinik tanpa akun online.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="card-lg p-5 lg:p-6">
            <div class="mb-4">
                <h2 class="section-title">Data diri pasien</h2>
                <p class="mt-0.5 text-[12.5px] text-muted">Lengkapi data diri sesuai KTP yang dibawa pasien.</p>
            </div>

            @include('petugas.pasien._form', [
                'aksi' => route('petugas.pasien.store'),
                'tombol' => 'Daftarkan & Buat Kartu QR',
                'batalUrl' => route('dashboard'),
            ])
        </div>

        <aside class="card p-5">
            <h2 class="section-title">Alur pendaftaran</h2>
            <ol class="mt-4 space-y-4">
                @foreach ([
                    'Data diri & verifikasi KTP',
                    'QR pasien dibuat otomatis',
                    'Nomor rekam medis terbit saat kunjungan pertama',
                ] as $i => $langkah)
                    <li class="flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[12px] font-bold text-primary">{{ $i + 1 }}</span>
                        <span class="pt-1 text-[13px] leading-[1.45] text-ink">{{ $langkah }}</span>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
@endsection
