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
        <div class="mb-5">
            <h1 class="page-title">Profil</h1>
            <p class="page-sub">
                {{ $profil->count() }} dari {{ $maksDataDiri }} data diri di akun ini. Yang bertanda
                <strong class="text-ink">Dipakai</strong> adalah identitas pada kartu QR.
            </p>
        </div>

        <div class="mb-3 flex flex-col items-stretch gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="section-title">Data diri di akun ini</h2>
            @if ($profil->count() < $maksDataDiri)
                <button type="button" data-buka-modal="modal-tambah-data-diri" class="btn-primary btn-sm w-full justify-center sm:w-auto">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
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

                        <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
                            @if ($item->is_utama)
                                <a href="{{ route('pasien.qr') }}" class="btn-secondary btn-sm flex-1 justify-center sm:flex-none">Kartu QR</a>
                            @else
                                <form method="POST" action="{{ route('pasien.profil.pakai', $item) }}" class="flex-1 sm:flex-none">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm w-full justify-center">Pakai</button>
                                </form>
                            @endif
                            <button type="button" data-buka-modal="modal-ubah-data-diri-{{ $item->id }}"
                                    title="Ubah data diri {{ $item->nama_lengkap }}" aria-label="Ubah data diri {{ $item->nama_lengkap }}"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            </button>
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

    @if ($profil->isNotEmpty())
        @foreach ($profil as $item)
            <dialog id="modal-ubah-data-diri-{{ $item->id }}" class="modal-app modal-center">
                <div class="sheet-panel sheet-panel-profile flex flex-col gap-3 sm:gap-4">
                    <div class="mx-auto h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
                    <div class="flex items-start gap-3">
                        <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary sm:flex">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-[18px] leading-[1.3] font-bold text-ink sm:leading-[1.4] sm:font-semibold sm:tracking-[-1%]">Ubah data diri</h2>
                            <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted sm:text-[13px]">
                                Nomor rekam medis: <strong class="font-mono font-semibold text-ink">{{ $item->no_rm ?? 'belum terbit' }}</strong> · kartu QR tetap memakai token yang lama.
                            </p>
                        </div>
                        <button type="button" data-tutup-modal="modal-ubah-data-diri-{{ $item->id }}" aria-label="Tutup"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-slate-100 text-muted hover:text-ink">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                    @include('pasien._form-profil', [
                        'pasien' => $item,
                        'aksi' => route('pasien.profil.perbarui', $item),
                        'metode' => 'PUT',
                        'tombol' => 'Simpan perubahan',
                        'pilihUtama' => false,
                        'namaDefault' => '',
                        'hubungan' => $item->hubungan_keluarga,
                        'modalForm' => true,
                        'dialogId' => 'modal-ubah-data-diri-'.$item->id,
                        'fieldPrefix' => 'ubah-'.$item->id.'-',
                    ])
                </div>
            </dialog>
        @endforeach
    @endif

    <dialog id="modal-tambah-data-diri" class="modal-app modal-center">
        <div class="sheet-panel sheet-panel-profile flex flex-col gap-3 sm:gap-4">
            <div class="mx-auto h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="flex items-start gap-3">
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] leading-[1.4] font-semibold tracking-[-1%] text-primary sm:flex">+</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold text-ink sm:leading-[1.4] sm:font-semibold sm:tracking-[-1%]">Tambah data diri</h2>
                    <p class="mt-0.5 text-[12.5px] leading-[1.45] text-muted sm:text-[13px]">Data diri langsung aktif dan dapat kartu QR. Maksimal {{ $maksDataDiri }} data diri per akun.</p>
                </div>
                <button type="button" data-tutup-modal="modal-tambah-data-diri" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            @include('pasien._form-profil', [
                'pasien' => null,
                'aksi' => route('pasien.profil.tambah.simpan'),
                'metode' => 'POST',
                'tombol' => 'Simpan data diri',
                'pilihUtama' => true,
                'namaDefault' => '',
                'hubungan' => null,
                'modalForm' => true,
                'dialogId' => 'modal-tambah-data-diri',
                'fieldPrefix' => 'tambah-',
            ])
        </div>
    </dialog>

    @push('scripts')
        <script>
            @if (old('_modal'))
                document.addEventListener('DOMContentLoaded', () => {
                    const id = @json(old('_modal'));
                    if (document.getElementById(id)) window.bukaModal(id);
                });
            @endif
        </script>
    @endpush
@endsection
