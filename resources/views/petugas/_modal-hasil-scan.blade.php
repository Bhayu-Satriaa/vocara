{{-- Modal Hasil Scan Pasien (desain Figma 03 · Hasil Scan QR). Dibuka otomatis dari halaman Scan QR. --}}
@isset($pasien)
@php
        $terverifikasi = $pasien->sudahTerverifikasi();
        $sudahCheckin = $kunjunganHariIni
            && in_array($kunjunganHariIni->status, ['menunggu', 'diperiksa', 'farmasi', 'pembayaran', 'selesai']);
        $bookingHariIni = $kunjunganHariIni && $kunjunganHariIni->status === 'booking';
        $umur = $pasien->tgl_lahir ? $pasien->tgl_lahir->age : null;
        $inisial = collect(explode(' ', (string) $pasien->nama_lengkap))->filter()
            ->map(fn ($k) => mb_substr($k, 0, 1))->take(2)->implode('');
    @endphp

<dialog id="modal-hasil-scan" class="modal-app modal-center">
    <div class="sheet-panel sheet-panel-lg">
        <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>

        <div class="mb-4 flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="text-[22px] leading-[1.3] font-bold tracking-[-0.4px] text-ink">Hasil Scan Pasien</h2>
                <p class="mt-0.5 text-[13px] leading-[1.45] text-muted">Data pasien teridentifikasi dari token QR. Cocokkan dengan KTP lalu check-in.</p>
            </div>
            <a href="{{ route('petugas.scan') }}" aria-label="Tutup"
               class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted no-underline hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </a>
        </div>

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="space-y-4">
            {{-- Kartu data pasien + verifikasi KTP --}}
            <section class="card-lg p-5 lg:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-bold text-primary">{{ $inisial }}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[20px] leading-[1.3] font-bold tracking-[-0.4px] text-ink">{{ $pasien->nama_lengkap }}</h2>
                        <p class="mt-0.5 text-[13px] text-muted">
                            {{ $pasien->no_rm ?? 'RM belum terbit' }}@if ($umur !== null) · {{ $umur }} tahun @endif
                        </p>
                        <span class="{{ $terverifikasi ? 'pill-green' : 'pill-amber' }} mt-2">
                            {{ $terverifikasi ? 'Terverifikasi' : 'Belum Verifikasi KTP' }}
                        </span>
                    </div>
                </div>

                <dl class="mt-5 space-y-2.5 border-t border-line-soft pt-4 text-[13px]">
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Tanggal Lahir</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->tgl_lahir?->format('d/m/Y') }} ({{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Nomor WhatsApp</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->no_wa }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Golongan Darah</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->golongan_darah ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                        <dt class="text-muted">Riwayat Alergi</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->alergi ?: 'Tidak ada' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="shrink-0 text-muted">Alamat</dt>
                        <dd class="text-right font-medium text-ink">{{ $pasien->alamat ?: '-' }}</dd>
                    </div>
                </dl>

                @unless ($terverifikasi)
                    <form method="POST" action="{{ route('petugas.scan.verifikasi', $pasien) }}" class="mt-5 rounded-[12px] border border-line-soft bg-slate-50 p-4">
                        @csrf
                        <h3 class="text-[14px] font-semibold text-ink">Verifikasi Identitas KTP</h3>
                        <p class="mt-1 text-[12.5px] leading-[1.45] text-muted">Cocokkan nama, tanggal lahir, dan alamat dengan KTP fisik pasien.</p>
                        <button type="submit" class="btn-primary btn-sm mt-3">Tandai terverifikasi</button>
                    </form>
                @endunless

                <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-line pt-5">
                    <a href="{{ route('petugas.scan') }}" class="btn-secondary btn-sm">Scan pasien lain</a>
                    @if ($sudahCheckin)
                        <span class="pill-green sm:ml-auto">Sudah check-in · #{{ $kunjunganHariIni->no_antrian ?? '-' }}</span>
                    @endif
                </div>
            </section>

            {{-- Check-in ke antrean --}}
            @if ($sudahCheckin)
                <section class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-[12px] font-semibold text-muted">Nomor antrean</p>
                            <p class="text-[32px] leading-[1.1] font-bold tracking-[-1.5px] text-ink">#{{ $kunjunganHariIni->no_antrian ?? '-' }}</p>
                            <p class="mt-1 text-[13px] text-muted">
                                {{ $kunjunganHariIni->poli?->nama ?? 'Poli' }} · {{ $kunjunganHariIni->doctor?->user?->name ?? 'Dokter' }}
                            </p>
                            <p class="mt-0.5 text-[12px] text-faint">
                                Check-in {{ $kunjunganHariIni->checkin_at?->format('H:i') ?? '-' }} WIB ({{ strtoupper((string) ($kunjunganHariIni->checkin_metode ?? 'manual')) }})
                            </p>
                        </div>
                        <span class="pill-primary">{{ ucfirst($kunjunganHariIni->status) }}</span>
                    </div>
                </section>
            @elseif ($bookingHariIni)
                <section class="card p-5">
                    <h2 class="section-title">Check-in ke antrean</h2>
                    <div class="mt-3 rounded-[12px] border border-line-soft bg-slate-50 p-4 text-[13px]">
                        <p class="font-semibold text-ink">Pasien punya booking online hari ini</p>
                        <p class="mt-1 text-muted">
                            {{ $kunjunganHariIni->poli?->nama ?? 'Poli' }} · {{ $kunjunganHariIni->doctor?->user?->name ?? 'Dokter' }}
                            · jam {{ substr((string) $kunjunganHariIni->jam, 0, 5) }}
                        </p>
                        @if ($kunjunganHariIni->keluhan_awal)
                            <p class="mt-1 text-muted">Keluhan: {{ $kunjunganHariIni->keluhan_awal }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('petugas.scan.checkin', $pasien) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="btn-primary">Check-in ke antrean</button>
                    </form>
                </section>
            @else
                <section class="card p-5 lg:p-6">
                    <h2 class="section-title">Check-in ke antrean</h2>
                    <p class="mt-1 text-[12.5px] text-muted">Pasien belum memiliki jadwal kunjungan hari ini. Pilih poli dan dokter untuk mendaftarkannya ke antrean.</p>

                    <form method="POST" action="{{ route('petugas.scan.checkin', $pasien) }}" class="mt-4 space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="poli_id" class="label">Poli Tujuan <span class="required-star text-danger" hidden>*</span></label>
                                <select id="poli_id" name="poli_id" required class="input">
                                    <option value="">Pilih poli</option>
                                    @foreach ($polis as $poli)
                                        <option value="{{ $poli->id }}" @selected(old('poli_id') == $poli->id)>{{ $poli->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="doctor_id" class="label">Dokter Pemeriksa <span class="required-star text-danger" hidden>*</span></label>
                                <select id="doctor_id" name="doctor_id" required class="input">
                                    <option value="">Pilih dokter</option>
                                    @foreach ($polis as $poli)
                                        @foreach ($poli->doctors as $doctor)
                                            <option value="{{ $doctor->id }}" data-poli="{{ $poli->id }}" @selected(old('doctor_id') == $doctor->id)>
                                                {{ $doctor->user?->name ?? 'Dokter' }} ({{ $poli->nama }})
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="keluhan_awal" class="label">Keluhan Awal (Opsional)</label>
                            <input type="text" id="keluhan_awal" name="keluhan_awal" value="{{ old('keluhan_awal') }}"
                                   placeholder="Contoh: Demam sejak kemarin, batuk pilek" class="input">
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="btn-primary">Check-in ke antrean</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- Kartu status kunjungan --}}
        <aside class="card p-5">
            <h2 class="section-title">Status kunjungan</h2>
            <dl class="mt-4 space-y-3 text-[13px]">
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Status kunjungan</dt>
                    <dd class="text-right">
                        <span class="{{ $sudahCheckin ? 'pill-green' : 'pill-amber' }}">
                            {{ $sudahCheckin ? ucfirst($kunjunganHariIni->status) : 'Belum check-in' }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Poli tujuan</dt>
                    <dd class="text-right font-medium text-ink">{{ $kunjunganHariIni?->poli?->nama ?? '—' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-line-soft pb-2.5">
                    <dt class="text-muted">Dokter</dt>
                    <dd class="text-right font-medium text-ink">{{ $kunjunganHariIni?->doctor?->user?->name ?? '—' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-muted">Nomor antrean</dt>
                    <dd class="text-right font-mono font-semibold text-ink">{{ $sudahCheckin ? '#'.$kunjunganHariIni->no_antrian : '—' }}</dd>
                </div>
            </dl>
            <p class="mt-4 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-3 text-[12.5px] leading-[1.5] text-muted">
                Nomor antrean terbit setelah check-in.
            </p>
        </aside>
    </div>
    </div>
</dialog>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => window.bukaModal?.('modal-hasil-scan'));
    </script>
@endpush
@endisset
