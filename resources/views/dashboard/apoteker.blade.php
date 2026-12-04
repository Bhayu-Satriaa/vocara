@extends('layouts.app')

@section('judul', 'Dashboard Apoteker')

@section('isi')
    <h1 class="mb-1 text-xl font-semibold">Dashboard apoteker</h1>
    <p class="mb-6 text-sm text-slate-500">Selamat datang, {{ $user->name }}.</p>

    <div class="grid gap-4 sm:grid-cols-2">
        <a href="{{ route('apoteker.resep.index') }}"
           class="rounded-xl border border-slate-200 bg-white p-5 no-underline hover:border-primary">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Farmasi</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">Resep masuk</p>
            <p class="mt-1 text-xs text-slate-500">Siapkan obat, serahkan, lalu cetak etiket.</p>
        </a>
        <a href="{{ route('apoteker.scan') }}"
           class="rounded-xl border border-slate-200 bg-white p-5 no-underline hover:border-primary">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Serah obat</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">Scan QR pasien</p>
            <p class="mt-1 text-xs text-slate-500">Buka resep pasien dari kartu QR saat penyerahan.</p>
        </a>
    </div>

    <p class="mt-5 text-xs text-slate-400">
        Manajemen stok obat ditunda sesuai keputusan tim — tidak ada pengurangan stok.
    </p>
@endsection
