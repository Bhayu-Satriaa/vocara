@extends('layouts.app')

@section('judul', 'Tambah Akun Staf')
@section('crumb', 'Akun staf')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Tambah akun staf</h1>
                <p class="page-sub">Akun staf dibuat admin; pasien mendaftar sendiri lewat Google.</p>
            </div>
            <a href="{{ route('admin.akun-staf.index') }}" class="btn-secondary btn-sm shrink-0">&larr; Kembali</a>
        </div>

        <div class="card p-5 lg:p-6">
            @include('admin.akun-staf._form')
        </div>
    </div>
@endsection