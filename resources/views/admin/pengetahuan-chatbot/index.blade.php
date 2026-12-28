@extends('layouts.app')

@section('judul', 'Pengetahuan Chatbot')

@section('isi')
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Pengetahuan Chatbot</h1>
            <p class="page-sub">Pertanyaan pasien dan jawaban yang dipakai chatbot.</p>
        </div>
        <button type="button" data-buka-pengetahuan class="btn-primary shrink-0 max-sm:w-full max-sm:justify-center">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah pengetahuan
        </button>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <p class="mb-3 text-[13px] font-medium text-muted">{{ $pengetahuan->total() }} pengetahuan</p>


        {{-- Versi mobile: daftar kartu --}}
        <div class="space-y-2.5 md:hidden">
            @forelse ($pengetahuan as $item)
                <div class="rounded-[12px] border border-line p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="pill-primary">{{ $item->kategori }}</span>
                        <span class="{{ $item->is_active ? 'pill-green' : 'pill-danger' }}">{{ $item->is_active ? 'Dipakai' : 'Tidak dipakai' }}</span>
                    </div>
                    <p class="mt-2 text-[13.5px] font-semibold text-ink">{{ $item->pertanyaan }}</p>
                    <p class="mt-1 line-clamp-3 text-[12.5px] leading-[1.5] text-muted">{{ $item->jawaban }}</p>
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" aria-label="Ubah pengetahuan {{ $item->pertanyaan }}" title="Ubah pengetahuan {{ $item->pertanyaan }}"
                                data-buka-pengetahuan data-id="{{ $item->id }}" data-kategori="{{ $item->kategori }}"
                                data-pertanyaan="{{ $item->pertanyaan }}" data-jawaban="{{ $item->jawaban }}"
                                data-aktif="{{ $item->is_active ? '1' : '0' }}"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                        </button>
                        <button type="button" aria-label="Hapus pengetahuan {{ $item->pertanyaan }}" title="Hapus pengetahuan {{ $item->pertanyaan }}"
                                data-buka-hapus-pengetahuan data-id="{{ $item->id }}" data-pertanyaan="{{ $item->pertanyaan }}"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-rose-50 hover:text-rose-600">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                        </button>
                    </div>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada pengetahuan chatbot.</p>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Kategori</th>
                        <th class="px-4 py-3 font-semibold">Pertanyaan</th>
                        <th class="px-4 py-3 font-semibold">Jawaban</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($pengetahuan as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3"><span class="pill-primary">{{ $item->kategori }}</span></td>
                            <td class="max-w-[220px] px-4 py-3 text-[13px] font-medium text-ink">{{ $item->pertanyaan }}</td>
                            <td class="max-w-[280px] px-4 py-3 text-[12.5px] text-muted">{{ \Illuminate\Support\Str::limit($item->jawaban, 70) }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ $item->is_active ? 'pill-green' : 'pill-danger' }}">{{ $item->is_active ? 'Dipakai' : 'Tidak dipakai' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-start gap-2">
                                    <button type="button" aria-label="Ubah pengetahuan {{ $item->pertanyaan }}" title="Ubah pengetahuan {{ $item->pertanyaan }}"
                                            data-buka-pengetahuan data-id="{{ $item->id }}" data-kategori="{{ $item->kategori }}"
                                            data-pertanyaan="{{ $item->pertanyaan }}" data-jawaban="{{ $item->jawaban }}"
                                            data-aktif="{{ $item->is_active ? '1' : '0' }}"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    </button>
                                    <button type="button" aria-label="Hapus pengetahuan {{ $item->pertanyaan }}" title="Hapus pengetahuan {{ $item->pertanyaan }}"
                                            data-buka-hapus-pengetahuan data-id="{{ $item->id }}" data-pertanyaan="{{ $item->pertanyaan }}"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-rose-50 hover:text-rose-600">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada pengetahuan chatbot.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $pengetahuan, 'suffix' => ' pengetahuan'])
        </div>
    </div>

    {{-- Modal Tambah / Ubah pengetahuan --}}
    <dialog id="modal-pengetahuan" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H8l-5 3 1.4-4.2A8 8 0 1 1 21 12z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-pengetahuan">Tambah pengetahuan</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Tulis pertanyaan seperti pasien bertanya, lalu jawabannya.</p>
                </div>
                <button type="button" data-tutup-modal="modal-pengetahuan" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.pengetahuan-chatbot.store') }}" id="form-pengetahuan" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" value="POST" id="metode-pengetahuan">
                <div>
                    <label for="p-kategori" class="label">Kategori <span class="required-star text-danger" hidden>*</span></label>
                    <input id="p-kategori" name="kategori" type="text" required maxlength="50" class="input" placeholder="Mis. Pendaftaran, Kartu QR, Layanan, Biaya">
                </div>
                <div>
                    <label for="p-pertanyaan" class="label">Pertanyaan pasien <span class="required-star text-danger" hidden>*</span></label>
                    <input id="p-pertanyaan" name="pertanyaan" type="text" required maxlength="255" class="input" placeholder='Mis. "syarat daftar berobat apa saja"'>
                </div>
                <div>
                    <label for="p-jawaban" class="label">Jawaban <span class="required-star text-danger" hidden>*</span></label>
                    <textarea id="p-jawaban" name="jawaban" rows="4" required class="input"></textarea>
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                    <input type="checkbox" name="is_active" value="1" id="p-aktif" class="h-4 w-4 rounded border-line accent-primary">
                    Dipakai chatbot
                </label>
                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-pengetahuan" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto" id="tombol-pengetahuan">Tambah</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal konfirmasi hapus --}}
    <dialog id="modal-hapus-pengetahuan" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Hapus pengetahuan?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="teks-hapus-pengetahuan"></p>
                </div>
                <button type="button" data-tutup-modal="modal-hapus-pengetahuan" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-hapus-pengetahuan" class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-tutup-modal="modal-hapus-pengetahuan" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                <button type="submit" class="btn-danger btn-lg px-0 sm:w-11" title="Ya, hapus" aria-label="Ya, hapus">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const form = document.getElementById('form-pengetahuan');
                const metode = document.getElementById('metode-pengetahuan');
                const urlStore = @json(route('admin.pengetahuan-chatbot.store'));
                const urlBase = @json(url('/dashboard/pengetahuan-chatbot'));

                document.querySelectorAll('[data-buka-pengetahuan]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const ubah = btn.dataset.id !== undefined;
                        form.reset();
                        form.action = ubah ? `${urlBase}/${btn.dataset.id}` : urlStore;
                        metode.value = ubah ? 'PUT' : 'POST';
                        document.getElementById('judul-pengetahuan').textContent = ubah ? 'Ubah pengetahuan' : 'Tambah pengetahuan';
                        document.getElementById('tombol-pengetahuan').textContent = ubah ? 'Simpan perubahan' : 'Tambah';
                        document.getElementById('p-kategori').value = btn.dataset.kategori || '';
                        document.getElementById('p-pertanyaan').value = btn.dataset.pertanyaan || '';
                        document.getElementById('p-jawaban').value = btn.dataset.jawaban || '';
                        document.getElementById('p-aktif').checked = ubah ? btn.dataset.aktif === '1' : true;
                        window.bukaModal('modal-pengetahuan');
                    });
                });

                const formHapus = document.getElementById('form-hapus-pengetahuan');
                document.querySelectorAll('[data-buka-hapus-pengetahuan]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formHapus.action = `${urlBase}/${btn.dataset.id}`;
                        document.getElementById('teks-hapus-pengetahuan').textContent = `Pengetahuan "${btn.dataset.pertanyaan}" akan dihapus dari basis chatbot.`;
                        window.bukaModal('modal-hapus-pengetahuan');
                    });
                });

                @if ($errors->any())
                    window.bukaModal('modal-pengetahuan');
                    document.getElementById('p-kategori').value = @json(old('kategori', ''));
                    document.getElementById('p-pertanyaan').value = @json(old('pertanyaan', ''));
                    document.getElementById('p-jawaban').value = @json(old('jawaban', ''));
                @endif
            })();
        </script>
    @endpush
@endsection
