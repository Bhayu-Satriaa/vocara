@extends('layouts.app')

@section('judul', 'Akun Staf')

@section('isi')
    @php
        // Warna pill & avatar per role supaya mudah dibedakan.
        // Biru (primary) khusus pasien; admin memakai rose agar tidak tertukar.
        $warnaRole = [
            'admin' => 'bg-rose-50 text-rose-700',
            'dokter' => 'bg-indigo-soft text-indigo-ink',
            'petugas' => 'bg-green-soft text-green-ink',
            'apoteker' => 'bg-amber-soft text-amber-ink',
        ];
    @endphp
    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Akun Staf</h1>
            <p class="page-sub">Buat dan ubah akun dokter, petugas, apoteker, dan admin.</p>
        </div>
        <button type="button" data-buka-akun class="btn-primary shrink-0 max-sm:w-full max-sm:justify-center">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah akun
        </button>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.akun-staf.index') }}"
               class="{{ $roleFilter === 'semua' ? 'bg-primary-soft text-primary' : 'border border-line bg-surface text-muted hover:text-ink' }} rounded-lg px-3 py-2 text-[12.5px] font-semibold no-underline">
                Semua ({{ $jumlah }})
            </a>
            @foreach (\App\Models\User::ROLE_STAF as $r)
                <a href="{{ route('admin.akun-staf.index', ['role' => $r]) }}"
                   class="{{ $roleFilter === $r ? ($warnaRole[$r] ?? 'bg-primary-soft text-primary') : 'border border-line bg-surface text-muted hover:text-ink' }} rounded-lg px-3 py-2 text-[12.5px] font-semibold no-underline">
                    {{ $r }} ({{ $jumlahRole[$r] ?? 0 }})
                </a>
            @endforeach
        </div>


        {{-- Versi mobile: daftar kartu --}}
        <div class="space-y-2.5 md:hidden">
            @forelse ($akun as $u)
                @php
                    $inisialM = collect(explode(' ', $u->name))->filter()
                        ->map(fn ($kata) => mb_substr($kata, 0, 1))->take(2)->implode('');
                @endphp
                <div class="rounded-[12px] border border-line p-3.5">
                    <div class="flex items-center gap-3">
                        <span class="avatar {{ $warnaRole[$u->role] ?? '' }}">{{ $inisialM }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $u->name }}</p>
                            <p class="truncate text-[12px] text-muted">{{ $u->email }}</p>
                        </div>
                        <span class="{{ $u->is_active ? 'pill-green' : 'pill-neutral' }} shrink-0">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="pill {{ $warnaRole[$u->role] ?? 'bg-slate-100 text-ink' }} capitalize">{{ $u->role }}</span>
                        <span class="ml-auto flex gap-2">
                            <button type="button" aria-label="Ubah akun {{ $u->name }}" title="Ubah akun {{ $u->name }}"
                                    data-buka-akun data-id="{{ $u->id }}" data-name="{{ $u->name }}" data-email="{{ $u->email }}"
                                    data-role="{{ $u->role }}" data-aktif="{{ $u->is_active ? '1' : '0' }}"
                                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            </button>
                            @if ($u->id !== auth()->id())
                                <button type="button" aria-label="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $u->name }}"
                                        data-buka-status data-id="{{ $u->id }}" data-nama="{{ $u->name }}" data-aktif="{{ $u->is_active ? '1' : '0' }}"
                                        class="btn-secondary btn-sm gap-1.5 {{ $u->is_active ? 'text-danger' : 'text-primary' }}">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/></svg>
                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            @endif
                        </span>
                    </div>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada akun staf.</p>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[760px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Nama</th>
                        <th class="px-4 py-3 font-semibold">Role</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($akun as $u)
                        @php
                            $inisial = collect(explode(' ', $u->name))->filter()
                                ->map(fn ($kata) => mb_substr($kata, 0, 1))->take(2)->implode('');
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="avatar {{ $warnaRole[$u->role] ?? '' }}">{{ $inisial }}</span>
                                    <div class="min-w-0">
                                        <p class="cell-strong truncate">{{ $u->name }}</p>
                                        <p class="cell-muted truncate">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3"><span class="pill {{ $warnaRole[$u->role] ?? 'bg-slate-100 text-ink' }} capitalize">{{ $u->role }}</span></td>
                            <td class="px-4 py-3">
                                <span class="{{ $u->is_active ? 'pill-green' : 'pill-neutral' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-start gap-2">
                                    <button type="button" aria-label="Ubah akun {{ $u->name }}" title="Ubah akun {{ $u->name }}"
                                            data-buka-akun data-id="{{ $u->id }}" data-name="{{ $u->name }}" data-email="{{ $u->email }}"
                                            data-role="{{ $u->role }}" data-aktif="{{ $u->is_active ? '1' : '0' }}"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <button type="button" aria-label="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $u->name }}"
                                                data-buka-status data-id="{{ $u->id }}" data-nama="{{ $u->name }}" data-aktif="{{ $u->is_active ? '1' : '0' }}"
                                                class="btn-secondary btn-sm gap-1.5 {{ $u->is_active ? 'text-danger' : 'text-primary' }}">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/></svg>
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada akun staf.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $akun, 'suffix' => ' akun'])
        </div>
    </div>

    {{-- Modal Tambah / Ubah akun staf --}}
    <dialog id="modal-akun" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-semibold text-primary" id="ikon-akun">+</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-akun">Tambah akun staf</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="sub-akun">Akun staf dibuat admin; pasien mendaftar sendiri lewat Google.</p>
                </div>
                <button type="button" data-tutup-modal="modal-akun" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.akun-staf.store') }}" id="form-akun" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" value="POST" id="metode-akun">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="akun-name" class="label">Nama <span class="required-star text-danger" hidden>*</span></label>
                        <input id="akun-name" name="name" type="text" required class="input" placeholder="Nama lengkap">
                    </div>
                    <div>
                        <label for="akun-email" class="label">Email <span class="required-star text-danger" hidden>*</span></label>
                        <input id="akun-email" name="email" type="email" required class="input" placeholder="nama@klinik.id">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="akun-role" class="label">Role <span class="required-star text-danger" hidden>*</span></label>
                        <select id="akun-role" name="role" required class="input">
                            @foreach (\App\Models\User::ROLE_STAF as $role)
                                <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                            <input type="checkbox" name="is_active" value="1" id="akun-aktif" class="h-4 w-4 rounded border-line accent-primary">
                            Akun aktif
                        </label>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="akun-password" class="label">Password <span class="required-star text-danger" id="bintang-pass-akun" hidden>*</span> <span class="text-faint" id="opsional-pass">(wajib)</span></label>
                        <input id="akun-password" name="password" type="password" autocomplete="new-password" class="input">
                    </div>
                    <div>
                        <label for="akun-password2" class="label">Ulangi password</label>
                        <input id="akun-password2" name="password_confirmation" type="password" autocomplete="new-password" class="input">
                    </div>
                </div>
                <p class="text-[12px] text-faint" id="hint-pass-akun">Minimal 8 karakter.</p>

                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-akun" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto" id="tombol-akun">Buat akun</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal konfirmasi nonaktifkan / aktifkan --}}
    <dialog id="modal-status-akun" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-soft text-amber-ink" id="ikon-status">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-status">Nonaktifkan akun?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="teks-status"></p>
                </div>
                <button type="button" data-tutup-modal="modal-status-akun" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-status" class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                @csrf
                <button type="button" data-tutup-modal="modal-status-akun" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                <button type="submit" class="btn-danger btn-lg sm:w-auto" id="tombol-status">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/></svg>
                    <span id="teks-tombol-status">Ya, nonaktifkan</span>
                </button>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const modal = document.getElementById('modal-akun');
                const form = document.getElementById('form-akun');
                const metode = document.getElementById('metode-akun');
                const urlStore = @json(route('admin.akun-staf.store'));
                const urlBase = @json(url('/dashboard/akun-staf'));

                document.querySelectorAll('[data-buka-akun]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const ubah = btn.dataset.id !== undefined;
                        form.reset();
                        form.action = ubah ? `${urlBase}/${btn.dataset.id}` : urlStore;
                        metode.value = ubah ? 'PUT' : 'POST';
                        document.getElementById('judul-akun').textContent = ubah ? 'Ubah akun staf' : 'Tambah akun staf';
                        document.getElementById('sub-akun').textContent = ubah ? 'Perbarui data akun staf. Kosongkan password bila tidak diganti.' : 'Akun staf dibuat admin; pasien mendaftar sendiri lewat Google.';
                        document.getElementById('ikon-akun').innerHTML = ubah
                            ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>'
                            : '+';
                        document.getElementById('tombol-akun').textContent = ubah ? 'Simpan perubahan' : 'Buat akun';
                        document.getElementById('opsional-pass').textContent = ubah ? '(opsional)' : '(wajib)';
                        document.getElementById('hint-pass-akun').textContent = ubah
                            ? 'Minimal 8 karakter. Kosongkan kalau tidak ingin mengganti password.'
                            : 'Minimal 8 karakter.';
                        document.getElementById('akun-password').required = !ubah;
                        document.getElementById('akun-password2').required = !ubah;
                        const bintangPass = document.getElementById('bintang-pass-akun');
                        if (bintangPass) bintangPass.hidden = true;
                        document.getElementById('akun-name').value = btn.dataset.name || '';
                        document.getElementById('akun-email').value = btn.dataset.email || '';
                        document.getElementById('akun-role').value = btn.dataset.role || 'petugas';
                        document.getElementById('akun-aktif').checked = ubah ? btn.dataset.aktif === '1' : true;
                        window.bukaModal('modal-akun');
                    });
                });

                const modalStatus = document.getElementById('modal-status-akun');
                const formStatus = document.getElementById('form-status');
                document.querySelectorAll('[data-buka-status]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const aktif = btn.dataset.aktif === '1';
                        formStatus.action = `${urlBase}/${btn.dataset.id}/toggle-aktif`;
                        document.getElementById('judul-status').textContent = aktif ? 'Nonaktifkan akun?' : 'Aktifkan akun kembali?';
                        document.getElementById('teks-status').textContent = aktif
                            ? `Akun ${btn.dataset.nama} tidak bisa masuk ke sistem sampai diaktifkan kembali.`
                            : `Akun ${btn.dataset.nama} akan bisa masuk kembali ke sistem.`;
                        document.getElementById('teks-tombol-status').textContent = aktif ? 'Ya, nonaktifkan' : 'Ya, aktifkan';
                        window.bukaModal('modal-status-akun');
                    });
                });

                @if ($errors->any())
                    @php
                        $aksiUlangAkun = old('_method') === 'PUT'
                            ? url('/dashboard/akun-staf').'/'.old('akun_id', 0)
                            : route('admin.akun-staf.store');
                    @endphp
                    form.action = @json($aksiUlangAkun);
                    window.bukaModal('modal-akun');
                @endif
            })();
        </script>
    @endpush
@endsection
