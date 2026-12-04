@extends('layouts.app')

@section('judul', 'Scan QR Rekam Medis')
@section('crumb', 'Dokter / Scan QR')

@section('isi')
    <div class="mx-auto max-w-2xl space-y-5">
        <div>
            <h1 class="text-[26px] font-bold tracking-tight text-ink">Buka rekam medis lewat QR</h1>
            <p class="text-sm text-muted">
                Pindai kartu QR pasien untuk langsung membuka pemeriksaan hari ini. Kalau kamera tidak tersedia,
                isi token QR secara manual di bawah.
            </p>
        </div>

        <form id="form-scan" method="POST" action="{{ route('dokter.scan.cari') }}"
              class="rounded-2xl border border-line bg-surface p-5 shadow-xs">
            @csrf

            <div class="relative overflow-hidden rounded-xl border border-line bg-slate-950">
                <div id="reader" class="aspect-[4/3] w-full"></div>
                <div id="scanner-idle" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/90 p-6 text-center text-white">
                    <p class="text-sm font-semibold">Kamera belum aktif</p>
                    <p class="mt-1 max-w-xs text-xs text-slate-300">Klik tombol di bawah untuk menyalakan kamera, lalu arahkan ke kartu QR pasien.</p>
                </div>
            </div>

            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <button type="button" id="btn-toggle-camera"
                        class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-xl bg-primary text-[13px] font-semibold text-white hover:bg-primary-hover">
                    Mulai kamera
                </button>
            </div>
            <div id="camera-error" class="mt-3 hidden rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700"></div>

            <div class="mt-5 border-t border-line-soft pt-4">
                <label for="token" class="mb-1.5 block text-xs font-semibold text-ink">Token QR pasien</label>
                <input id="token" name="token" value="{{ old('token') }}" autocomplete="off"
                       placeholder="cth. 40b17330-1234-4abc-8def-0123456789ab"
                       class="h-10 w-full rounded-xl border bg-canvas px-3 font-mono text-sm text-ink placeholder:text-faint focus:border-primary focus:outline-none {{ $errors->has('token') ? 'border-red-400' : 'border-line' }}">
                @error('token')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror

                <button type="submit"
                        class="mt-3 inline-flex h-9 items-center justify-center rounded-xl bg-slate-900 px-4 text-xs font-semibold text-white hover:bg-slate-800">
                    Cari pasien
                </button>
                <p class="mt-3 text-[11px] text-faint">
                    Bisa juga memakai scanner QR/barcode USB — token akan langsung masuk ke kolom ini.
                </p>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tombol = document.getElementById('btn-toggle-camera');
    const idle = document.getElementById('scanner-idle');
    const kotakError = document.getElementById('camera-error');
    const form = document.getElementById('form-scan');
    const inputToken = document.getElementById('token');

    let scanner = null;
    let aktif = false;

    function tampilkanError(pesan) {
        kotakError.textContent = pesan;
        kotakError.classList.remove('hidden');
    }

    tombol?.addEventListener('click', async function () {
        if (aktif) {
            await scanner?.stop().catch(() => {});
            aktif = false;
            idle.classList.remove('hidden');
            tombol.textContent = 'Mulai kamera';
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            tampilkanError('Pustaka pemindai gagal dimuat. Isi token QR secara manual di bawah.');
            return;
        }

        kotakError.classList.add('hidden');
        scanner = new Html5Qrcode('reader', { verbose: false });

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                function (teks) {
                    inputToken.value = teks;
                    scanner.stop().catch(() => {});
                    aktif = false;
                    idle.classList.add('hidden');
                    form.submit();
                }
            );
            aktif = true;
            idle.classList.add('hidden');
            tombol.textContent = 'Hentikan kamera';
        } catch (error) {
            tampilkanError('Kamera tidak bisa dipakai (' + (error?.message || 'izin ditolak') + '). Isi token QR secara manual di bawah.');
            aktif = false;
        }
    });
});
</script>
@endpush
