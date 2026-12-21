@extends('layouts.app')

@section('judul', 'Pendaftaran Pasien Walk-in')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Pendaftaran pasien walk-in</h1>
                <p class="page-sub">Daftarkan pasien yang datang langsung ke klinik tanpa akun online. QR dan nomor RM dibuat otomatis.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="btn-secondary btn-sm shrink-0">&larr; Kembali</a>
        </div>

        <div class="card p-5 lg:p-6">
            @include('petugas.pasien._form', [
                'aksi' => route('petugas.pasien.store'),
                'tombol' => 'Daftarkan & Buat Kartu QR',
                'batalUrl' => route('dashboard'),
            ])
        </div>
    </div>
@endsection
