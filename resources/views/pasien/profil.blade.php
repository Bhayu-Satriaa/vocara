@extends('layouts.app')

@section('judul', $profil->isEmpty() ? 'Lengkapi Profil' : 'Profil')
@section('crumb', $profil->isEmpty() ? 'Lengkapi Profil' : 'Profil Pasien')

@section('isi')
    @if ($profil->isEmpty())
        {{-- Belum ada data diri: form Lengkapi Profil. Data diri langsung aktif tanpa approval admin. --}}
        <div class="mx-auto max-w-xl">
            <h1 class="mb-1.5 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Lengkapi profil</h1>
            <p class="mb-6 text-sm text-muted">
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
        <div class="mx-auto max-w-2xl">
            <div class="mb-6 flex items-start justify-between gap-4 max-[640px]:flex-col">
                <div>
                    <h1 class="mb-1 text-[30px] font-bold tracking-tight leading-tight max-[820px]:text-2xl text-ink">Profil</h1>
                    <p class="text-sm text-muted">
                        {{ $profil->count() }} dari {{ $maksDataDiri }} data diri di akun ini. Yang bertanda
                        <strong class="text-ink">dipakai</strong> adalah identitas pada kartu QR.
                    </p>
                </div>
                @if ($profil->count() < $maksDataDiri)
                    <a href="{{ route('pasien.profil.tambah') }}"
                       class="inline-flex h-[38px] shrink-0 items-center gap-2 rounded-[9px] bg-primary px-3.5 text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                        Tambah data diri
                    </a>
                @endif
            </div>

            {{-- Daftar data diri: satu baris per data diri; detail lengkap ada di halaman Ubah. --}}
            <ul class="divide-y divide-line-soft rounded-[14px] border border-line bg-surface shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                @foreach ($profil as $item)
                    <li class="flex items-center gap-3 px-4 py-3.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[12px] font-bold text-primary">
                            {{ mb_strtoupper(mb_substr($item->nama_lengkap, 0, 1)) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14px] font-semibold text-ink">
                                {{ $item->nama_lengkap }}
                                @if ($item->is_utama)
                                    <span class="ml-1.5 rounded-full bg-primary-soft px-2 py-0.5 text-[10.5px] font-semibold text-primary align-middle">dipakai</span>
                                @endif
                            </p>
                            <p class="mt-0.5 truncate text-[12px] text-muted">
                                {{ $item->hubungan_keluarga }} &middot;
                                <span class="font-mono">{{ $item->no_rm ?? 'RM belum terbit' }}</span>
                                &middot;
                                @if ($item->sudahTerverifikasi())
                                    <span class="font-medium text-green-ink">terverifikasi</span>
                                @else
                                    <span class="font-medium text-amber-ink">belum verifikasi</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if ($item->is_utama)
                                <a href="{{ route('pasien.qr') }}"
                                   class="hidden h-8 items-center rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] font-semibold text-ink no-underline hover:bg-slate-50 max-[640px]:hidden sm:inline-flex">
                                    Kartu QR
                                </a>
                            @else
                                <form method="POST" action="{{ route('pasien.profil.pakai', $item) }}">
                                    @csrf
                                    <button type="submit"
                                            class="h-8 cursor-pointer rounded-[8px] bg-slate-800 px-2.5 text-[12.5px] font-semibold text-white hover:bg-slate-700">
                                        Pakai
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('pasien.profil.ubah', $item) }}"
                               class="inline-flex h-8 items-center rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] font-semibold text-ink no-underline hover:bg-slate-50">
                                Ubah
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>

            <p class="mt-5 rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[12.5px] text-faint">
                Setiap data diri punya rekam medis dan kartu QR sendiri. Nomor rekam medis terbit saat
                petugas mencocokkan KTP di kunjungan pertama; setelah itu data diri bisa dipakai untuk
                janji temu online.
            </p>
        </div>
    @endif
@endsection
