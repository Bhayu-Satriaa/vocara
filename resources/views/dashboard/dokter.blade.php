@extends('layouts.app')

@section('judul', 'Dashboard Dokter')

@section('isi')
    <h1 class="mb-1 text-xl font-semibold">Dashboard dokter</h1>
    <p class="mb-6 text-sm text-slate-500">Selamat datang, {{ $user->name }}.</p>

    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('dokter.pasien.index') }}"
           class="rounded-xl border border-slate-200 bg-white p-5 no-underline hover:border-primary">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pemeriksaan</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">Pasien hari ini</p>
            <p class="mt-1 text-xs text-slate-500">Daftar antrean, mulai periksa, isi SOAP &amp; resep.</p>
        </a>
        <a href="{{ route('dokter.scan') }}"
           class="rounded-xl border border-slate-200 bg-white p-5 no-underline hover:border-primary">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Rekam medis</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">Buka lewat scan QR</p>
            <p class="mt-1 text-xs text-slate-500">Pindai kartu QR pasien untuk membuka pemeriksaan.</p>
        </a>
        <a href="{{ route('dokter.riwayat') }}"
           class="rounded-xl border border-slate-200 bg-white p-5 no-underline hover:border-primary">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Arsip</p>
            <p class="mt-1 text-sm font-semibold text-slate-900">Riwayat rekam medis</p>
            <p class="mt-1 text-xs text-slate-500">Pemeriksaan yang sudah Anda simpan.</p>
        </a>
    </div>

    <p class="mt-5 text-xs text-slate-400">
        Dikte catatan SOAP (speech-to-text) dikerjakan Jian di modul AI speech.
    </p>
@endsection
