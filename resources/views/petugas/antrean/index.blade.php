@extends('layouts.app')

@section('judul', 'Kelola Antrean Pasien')

@section('isi')
    @php
        $ringkas = [
            ['label' => 'Total antrean', 'nilai' => $stats['total'], 'warna' => 'bg-primary-soft text-primary'],
            ['label' => 'Menunggu', 'nilai' => $stats['menunggu'], 'warna' => 'bg-amber-soft text-amber-ink'],
            ['label' => 'Diperiksa', 'nilai' => $stats['diperiksa'], 'warna' => 'bg-indigo-soft text-indigo-ink'],
            ['label' => 'Selesai', 'nilai' => $stats['selesai'], 'warna' => 'bg-green-soft text-green-ink'],
            ['label' => 'Batal', 'nilai' => $stats['batal'], 'warna' => 'bg-danger-soft text-danger'],
        ];
        $statusPill = [
            'menunggu' => ['pill-amber', 'Menunggu'],
            'diperiksa' => ['pill-primary', 'Diperiksa'],
            'farmasi' => ['pill-indigo', 'Farmasi'],
            'pembayaran' => ['pill-indigo', 'Pembayaran'],
            'selesai' => ['pill-green', 'Selesai'],
            'batal' => ['pill-danger', 'Batal'],
            'booking' => ['pill-neutral', 'Booking'],
        ];
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Kelola antrean pasien</h1>
            <p class="page-sub">Pantau antrean kunjungan hari ini dan panggil pasien dengan suara (TTS).</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2.5">
            <a href="{{ route('petugas.booking.index') }}" class="btn-secondary">Konfirmasi booking</a>
            <a href="{{ route('petugas.panggil.index') }}" class="btn-primary">Panggil antrean</a>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @foreach ($ringkas as $r)
            <div class="card flex items-center gap-3 p-3.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] {{ $r['warna'] }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[11.5px] text-muted">{{ $r['label'] }}</span>
                    <span class="block text-[20px] leading-[1.2] font-bold tracking-[-0.6px] text-ink">{{ $r['nilai'] }}</span>
                </span>
            </div>
        @endforeach
    </div>

    <div class="card-lg mt-4 p-5 lg:p-6">
        <form method="GET" action="{{ route('petugas.antrean.index') }}" class="flex flex-wrap items-end gap-2.5">
            <label class="block">
                <span class="label">Tanggal</span>
                <input type="date" name="tanggal" value="{{ $filterTanggal }}" class="input h-[38px] w-[150px]">
            </label>
            <label class="block">
                <span class="label">Poli</span>
                <select name="poli_id" class="input h-[38px] w-[160px]">
                    <option value="">Semua poli</option>
                    @foreach ($polis as $poli)
                        <option value="{{ $poli->id }}" @selected((string) $filterPoliId === (string) $poli->id)>{{ $poli->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="label">Status</span>
                <select name="status" class="input h-[38px] w-[140px]">
                    <option value="aktif" @selected($filterStatus === 'aktif')>Aktif</option>
                    <option value="semua" @selected($filterStatus === 'semua')>Semua status</option>
                    @foreach (['menunggu', 'diperiksa', 'farmasi', 'pembayaran', 'selesai', 'batal'] as $st)
                        <option value="{{ $st }}" @selected($filterStatus === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block min-w-[180px] flex-1">
                <span class="label">Cari</span>
                <input type="search" name="q" value="{{ $searchQuery }}" placeholder="Nama, No. RM, atau No. antrean" class="input h-[38px]">
            </label>
            <button type="submit" class="btn-primary">Terapkan</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[860px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Antrean</th>
                        <th class="px-4 py-3 font-semibold">Pasien</th>
                        <th class="px-4 py-3 font-semibold">Poli / Dokter</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($antreans as $visit)
                        @php [$pill, $label] = $statusPill[$visit->status] ?? ['pill-neutral', ucfirst($visit->status)]; @endphp
                        @php
                            $teksPanggil = sprintf(
                                'Nomor antrean %s, atas nama %s, silakan menuju %s.',
                                $visit->no_antrian ?? '-',
                                $visit->patient?->nama_lengkap ?? 'pasien',
                                $visit->poli?->nama ?? 'ruang pemeriksaan'
                            );
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <span class="inline-flex h-9 min-w-12 items-center justify-center rounded-[10px] bg-primary-soft px-2 text-[12.5px] font-bold text-primary">
                                    {{ $visit->no_antrian ? '#'.$visit->no_antrian : '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="cell-strong">{{ $visit->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="cell-muted">{{ $visit->patient?->no_rm ?? 'RM belum terbit' }} · {{ substr((string) $visit->jam, 0, 5) }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-[13px] text-ink">{{ $visit->poli?->nama ?? '—' }}</p>
                                <p class="cell-muted">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-start gap-2">
                                    @if (in_array($visit->status, ['menunggu', 'diperiksa']))
                                        <button type="button" data-panggil="{{ $visit->id }}"
                                                data-teks="{{ $teksPanggil }}"
                                                class="btn-primary btn-sm">Panggil</button>
                                    @endif
                                    @if (! in_array($visit->status, ['selesai', 'batal', 'booking']))
                                        <button type="button" data-buka-batal="{{ $visit->id }}"
                                                data-nama="{{ $visit->patient?->nama_lengkap ?? 'Pasien' }}"
                                                data-nomor="{{ $visit->no_antrian ?? '-' }}"
                                                class="btn-secondary btn-sm text-danger">Batalkan</button>
                                    @endif
                                    @if ($visit->patient)
                                        <a href="{{ route('petugas.scan.hasil', $visit->patient) }}" class="btn-secondary btn-sm">Detail</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada antrean yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $antreans, 'suffix' => ' antrean'])
        </div>
    </div>

    {{-- Modal batalkan antrean --}}
    <dialog id="modal-batal" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-batal">Batalkan antrean?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Kunjungan pasien akan ditandai batal dan keluar dari antrean aktif.</p>
                </div>
                <button type="button" data-tutup-modal="modal-batal" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-batal" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan-batal" class="label">Alasan pembatalan <span class="required-star text-danger" hidden>*</span></label>
                    <textarea id="alasan-batal" name="alasan" rows="2" required class="input" placeholder="Cth: Pasien tidak hadir setelah dipanggil berulang kali"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-batal" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-danger btn-lg sm:w-auto">Ya, batalkan antrean</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const suarakan = (teks) => {
                    if (!('speechSynthesis' in window)) return;
                    window.speechSynthesis.cancel();
                    const u = new SpeechSynthesisUtterance(teks);
                    u.lang = 'id-ID';
                    u.rate = 0.95;
                    window.speechSynthesis.speak(u);
                };

                document.querySelectorAll('[data-panggil]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        suarakan(btn.dataset.teks || '');
                        fetch(`/dashboard/antrean/${btn.dataset.panggil}/panggil`, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        }).catch(() => {});
                    });
                });

                const formBatal = document.getElementById('form-batal');
                document.querySelectorAll('[data-buka-batal]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formBatal.action = `/dashboard/antrean/${btn.dataset.bukaBatal}/batal`;
                        document.getElementById('judul-batal').textContent = `Batalkan antrean #${btn.dataset.nomor} (${btn.dataset.nama})?`;
                        window.bukaModal('modal-batal');
                    });
                });

                @if (session('panggilan_suara'))
                    suarakan(@json(session('panggilan_suara')));
                @endif
            })();
        </script>
    @endpush
@endsection
