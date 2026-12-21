@extends('layouts.app')

@section('judul', $profil->isEmpty() ? 'Lengkapi Profil' : 'Profil')
@section('crumb', $profil->isEmpty() ? 'Lengkapi Profil' : 'Profil Pasien')

@section('isi')
    @if ($profil->isEmpty())
        {{-- Belum ada data diri: form Lengkapi Profil. Data diri langsung aktif tanpa approval admin. --}}
        <div class="mx-auto max-w-xl">
            <h1 class="page-title">Lengkapi profil</h1>
            <p class="page-sub mb-5">
                Nomor WA <strong class="text-ink">wajib</strong> — dipakai untuk konfirmasi jadwal.
                Data diri langsung aktif dan dapat kartu QR. <strong class="text-ink">Nomor rekam medis</strong>
                terbit saat petugas memverifikasi identitasmu di kunjungan pertama.
            </p>

            @include('pasien._form-profil', [
                'pasien' => null,
                'aksi' => route('pasien.profil.simpan'),
                'metode' => 'PUT',
                'tombol' => 'Simpan data diri',
                'pilihUtama' => false,
                'namaDefault' => auth()->user()->name,
                'hubungan' => 'diri sendiri',
            ])
        </div>
    @else
        <div class="mx-auto max-w-4xl">
            <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="page-title">Profil</h1>
                    <p class="page-sub">
                        {{ $profil->count() }} dari {{ $maksDataDiri }} data diri di akun ini. Yang bertanda
                        <strong class="text-ink">Dipakai</strong> adalah identitas pada kartu QR.
                    </p>
                </div>
                @if ($profil->count() < $maksDataDiri)
                    <button type="button" data-buka-modal="modal-tambah-data-diri" class="btn-primary shrink-0">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah data diri
                    </button>
                @endif
            </div>

            {{-- Daftar data diri: satu baris per data diri; detail lengkap ada di halaman Ubah. --}}
            <div class="space-y-2.5">
                @foreach ($profil as $item)
                    <div class="flex flex-wrap items-center gap-3 rounded-[12px] border border-line bg-surface px-4 py-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[13px] font-bold text-primary">
                            {{ mb_strtoupper(mb_substr($item->nama_lengkap, 0, 1)) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $item->nama_lengkap }}</p>
                                @if ($item->is_utama)
                                    <span class="rounded-[6px] bg-primary-soft px-2 py-0.5 text-[10.5px] font-semibold text-primary">Dipakai</span>
                                @endif
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[12px] text-muted">
                                <span>{{ $item->hubungan_keluarga }} &middot; <span class="font-mono">{{ $item->no_rm ?? 'RM belum terbit' }}</span></span>
                                @if ($item->sudahTerverifikasi())
                                    <span class="pill-green">Terverifikasi</span>
                                @else
                                    <span class="pill-amber">Belum terverifikasi</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if ($item->is_utama)
                                <a href="{{ route('pasien.qr') }}" class="btn-secondary btn-sm">Kartu QR</a>
                            @else
                                <form method="POST" action="{{ route('pasien.profil.pakai', $item) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">Pakai</button>
                                </form>
                            @endif
                            <a href="{{ route('pasien.profil.ubah', $item) }}" class="btn-secondary btn-sm">Ubah</a>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="mt-5 rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[12.5px] text-faint">
                Setiap data diri punya rekam medis dan kartu QR sendiri. Nomor rekam medis terbit saat
                petugas mencocokkan KTP di kunjungan pertama; setelah itu data diri bisa dipakai untuk
                janji temu online.
            </p>
        </div>
    @endif
    <dialog id="modal-tambah-data-diri" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-semibold text-primary">+</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Tambah data diri</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Data diri keluarga (anak, pasangan, dll.) dapat kartu QR sendiri. Maksimal {{ $maksDataDiri }} data diri per akun.</p>
                </div>
                <button type="button" data-tutup-modal="modal-tambah-data-diri" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            @include('pasien._form-profil', [
                'pasien' => null,
                'aksi' => route('pasien.profil.tambah.simpan'),
                'metode' => 'POST',
                'tombol' => 'Simpan data diri',
                'pilihUtama' => false,
                'namaDefault' => '',
                'hubungan' => null,
            ])
        </div>
    </dialog>
@endsection
