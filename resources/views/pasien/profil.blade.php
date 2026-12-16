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

            {{-- Kartu data diri: nomor RM tampil "belum terbit" sampai kunjungan pertama. --}}
            <div class="space-y-4">
                @foreach ($profil as $item)
                    <div class="rounded-[14px] border bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)] {{ $item->is_utama ? 'border-primary ring-1 ring-primary/20' : 'border-line' }}">
                        <div class="mb-4 flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[17px] font-semibold tracking-tight text-ink">{{ $item->nama_lengkap }}</p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->hubungan_keluarga }} &middot; <span class="font-mono font-medium text-ink">{{ $item->no_rm ?? 'RM belum terbit' }}</span>
                                </p>
                            </div>
                            @if ($item->is_utama)
                                <span class="shrink-0 rounded-full bg-primary-soft px-2.5 py-1 text-[11.5px] font-semibold text-primary">
                                    dipakai
                                </span>
                            @endif
                        </div>

                        <dl class="grid grid-cols-1 gap-3.5 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Nomor WA</dt>
                                <dd class="mt-0.5 font-mono text-ink">{{ $item->no_wa }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Tanggal lahir</dt>
                                <dd class="mt-0.5 text-ink">{{ $item->tgl_lahir?->format('d-m-Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Jenis kelamin</dt>
                                <dd class="mt-0.5 text-ink">{{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Golongan darah</dt>
                                <dd class="mt-0.5 text-ink">{{ $item->golongan_darah }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Status identitas</dt>
                                <dd class="mt-1">
                                    @if ($item->sudahTerverifikasi())
                                        <span class="rounded-full bg-green-soft px-2.5 py-1 text-[11.5px] font-semibold text-green-ink">
                                            Data Diri Terverifikasi
                                        </span>
                                    @else
                                        <span class="rounded-full bg-accent-soft px-2.5 py-1 text-[11.5px] font-semibold text-accent">
                                            Terdaftar
                                        </span>
                                    @endif
                                </dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-[.07em] text-faint">Alamat</dt>
                                <dd class="mt-0.5 text-ink">{{ $item->alamat ?: '-' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex flex-wrap items-center gap-2.5 border-t border-line-soft pt-4">
                            @if ($item->is_utama)
                                <a href="{{ route('pasien.qr') }}"
                                   class="inline-flex h-[38px] items-center gap-2 rounded-[9px] bg-primary px-3.5 text-[13.5px] font-semibold text-white no-underline hover:bg-primary-hover">
                                    Lihat kartu QR
                                </a>
                            @else
                                <form method="POST" action="{{ route('pasien.profil.pakai', $item) }}">
                                    @csrf
                                    <button type="submit"
                                            class="h-[38px] cursor-pointer rounded-[9px] bg-slate-800 px-3.5 text-[13.5px] font-semibold text-white hover:bg-slate-700">
                                        Pakai data diri ini
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('pasien.profil.ubah', $item) }}"
                               class="inline-flex h-[38px] items-center rounded-[9px] border border-line bg-surface px-3.5 text-[13.5px] font-semibold text-ink hover:bg-slate-50 no-underline">
                                Ubah
                            </a>

                            @unless ($item->sudahTerverifikasi())
                                <span class="text-xs text-faint ml-1">Verifikasi Data Diri dilakukan petugas saat kunjungan pertama.</span>
                            @endunless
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
@endsection
