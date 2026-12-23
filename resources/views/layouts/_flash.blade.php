{{--
    Flash global:
    - sukses / peringatan / error sesi (informasi) -> toast melayang di kanan atas, hilang otomatis (lihat app.js).
    - error validasi -> ringkasan inline (kecuali halaman login yang menampilkan error per-field).
--}}
@php
    $toasts = [];
    if (session('sukses')) {
        $toasts[] = ['jenis' => 'sukses', 'pesan' => session('sukses'), 'role' => 'status'];
    }
    if (session('peringatan')) {
        $toasts[] = ['jenis' => 'peringatan', 'pesan' => session('peringatan'), 'role' => 'alert'];
    }
    if (session('error')) {
        $toasts[] = ['jenis' => 'error', 'pesan' => session('error'), 'role' => 'alert'];
    }
@endphp

{{-- Halaman login menaruh toast di dalam kartu login (lihat auth/login.blade.php). --}}
@if (count($toasts) > 0 && ! request()->routeIs('login'))
    <div id="wadah-toast" class="pointer-events-none fixed top-4 left-1/2 z-[70] flex w-[calc(100vw-2rem)] max-w-sm -translate-x-1/2 flex-col gap-2">
        @foreach ($toasts as $t)
            <div data-toast role="{{ $t['role'] }}" aria-live="polite"
                 style="animation-delay: {{ $loop->index * 60 }}ms"
                 class="toast-masuk pointer-events-auto flex items-start gap-2.5 rounded-[12px] border border-line bg-slate-100 px-3.5 py-3 text-[13px] leading-[1.45] text-ink shadow-[0_10px_30px_rgba(15,23,42,.15)]">
                @if ($t['jenis'] === 'sukses')
                    <svg class="mt-0.5 shrink-0 text-primary" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                @elseif ($t['jenis'] === 'peringatan')
                    <svg class="mt-0.5 shrink-0 text-amber-ink" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                @else
                    <svg class="mt-0.5 shrink-0 text-danger" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                @endif
                <span class="min-w-0 flex-1 leading-snug">{{ $t['pesan'] }}</span>
                <button type="button" data-tutup-toast aria-label="Tutup notifikasi"
                        class="-mt-0.5 -mr-1 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
        @endforeach
    </div>
@endif

@if ($errors->any() && ! request()->routeIs('login'))
    <div class="mb-5 rounded-xl border border-danger/25 bg-danger-soft px-4 py-3 text-[13.5px] leading-[1.5] text-danger" role="alert">
        <p class="font-semibold">Periksa kembali isian berikut:</p>
        <ul class="mt-1 list-disc space-y-0.5 pl-5">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($errors->any())
    @push('scripts')
        <script>
            window.tandaiBintangErrorServer?.(@json($errors->keys()));
        </script>
    @endpush
@endif
