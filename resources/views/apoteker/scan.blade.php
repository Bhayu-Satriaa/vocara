@extends('layouts.app')

@section('judul', 'Scan Penyerahan Obat')
@section('crumb', 'Scan penyerahan')

@section('isi')
    <div class="mb-5">
        <h1 class="page-title">Scan penyerahan obat</h1>
        <p class="page-sub">Pindai kartu QR pasien saat menyerahkan obat. Status resep otomatis jadi selesai.</p>
    </div>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Kolom kiri: pemindaian --}}
        <div class="card-lg p-5 lg:p-6">
            {{-- Tab Kamera / Input manual --}}
            <div class="mb-4 flex rounded-xl border border-line bg-surface p-1">
                <button type="button" id="tab-kamera-btn"
                        class="flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary-soft py-2 text-[12.5px] font-semibold text-primary transition-all">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    Kamera
                </button>
                <button type="button" id="tab-manual-btn"
                        class="flex flex-1 items-center justify-center gap-2 rounded-lg py-2 text-[12.5px] font-medium text-muted transition-all hover:text-ink">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M6 8h.01M10 8h.01M14 8h.01M18 8h.01M8 12h.01M12 12h.01M16 12h.01M7 16h10"/></svg>
                    Input manual
                </button>
            </div>

            <form id="form-scan" method="POST" action="{{ route('apoteker.scan.cari') }}">
                @csrf

                {{-- Panel Kamera --}}
                <div id="panel-kamera">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <label for="camera-select" class="text-[12px] font-semibold text-muted">Pilih Perangkat Kamera:</label>
                        <select id="camera-select" class="h-8 max-w-[220px] rounded-lg border border-line bg-surface px-2.5 text-[12px] text-ink focus:border-primary focus:outline-none">
                            <option value="">Memuat daftar kamera...</option>
                        </select>
                    </div>

                    <div class="relative overflow-hidden rounded-[12px] border border-line bg-slate-50">
                        <div id="reader" class="aspect-[4/3] w-full sm:aspect-[16/10]"></div>

                        {{-- Placeholder belum aktif --}}
                        <div id="scanner-idle" class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-slate-50 p-6 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-[12px] bg-primary-soft text-primary">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M3 12h18"/></svg>
                            </span>
                            <p class="text-[15px] font-semibold text-ink">Kamera belum aktif</p>
                            <p class="max-w-xs text-[12.5px] leading-[1.45] text-muted">Arahkan kamera ke kartu QR pasien.</p>
                            <button type="button" id="btn-toggle-camera"
                                    class="btn-primary mt-2 h-10 w-full max-w-[220px] justify-center">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                <span>Mulai kamera</span>
                            </button>
                        </div>

                        {{-- Overlay proses --}}
                        <div id="scanner-processing" class="hidden absolute inset-0 flex flex-col items-center justify-center gap-2 bg-surface/95 p-6 text-center">
                            <svg class="h-8 w-8 animate-spin text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                            <p class="text-[15px] font-semibold text-ink">QR terdeteksi!</p>
                            <p class="font-mono text-[12px] text-muted" id="detected-token-text">Mencari resep...</p>
                        </div>
                    </div>

                    <div id="camera-error" class="mt-3 hidden rounded-[10px] border border-danger/25 bg-danger-soft p-3.5 text-[12.5px] leading-[1.45] text-danger"></div>
                </div>

                {{-- Panel Input manual --}}
                <div id="panel-manual" class="hidden">
                    <label for="token" class="label">Token QR Pasien <span class="required-star text-danger" hidden>*</span></label>
                    <div class="flex flex-col gap-2.5 sm:flex-row">
                        <input id="token" name="token" value="{{ old('token') }}" autocomplete="off"
                               placeholder="Tempel token QR di sini"
                               class="input h-10 flex-1 font-mono text-[13px]">
                        <button type="submit" id="btn-submit-manual" class="btn-primary h-10 shrink-0 justify-center px-5">Cari resep</button>
                    </div>

                    @error('token')
                        <p class="mt-2 text-[12.5px] text-danger">{{ $message }}</p>
                    @enderror

                    <p class="mt-3 text-[12.5px] text-muted">Bisa juga pakai scanner QR USB.</p>
                </div>
            </form>
        </div>

        {{-- Kolom kanan: resep siap & riwayat scan --}}
        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="section-title">Resep siap diserahkan</h2>
                @forelse ($siap as $r)
                    @php
                        $kode = 'RSP-'.str_pad((string) $r->id, 4, '0', STR_PAD_LEFT);
                        $obat = $r->items->first();
                    @endphp
                    <a href="{{ route('apoteker.resep.show', $r) }}" class="mt-3 flex items-start justify-between gap-3 border-b border-line-soft pb-3 no-underline last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] font-semibold text-ink">{{ $kode }} · {{ $r->visit->patient->nama_lengkap }}</p>
                            <p class="mt-0.5 truncate text-[12px] text-muted">{{ $obat?->nama_obat ?: $obat?->medicine?->nama ?? 'Belum ada obat' }}</p>
                        </div>
                        <span class="pill-primary shrink-0">Disiapkan</span>
                    </a>
                @empty
                    <p class="mt-3 text-[12.5px] text-muted">Belum ada resep yang siap diserahkan.</p>
                @endforelse
            </section>

            <section class="card p-5">
                <h2 class="section-title">Scan terakhir</h2>
                @forelse ($riwayatScan as $log)
                    <div class="mt-3 flex items-start justify-between gap-3 border-b border-line-soft pb-3 last:border-0 last:pb-0">
                        <div class="min-w-0">
                            <span class="{{ $log->patient ? 'pill-green' : 'pill-danger' }}">{{ $log->patient ? 'Berhasil' : 'Tidak ditemukan' }}</span>
                            <p class="mt-1 truncate text-[12px] text-muted">
                                {{ $log->patient ? $log->patient->nama_lengkap : 'Token tidak dikenal' }}
                            </p>
                        </div>
                        <span class="shrink-0 text-[12px] text-muted">{{ $log->created_at?->format('H.i') }}</span>
                    </div>
                @empty
                    <p class="mt-3 text-[12.5px] text-muted">Belum ada riwayat scan penyerahan.</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabKameraBtn = document.getElementById('tab-kamera-btn');
    const tabManualBtn = document.getElementById('tab-manual-btn');
    const panelKamera = document.getElementById('panel-kamera');
    const panelManual = document.getElementById('panel-manual');
    const tokenInput = document.getElementById('token');
    const formScan = document.getElementById('form-scan');

    const cameraSelect = document.getElementById('camera-select');
    const btnToggleCamera = document.getElementById('btn-toggle-camera');
    const scannerIdle = document.getElementById('scanner-idle');
    const scannerProcessing = document.getElementById('scanner-processing');
    const detectedTokenText = document.getElementById('detected-token-text');
    const cameraError = document.getElementById('camera-error');

    const kelasAktif = 'flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary-soft py-2 text-[12.5px] font-semibold text-primary transition-all';
    const kelasNonaktif = 'flex flex-1 items-center justify-center gap-2 rounded-lg py-2 text-[12.5px] font-medium text-muted transition-all hover:text-ink';

    let html5QrCode = null;
    let isScanning = false;

    function playBeep() {
        try {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;
            const ctx = new AudioContext();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.18);
            osc.start();
            osc.stop(ctx.currentTime + 0.18);
        } catch (e) {
            console.warn('Audio feedback tidak didukung/dibatasi browser:', e);
        }
    }

    function switchTab(mode) {
        if (mode === 'kamera') {
            tabKameraBtn.className = kelasAktif;
            tabManualBtn.className = kelasNonaktif;
            panelKamera.classList.remove('hidden');
            panelManual.classList.add('hidden');
        } else {
            tabManualBtn.className = kelasAktif;
            tabKameraBtn.className = kelasNonaktif;
            panelManual.classList.remove('hidden');
            panelKamera.classList.add('hidden');
            stopCamera();
            tokenInput.focus();
        }
    }

    tabKameraBtn.addEventListener('click', () => switchTab('kamera'));
    tabManualBtn.addEventListener('click', () => switchTab('manual'));

    function showError(msg) {
        cameraError.textContent = msg;
        cameraError.classList.remove('hidden');
    }

    function hideError() {
        cameraError.textContent = '';
        cameraError.classList.add('hidden');
    }

    function initCameraList() {
        if (typeof Html5Qrcode === 'undefined') {
            showError('Pustaka pemindai QR belum termuat. Periksa koneksi internet Anda atau gunakan input manual.');
            return;
        }

        Html5Qrcode.getCameras().then(devices => {
            cameraSelect.innerHTML = '';
            if (devices && devices.length) {
                devices.forEach((device, index) => {
                    const opt = document.createElement('option');
                    opt.value = device.id;
                    opt.text = device.label || `Kamera ${index + 1}`;
                    cameraSelect.appendChild(opt);
                });
                const backCam = devices.find(d => /back|rear|environment/i.test(d.label));
                if (backCam) {
                    cameraSelect.value = backCam.id;
                }
            } else {
                cameraSelect.innerHTML = '<option value="">Tidak ada kamera terdeteksi</option>';
            }
        }).catch(err => {
            console.warn('Gagal memuat kamera:', err);
            cameraSelect.innerHTML = '<option value="">Kamera bawaan / Default</option>';
            const nama = (err && (err.name || err.message)) ? (err.name || err.message) : 'UnknownError';
            showError('Browser gagal mendaftar kamera (' + nama + '). Biasanya karena izin kamera diblokir: klik ikon kunci/kamera di address bar, lalu izinkan Kamera, lalu refresh.');
        });
    }

    async function startCamera() {
        hideError();
        if (typeof Html5Qrcode === 'undefined') {
            showError('Library pemindai belum siap. Silakan refresh halaman atau gunakan input manual.');
            return;
        }

        try {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode('reader');
            }

            const cameraId = cameraSelect.value || { facingMode: 'environment' };
            const config = {
                fps: 10,
                qrbox: (viewfinderWidth, viewfinderHeight) => {
                    const minDim = Math.min(viewfinderWidth, viewfinderHeight);
                    const size = Math.floor(minDim * 0.72);
                    return { width: size, height: size };
                },
                aspectRatio: 1.6
            };

            await html5QrCode.start(cameraId, config, onScanSuccess, () => {});

            isScanning = true;
            scannerIdle.classList.add('hidden');
            btnToggleCamera.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>
                </svg>
                <span>Hentikan kamera</span>
            `;
            btnToggleCamera.className = 'btn-secondary mt-2 h-10 w-full max-w-[220px] justify-center';
        } catch (err) {
            console.error('Error menyalakan kamera:', err);
            isScanning = false;
            let msg = 'Gagal mengakses kamera. ';
            if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                msg += 'Izin akses kamera ditolak di browser Anda. Harap berikan izin akses kamera pada bilah alamat browser.';
            } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                msg += 'Perangkat kamera tidak ditemukan di komputer/perangkat ini.';
            } else {
                msg += (err.message || 'Pastikan browser Anda berjalan pada HTTPS atau localhost.');
            }
            showError(msg);
        }
    }

    async function stopCamera() {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
            } catch (e) {
                console.warn('Gagal menghentikan kamera:', e);
            }
        }
        isScanning = false;
        scannerIdle.classList.remove('hidden');
        btnToggleCamera.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="5 3 19 12 5 21 5 3"/>
            </svg>
            <span>Mulai kamera</span>
        `;
        btnToggleCamera.className = 'btn-primary mt-2 h-10 w-full max-w-[220px] justify-center';
    }

    function onScanSuccess(decodedText) {
        if (!decodedText) return;

        playBeep();

        let cleanToken = decodedText.trim();
        const uuidMatch = cleanToken.match(/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i);
        if (uuidMatch) {
            cleanToken = uuidMatch[0];
        }

        scannerProcessing.classList.remove('hidden');
        detectedTokenText.textContent = cleanToken;

        tokenInput.value = cleanToken;

        stopCamera().finally(() => {
            formScan.submit();
        });
    }

    btnToggleCamera.addEventListener('click', function () {
        if (isScanning) {
            stopCamera();
        } else {
            startCamera();
        }
    });

    cameraSelect.addEventListener('change', function () {
        if (isScanning) {
            stopCamera().then(() => startCamera());
        }
    });

    @if ($errors->has('token') || old('token'))
        switchTab('manual');
    @else
        initCameraList();
    @endif
});
</script>
@endpush
