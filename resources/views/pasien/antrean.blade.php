@extends('layouts.app')

@section('judul', 'Kunjungan')
@section('crumb', 'Kunjungan')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Kunjungan</h1>
        <p class="page-sub">Kunjungan aktif data diri yang sedang dipakai hari ini. Riwayat, resep, dan tagihan ada di tab di bawah.</p>
    </div>

    <div>
        @include('pasien._nav-kunjungan')

        <div id="banner-antrean" role="status"
             class="mb-4 hidden rounded-[10px] border border-line bg-primary-soft px-4 py-3 text-[13px] font-semibold text-primary"></div>

        <section class="card-lg p-5 lg:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="section-title">Kunjungan aktif hari ini</h2>
                @if (! empty($pasien))
                    <span class="text-[12.5px] text-muted">Data diri: <span class="font-semibold text-ink">{{ $pasien->nama_lengkap }}</span></span>
                @endif
            </div>

            @if ($kunjungan->isEmpty())
                <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-4 py-6 text-center text-[13px] text-faint">
                    Tidak ada antrean aktif hari ini. <a href="{{ route('pasien.janji.index') }}" class="font-semibold text-primary no-underline hover:underline">Buat janji temu</a>
                </p>
            @else
                <div class="space-y-3">
                    @foreach ($kunjungan as $item)
                        @php
                            [$pill, $labelStatus] = match ($item->status) {
                                'booking' => ['pill-primary', 'Booking'],
                                'menunggu' => ['pill-amber', 'Menunggu antrean'],
                                'diperiksa' => ['pill-primary', 'Sedang diperiksa'],
                                'farmasi' => ['pill-indigo', 'Di farmasi'],
                                'pembayaran' => ['pill-indigo', 'Menunggu pembayaran'],
                                'selesai' => ['pill-green', 'Selesai'],
                                default => ['pill-neutral', ucfirst((string) $item->status)],
                            };
                        @endphp
                        <div class="rounded-[12px] border border-line bg-surface p-4"
                             data-kunjungan="{{ $item->id }}"
                             data-status="{{ $item->status }}"
                             data-antrian="{{ $item->no_antrian }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[15px] font-semibold text-ink">
                                        {{ $item->poli?->nama }} · {{ $item->doctor?->user?->name }}
                                    </p>
                                    <p class="mt-0.5 text-[12.5px] text-muted">
                                        {{ $item->tgl_kunjungan?->locale('id')->translatedFormat('l, j F Y') }} · jam {{ substr((string) $item->jam, 0, 5) }}
                                    </p>
                                    @if ($item->keluhan_awal)
                                        <p class="mt-0.5 text-[12.5px] text-muted">Keluhan: {{ $item->keluhan_awal }}</p>
                                    @endif
                                </div>
                                <span class="{{ $pill }} shrink-0" data-pill>{{ $labelStatus }}</span>
                            </div>

                            <div class="mt-3 flex items-center gap-3 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-2.5">
                                <span class="pill-primary font-mono {{ $item->no_antrian ? '' : 'hidden' }}" data-antrian-nomor>#{{ $item->no_antrian }}</span>
                                <span class="text-[12.5px] text-muted" data-antrian-teks>
                                    {{ $item->no_antrian ? 'Nomor antrean Anda' : 'Nomor antrean terbit setelah check-in di meja pendaftaran.' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @push('scripts')
        <script>
            // Polling status antrean: tanpa refresh manual, kartu ikut berubah saat
            // petugas memanggil (menunggu → diperiksa) atau nomor antrean terbit.
            (() => {
                const kartu = Array.from(document.querySelectorAll('[data-kunjungan]'));
                if (kartu.length === 0 || !window.fetch) return;

                const label = {
                    booking: ['Booking', 'pill-primary'],
                    menunggu: ['Menunggu antrean', 'pill-amber'],
                    diperiksa: ['Sedang diperiksa', 'pill-primary'],
                    farmasi: ['Di farmasi', 'pill-indigo'],
                    pembayaran: ['Menunggu pembayaran', 'pill-indigo'],
                };
                const banner = document.getElementById('banner-antrean');

                const bunyi = () => {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        ctx.resume?.();
                        [0, 0.35].forEach((t) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.frequency.value = 880;
                            gain.gain.value = 0.15;
                            osc.connect(gain).connect(ctx.destination);
                            osc.start(ctx.currentTime + t);
                            osc.stop(ctx.currentTime + t + 0.22);
                        });
                    } catch (e) {}
                };

                const segarkan = async () => {
                    try {
                        const jawab = await fetch(@json(route('pasien.antrean.data')), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!jawab.ok) return;

                        const data = await jawab.json();
                        const baru = data.kunjungan || [];

                        // Daftar kunjungan berubah (baru masuk / sudah selesai) → muat ulang.
                        const idLama = kartu.map((el) => el.dataset.kunjungan).sort().join(',');
                        const idBaru = baru.map((v) => String(v.id)).sort().join(',');
                        if (idLama !== idBaru) {
                            window.location.reload();
                            return;
                        }

                        let berubah = null;

                        baru.forEach((v) => {
                            const el = document.querySelector(`[data-kunjungan="${v.id}"]`);
                            if (!el) return;

                            if (el.dataset.status !== v.status) {
                                el.dataset.status = v.status;
                                const [teks, kelas] = label[v.status] || [v.status, 'pill-neutral'];
                                const pill = el.querySelector('[data-pill]');
                                if (pill) {
                                    pill.textContent = teks;
                                    pill.className = kelas + ' shrink-0';
                                }
                                berubah = teks;
                            }

                            if (String(el.dataset.antrian || '') !== String(v.no_antrian || '')) {
                                el.dataset.antrian = v.no_antrian || '';
                                const nomor = el.querySelector('[data-antrian-nomor]');
                                const teks = el.querySelector('[data-antrian-teks]');
                                if (nomor) {
                                    nomor.textContent = v.no_antrian ? '#' + v.no_antrian : '';
                                    nomor.classList.toggle('hidden', !v.no_antrian);
                                }
                                if (teks) {
                                    teks.textContent = v.no_antrian
                                        ? 'Nomor antrean Anda'
                                        : 'Nomor antrean terbit setelah check-in di meja pendaftaran.';
                                }
                            }
                        });

                        if (berubah) {
                            if (banner) {
                                banner.textContent = 'Status kunjungan berubah: ' + berubah;
                                banner.classList.remove('hidden');
                            }
                            bunyi();
                        }
                    } catch (e) {}
                };

                setInterval(segarkan, 10000);
            })();
        </script>
    @endpush
@endsection
