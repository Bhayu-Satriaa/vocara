{{-- Flash message global: sukses / peringatan / error + ringkasan error validasi. --}}
@if (session('sukses'))
    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-green-ink/25 bg-green-soft px-4 py-3 text-[13.5px] leading-[1.5] text-green-ink" role="status">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        <span>{{ session('sukses') }}</span>
    </div>
@endif

@if (session('peringatan'))
    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-amber-ink/25 bg-amber-soft px-4 py-3 text-[13.5px] leading-[1.5] text-amber-ink" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
        <span>{{ session('peringatan') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-danger/25 bg-danger-soft px-4 py-3 text-[13.5px] leading-[1.5] text-danger" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
        <span>{{ session('error') }}</span>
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
