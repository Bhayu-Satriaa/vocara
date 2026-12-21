@extends('layouts.app')

@section('judul', 'Janji Saya')
@section('crumb', 'Janji Temu Saya')

@section('isi')
    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Janji temu saya</h1>
                <p class="page-sub">Pembatalan janji diajukan dulu dan menunggu persetujuan petugas; slot bebas setelah disetujui.</p>
            </div>
            <a href="{{ route('pasien.janji.index') }}"
               class="btn-primary shrink-0">
                Buat janji
            </a>
        </div>

        @if ($janji->isEmpty())
            <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3.5 py-3 text-[13px] text-faint">
                Belum ada janji temu aktif.
            </p>
        @else
            <div class="space-y-4">
                @foreach ($janji as $item)
                    <div class="card p-5">
                        <div class="mb-3 flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[16px] font-semibold tracking-tight text-ink">
                                    {{ $item->patient->nama_lengkap }} &middot; {{ $item->doctor?->user?->name }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $item->poli?->nama }} &middot;
                                    {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }} jam
                                    {{ substr((string) $item->jam, 0, 5) }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-[6px] px-2.5 py-1 text-[11.5px] font-semibold {{ $item->status === 'booking' ? 'bg-primary-soft text-primary' : 'bg-green-soft text-green-ink' }}">
                                {{ $item->status === 'booking' ? 'booking' : 'sudah check-in' }}
                            </span>
                        </div>

                        @if ($item->keluhan_awal)
                            <p class="mb-3 text-[13px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                        @endif

                        @if ($item->status === 'booking')
                            @php $ajuan = $pembatalan[$item->id] ?? null; @endphp
                            @if ($ajuan)
                                <div class="rounded-[10px] border border-amber-soft bg-amber-soft px-3.5 py-3 text-[13px] text-amber-ink">
                                    <p class="font-semibold">Menunggu persetujuan petugas</p>
                                    <p class="mt-0.5">Alasan: {{ $ajuan->alasan }}</p>
                                </div>
                            @else
                                <button type="button" data-batal-janji="{{ route('pasien.janji.batal', $item) }}"
                                        data-nama="{{ $item->patient->nama_lengkap }}"
                                        class="btn-secondary btn-sm text-danger">Ajukan pembatalan</button>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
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
