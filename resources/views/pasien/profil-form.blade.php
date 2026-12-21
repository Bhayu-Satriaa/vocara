@extends('layouts.app')

@section('judul', $judul)
@section('crumb', $judul)

@section('isi')
    <div class="mx-auto max-w-xl">
        <div class="mb-4 flex items-center justify-between gap-4">
            <h1 class="page-title">{{ $judul }}</h1>
            <a href="{{ route('pasien.profil') }}" class="text-sm font-semibold text-primary hover:underline">Kembali ke profil</a>
        </div>

        <p class="page-sub mb-5">{{ $catatan }}</p>

        @include('pasien._form-profil', [
            'aksi' => $aksi,
            'metode' => $metode,
            'tombol' => $tombol,
            'pilihUtama' => $pilihUtama,
            'namaDefault' => $namaDefault,
            'hubungan' => $hubungan,
        ])
    </div>
@endsection
