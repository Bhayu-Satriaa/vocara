@extends('layouts.app')

@section('judul', 'Janji Saya')
@section('crumb', 'Janji Temu Saya')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Janji Saya</h1>
        <p class="page-sub">Janji berstatus booking bisa dibatalkan sendiri; slotnya langsung bebas lagi.</p>
    </div>

    <div class="card-lg mx-auto max-w-4xl p-5 lg:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="section-title">Janji temu saya</h2>
            <a href="{{ route('pasien.janji.index') }}" class="btn-primary btn-sm">Buat janji</a>
        </div>

        @if ($janji->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-6 text-center text-[13px] text-faint">
                Belum ada janji temu aktif.
            </p>
        @else
            <div class="space-y-3">
                @foreach ($janji as $item)
                    <div class="rounded-[12px] border border-line bg-surface p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[14px] font-semibold text-ink">
                                        {{ $item->patient->nama_lengkap }} · {{ $item->doctor?->user?->name }}
                                    </p>
                                    <span class="{{ $item->status === 'booking' ? 'pill-primary' : 'pill-green' }}">
                                        {{ $item->status === 'booking' ? 'Booking' : 'Check-in' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-[12.5px] text-muted">
                                    {{ $item->poli?->nama }} · {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }} · jam {{ substr((string) $item->jam, 0, 5) }}
                                </p>
                                @if ($item->keluhan_awal)
                                    <p class="mt-0.5 text-[12.5px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                                @endif
                            </div>

                            @if ($item->status === 'booking')
                                @php $ajuan = $pembatalan[$item->id] ?? null; @endphp
                                @if (! $ajuan)
                                    <button type="button" data-batal-janji="{{ route('pasien.janji.batal', $item) }}"
                                            data-nama="{{ $item->patient->nama_lengkap }}"
                                            class="btn-secondary btn-sm shrink-0 text-danger">
                                        Ajukan pembatalan
                                    </button>
                                @endif
                            @endif
                        </div>

                        @if ($item->status === 'booking' && ($pembatalan[$item->id] ?? null))
                            <div class="mt-3 rounded-[10px] border border-amber-soft bg-amber-soft px-3.5 py-3 text-[13px] text-amber-ink">
                                <p class="font-semibold">Menunggu persetujuan petugas</p>
                                <p class="mt-0.5">Alasan: {{ $pembatalan[$item->id]->alasan }}</p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <p class="mt-4 text-[12px] text-faint">Hanya janji berstatus booking yang bisa dibatalkan sendiri.</p>
    </div>

    <dialog id="modal-batal-janji" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-batal-janji">Batalkan janji temu?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Pembatalan diajukan dulu dan menunggu persetujuan petugas; slot bebas setelah disetujui.</p>
                </div>
                <button type="button" data-tutup-modal="modal-batal-janji" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-batal-janji" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan-batal-janji" class="label">Alasan pembatalan <span class="required-star text-danger" hidden>*</span></label>
                    <textarea id="alasan-batal-janji" name="alasan" rows="2" maxlength="255" required placeholder="Alasan pembatalan (wajib)" class="input"></textarea>
                    @error('alasan') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-batal-janji" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
                    <button type="submit" class="btn-danger btn-lg sm:w-auto">Ya, ajukan pembatalan</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-batal-janji]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('form-batal-janji').action = btn.dataset.batalJanji;
                    document.getElementById('judul-batal-janji').textContent = `Batalkan janji ${btn.dataset.nama}?`;
                    window.bukaModal('modal-batal-janji');
                });
            });
            @if ($errors->has('alasan'))
                window.bukaModal('modal-batal-janji');
            @endif
        </script>
    @endpush
@endsection
