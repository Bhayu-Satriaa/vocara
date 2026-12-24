@extends('layouts.app')

@section('judul', 'Jadwal Dokter')

@section('isi')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('admin.jadwal-dokter.index') }}" class="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-primary no-underline hover:underline"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0"><path d="m15 18-6-6 6-6"/></svg> Kembali ke daftar dokter</a>
            <h1 class="page-title mt-1">{{ $dokter->user->name ?? '-' }}</h1>
            <p class="page-sub">{{ $dokter->poli->nama ?? '-' }}{{ $dokter->spesialisasi ? ' · '.$dokter->spesialisasi : '' }}</p>
        </div>
        @if (count($hariTersedia) > 0)
            <button type="button" data-buka-modal="modal-tambah-jadwal" class="btn-primary shrink-0">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah jadwal
            </button>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($jadwal as $j)
            <form method="POST" action="{{ route('admin.jadwal-dokter.update', [$dokter, $j]) }}" class="card p-4 lg:p-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="hari" value="{{ $j->hari }}">

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-primary-soft text-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </span>
                        <p class="text-[15px] font-semibold text-ink">{{ $j->hari }}</p>
                        <span class="{{ $j->is_active ? 'pill-green' : 'pill-neutral' }}">{{ $j->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-[12.5px] text-muted">
                        <input type="checkbox" name="is_active" value="1" @checked($j->is_active) class="h-4 w-4 rounded border-line accent-primary">
                        Aktif
                    </label>
                </div>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <label class="block">
                        <span class="label">Mulai</span>
                        <input type="time" name="jam_mulai" value="{{ substr($j->jam_mulai, 0, 5) }}" required class="input">
                    </label>
                    <label class="block">
                        <span class="label">Selesai</span>
                        <input type="time" name="jam_selesai" value="{{ substr($j->jam_selesai, 0, 5) }}" required class="input">
                    </label>
                    <label class="block">
                        <span class="label">Slot (menit)</span>
                        <input type="number" name="durasi_slot" value="{{ $j->durasi_slot }}" min="5" max="480" required class="input">
                    </label>
                    <label class="block">
                        <span class="label">Kuota</span>
                        <input type="number" name="kuota" value="{{ $j->kuota }}" min="1" max="500" required class="input">
                    </label>
                </div>

                <div class="mt-3 flex items-center justify-end gap-2">
                    <button type="submit" form="hapus-{{ $j->id }}"
                            onclick="return confirm('Hapus jadwal hari {{ $j->hari }}?');"
                            title="Hapus jadwal hari {{ $j->hari }}" aria-label="Hapus jadwal hari {{ $j->hari }}"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-rose-50 hover:text-rose-600">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                    </button>
                    <button type="submit" class="btn-primary btn-sm">Simpan</button>
                </div>
            </form>
            <form id="hapus-{{ $j->id }}" method="POST" action="{{ route('admin.jadwal-dokter.destroy', [$dokter, $j]) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @empty
            <div class="card flex flex-col items-center gap-1 border-dashed p-10 text-center">
                <p class="text-[14px] font-semibold text-ink">Belum ada jadwal praktik</p>
                <p class="text-[12.5px] text-muted">Tambahkan hari praktik lewat tombol "Tambah jadwal".</p>
            </div>
        @endforelse
    </div>

    @if (count($hariTersedia) > 0)
        <dialog id="modal-tambah-jadwal" class="modal-app modal-center">
            <div class="sheet-panel">
                <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xl font-semibold leading-none text-primary">+</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Tambah jadwal praktik</h2>
                        <p class="text-[13px] leading-[1.45] text-muted">{{ $dokter->user->name ?? '-' }} · {{ $dokter->poli->nama ?? '-' }}</p>
                    </div>
                    <button type="button" data-tutup-modal="modal-tambah-jadwal" aria-label="Tutup"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.jadwal-dokter.store', $dokter) }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="j-hari" class="label">Hari <span class="required-star text-danger" hidden>*</span></label>
                            <select id="j-hari" name="hari" required class="input">
                                @foreach ($hariTersedia as $h)
                                    <option value="{{ $h }}">{{ $h }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="j-durasi" class="label">Slot (menit) <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-durasi" type="number" name="durasi_slot" value="30" min="5" max="480" required class="input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="j-mulai" class="label">Mulai <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-mulai" type="time" name="jam_mulai" value="08:00" required class="input">
                        </div>
                        <div>
                            <label for="j-selesai" class="label">Selesai <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-selesai" type="time" name="jam_selesai" value="12:00" required class="input">
                        </div>
                        <div>
                            <label for="j-kuota" class="label">Kuota <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-kuota" type="number" name="kuota" value="8" min="1" max="500" required class="input">
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                        <button type="button" data-tutup-modal="modal-tambah-jadwal" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                        <button type="submit" class="btn-primary btn-lg sm:w-auto">Tambah jadwal</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif
@endsection
