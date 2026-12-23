@extends('layouts.app')

@section('judul', 'Konfirmasi Booking Online')

@section('isi')
    @php
        $kalender = $tampilan !== 'daftar';
        $labelRentang = $senin->locale('id')->translatedFormat('j').' – '.$senin->copy()->addDays(6)->locale('id')->translatedFormat('j F Y');
        $hariIni = today()->toDateString();

        // Warna kartu booking mengikuti poli (sama dengan pil poli di Figma).
        $warnaPoli = function (?string $nama): array {
            $n = strtolower((string) $nama);
            return match (true) {
                str_contains($n, 'umum') => ['bg-primary-soft border-primary/25', 'text-primary'],
                str_contains($n, 'gigi') => ['bg-amber-soft border-amber-soft', 'text-amber-ink'],
                str_contains($n, 'anak') => ['bg-indigo-soft border-indigo-soft', 'text-indigo-ink'],
                str_contains($n, 'kandungan') => ['bg-green-soft border-green-soft', 'text-green-ink'],
                default => ['bg-slate-100 border-line', 'text-muted'],
            };
        };
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Konfirmasi Booking Online</h1>
            <p class="page-sub">Konfirmasi atau tolak janji temu yang diajukan pasien.</p>
        </div>
        <a href="{{ route('petugas.booking.index', array_filter(['minggu' => $senin->toDateString(), 'poli_id' => $poliId, 'tampilan' => $kalender ? 'daftar' : 'kalender'])) }}"
           class="btn-secondary shrink-0">{{ $kalender ? 'Daftar booking' : 'Tampilan kalender' }}</a>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('petugas.booking.index', array_filter(['minggu' => $senin->copy()->subWeek()->toDateString(), 'poli_id' => $poliId, 'tampilan' => $tampilan])) }}"
                   aria-label="Minggu sebelumnya" class="icon-btn border border-line">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
                <p class="px-2 text-[18px] font-bold tracking-[-0.4px] text-ink">{{ $labelRentang }}</p>
                <a href="{{ route('petugas.booking.index', array_filter(['minggu' => $senin->copy()->addWeek()->toDateString(), 'poli_id' => $poliId, 'tampilan' => $tampilan])) }}"
                   aria-label="Minggu berikutnya" class="icon-btn border border-line">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('petugas.booking.index', array_filter(['minggu' => $senin->toDateString(), 'tampilan' => $tampilan])) }}"
                   class="{{ ! $poliId ? 'bg-primary-soft text-primary' : 'border border-line bg-surface text-muted hover:text-ink' }} rounded-lg px-3 py-1.5 text-[12px] font-semibold no-underline">Semua poli</a>
                @foreach ($polis as $poli)
                    @php [$boxPoli, $teksPoli] = $warnaPoli($poli->nama); @endphp
                    <a href="{{ route('petugas.booking.index', array_filter(['minggu' => $senin->toDateString(), 'poli_id' => $poli->id, 'tampilan' => $tampilan])) }}"
                       class="{{ $boxPoli }} {{ $teksPoli }} {{ $poliId === $poli->id ? 'ring-2 ring-primary/30' : '' }} rounded-lg px-3 py-1.5 text-[12px] font-semibold no-underline">{{ $poli->nama }}</a>
                @endforeach
            </div>
        </div>

        @if ($kalender)
            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-7">
                @foreach ($hari as $tgl)
                    @php $daftarHari = $booking->filter(fn ($b) => $b->tgl_kunjungan?->toDateString() === $tgl->toDateString()); @endphp
                    <div class="rounded-xl border border-line p-2.5 {{ $tgl->toDateString() === $hariIni ? 'bg-primary-soft/40' : '' }}">
                        <p class="text-[13px] font-semibold text-ink">{{ $tgl->locale('id')->translatedFormat('l') }}</p>
                        <p class="mb-2 text-[12px] text-muted">{{ $tgl->locale('id')->translatedFormat('j M') }}</p>
                        @forelse ($daftarHari as $b)
                            @php [$boxBooking, $teksBooking] = $warnaPoli($b->poli?->nama); @endphp
                            <button type="button" data-konfirmasi="{{ $b->id }}" data-nama="{{ $b->patient?->nama_lengkap }}"
                                    class="mb-2 block w-full rounded-[10px] border p-2 text-left transition hover:shadow-sm {{ $boxBooking }}">
                                <p class="text-[11.5px] font-semibold {{ $teksBooking }}">{{ substr((string) $b->jam, 0, 5) }}</p>
                                <p class="truncate text-[12px] font-semibold text-ink">{{ $b->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-muted">{{ $b->doctor?->user?->name ?? '—' }}</p>
                                <p class="mt-1 text-[11px] font-semibold {{ $b->status === 'booking' ? 'text-amber-ink' : 'text-green-ink' }}">
                                    {{ $b->status === 'booking' ? 'Menunggu' : 'Terkonfirmasi' }}
                                </p>
                            </button>
                        @empty
                            <p class="py-3 text-center text-[11px] text-faint">—</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        @else
            {{-- Versi mobile daftar booking: kartu --}}
            <div class="mt-5 space-y-2.5 md:hidden">
                @forelse ($booking as $bM)
                    <div class="rounded-[12px] border border-line p-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-[14px] font-semibold text-ink">{{ $bM->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                <p class="text-[12px] text-muted">{{ $bM->poli?->nama ?? '—' }} · {{ $bM->doctor?->user?->name ?? '—' }}</p>
                                <p class="mt-0.5 text-[12px] text-muted">{{ $bM->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }} · {{ substr((string) $bM->jam, 0, 5) }}</p>
                            </div>
                            <span class="pill-amber shrink-0">Menunggu</span>
                        </div>
                        <div class="mt-3 flex flex-wrap justify-end gap-2">
                            <button type="button" class="btn-primary btn-sm" data-konfirmasi="{{ $bM->id }}" data-nama="{{ $bM->patient?->nama_lengkap }}">Konfirmasi</button>
                            <button type="button" class="btn-secondary btn-sm text-danger" data-tolak="{{ $bM->id }}" data-nama="{{ $bM->patient?->nama_lengkap }}">Tolak</button>
                        </div>
                    </div>
                @empty
                    <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Tidak ada booking online pada minggu ini.</p>
                @endforelse
            </div>
            <div class="mt-5 hidden overflow-x-auto md:block">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="table-head">
                            <th class="rounded-l-lg px-4 py-3 font-semibold">Jadwal</th>
                            <th class="px-4 py-3 font-semibold">Pasien</th>
                            <th class="px-4 py-3 font-semibold">Poli / Dokter</th>
                            <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line-soft">
                        @forelse ($booking as $b)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-[13px] font-semibold text-ink">{{ $b->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }} · {{ substr((string) $b->jam, 0, 5) }}</td>
                                <td class="px-4 py-3">
                                    <p class="cell-strong">{{ $b->patient?->nama_lengkap ?? 'Pasien' }}</p>
                                    <p class="cell-muted">{{ $b->patient?->no_rm ?? 'RM belum terbit' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-[13px] text-ink">{{ $b->poli?->nama ?? '—' }}</p>
                                    <p class="cell-muted">{{ $b->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-start gap-2">
                                        <button type="button" data-konfirmasi="{{ $b->id }}" data-nama="{{ $b->patient?->nama_lengkap }}" class="btn-primary btn-sm">Konfirmasi</button>
                                        <button type="button" data-tolak="{{ $b->id }}" data-nama="{{ $b->patient?->nama_lengkap }}" class="btn-secondary btn-sm text-danger">Tolak</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Tidak ada booking online pada minggu ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal konfirmasi kehadiran --}}
    <dialog id="modal-konfirmasi" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Konfirmasi kedatangan?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="teks-konfirmasi">Pasien akan mendapat nomor antrean.</p>
                </div>
                <button type="button" data-tutup-modal="modal-konfirmasi" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-konfirmasi" class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                @csrf
                <button type="button" data-tutup-modal="modal-konfirmasi" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                <button type="button" id="tolak-dari-konfirmasi" class="btn-secondary btn-lg text-danger sm:w-auto">Tolak booking</button>
                <button type="submit" class="btn-primary btn-lg sm:w-auto">Ya, konfirmasi</button>
            </form>
        </div>
    </dialog>

    {{-- Modal tolak booking --}}
    <dialog id="modal-tolak" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-tolak">Tolak booking?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Janji temu akan dibatalkan dan slot jam kembali tersedia.</p>
                </div>
                <button type="button" data-tutup-modal="modal-tolak" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-tolak" class="space-y-4">
                @csrf
                <div>
                    <label for="alasan-tolak" class="label">Alasan penolakan <span class="required-star text-danger" hidden>*</span></label>
                    <textarea id="alasan-tolak" name="alasan" rows="2" required class="input" placeholder="Cth: Dokter berhalangan praktik pada jam tersebut"></textarea>
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-tolak" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-danger btn-lg sm:w-auto">Ya, tolak booking</button>
                </div>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                let bookingTerpilih = null;
                document.querySelectorAll('[data-konfirmasi]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        bookingTerpilih = { id: btn.dataset.konfirmasi, nama: btn.dataset.nama };
                        document.getElementById('form-konfirmasi').action = `/dashboard/antrean/${bookingTerpilih.id}/konfirmasi`;
                        document.getElementById('teks-konfirmasi').textContent = `Kedatangan ${bookingTerpilih.nama} dikonfirmasi dan masuk antrean hari ini.`;
                        window.bukaModal('modal-konfirmasi');
                    });
                });
                document.getElementById('tolak-dari-konfirmasi')?.addEventListener('click', () => {
                    if (!bookingTerpilih) return;
                    window.tutupModal('modal-konfirmasi');
                    document.getElementById('form-tolak').action = `/dashboard/antrean/${bookingTerpilih.id}/batal`;
                    document.getElementById('judul-tolak').textContent = `Tolak booking ${bookingTerpilih.nama}?`;
                    window.bukaModal('modal-tolak');
                });
                document.querySelectorAll('[data-tolak]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        document.getElementById('form-tolak').action = `/dashboard/antrean/${btn.dataset.tolak}/batal`;
                        document.getElementById('judul-tolak').textContent = `Tolak booking ${btn.dataset.nama}?`;
                        window.bukaModal('modal-tolak');
                    });
                });
            })();
        </script>
    @endpush
@endsection
