@extends('layouts.app')

@section('judul', 'Data Master')

@section('isi')
    @php
        $daftarMaster = [
            'poli' => 'Poli',
            'dokter' => 'Dokter',
            'layanan' => 'Layanan & tarif',
            'icd10' => 'Kode ICD-10',
        ];

        $lebarKolom = match ($master) {
            'poli' => [22, 54, 13, 11],
            'dokter' => [21, 26, 11, 14, 17, 11],
            'layanan' => [40, 19, 16, 14, 11],
            'icd10' => [16, 73, 11],
        };
        $kelasMinTabel = match ($master) {
            'poli' => 'min-w-[680px]',
            'dokter' => 'min-w-[900px]',
            'layanan' => 'min-w-[760px]',
            'icd10' => 'min-w-[620px]',
        };

        $jenisItem = match ($master) {
            'poli' => 'Poli',
            'dokter' => 'Dokter',
            'layanan' => 'Layanan',
            'icd10' => 'Kode ICD-10',
        };

        $payloadItem = function ($item) use ($master) {
            return match ($master) {
                'poli' => [
                    'nama' => $item->nama,
                    'deskripsi' => $item->deskripsi ?? '',
                    'is_active' => $item->is_active ? 1 : 0,
                ],
                'dokter' => [
                    'poli_id' => $item->poli_id,
                    'no_str' => $item->no_str ?? '',
                    'spesialisasi' => $item->spesialisasi ?? '',
                    'tarif_konsultasi' => (float) $item->tarif_konsultasi,
                ],
                'layanan' => [
                    'nama' => $item->nama,
                    'kategori' => $item->kategori ?? '',
                    'tarif' => (float) $item->tarif,
                    'is_active' => $item->is_active ? 1 : 0,
                ],
                'icd10' => [
                    'kode_icd10' => $item->kode_icd10,
                    'nama' => $item->nama,
                ],
            };
        };

        $namaItem = fn ($item) => match ($master) {
            'poli' => $item->nama,
            'dokter' => $item->user?->name ?? '-',
            'layanan' => $item->nama,
            'icd10' => $item->kode_icd10,
        };
        $labelHapus = fn ($item) => $jenisItem.' “'.$namaItem($item).'”';

        $fieldMap = collect($fields)->keyBy('name');
        $opsiAkun = $master === 'dokter' ? ($fieldMap['user_id']['options'] ?? []) : [];
        $opsiPoli = $master === 'dokter' ? ($fieldMap['poli_id']['options'] ?? []) : [];
        $kosongAkun = $master === 'dokter' ? ($fieldMap['user_id']['kosong'] ?? '') : '';
        $dokterUbah = $master === 'dokter' && old('dm_edit_id');
    @endphp

    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="page-title">Data master</h1>
            <p class="page-sub">Kelola data referensi klinik yang dipakai pendaftaran, pemeriksaan, dan pembayaran.</p>
        </div>
        <button type="button" data-buka-data-master class="btn-primary shrink-0 max-sm:w-full max-sm:justify-center">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah {{ strtolower($judul) }}
        </button>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-2 md:flex md:flex-wrap">
        @foreach ($daftarMaster as $kunci => $label)
            <a href="{{ route('admin.data-master.index', $kunci) }}"
               @if ($master === $kunci) aria-current="page" @endif
               class="inline-flex h-[34px] items-center justify-center rounded-[8px] px-3.5 text-[13px] leading-[1.3] font-semibold no-underline {{ $master === $kunci ? 'bg-primary text-white' : 'border border-line bg-surface text-muted hover:bg-slate-50 hover:text-ink' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="card-lg p-5 lg:p-6">
        {{-- Versi mobile: daftar kartu --}}
        <div class="space-y-2.5 md:hidden">
            @forelse ($items as $item)
                <div class="rounded-[12px] border border-line p-3.5">
                    @if ($master === 'poli')
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] leading-[1.4] font-semibold text-ink">{{ $item->nama }}</p>
                                <p class="mt-0.5 text-[12px] leading-[1.45] text-muted">{{ $item->deskripsi ?? '-' }}</p>
                            </div>
                            <span class="{{ $item->is_active ? 'pill-green' : 'pill-neutral' }} shrink-0">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                    @elseif ($master === 'dokter')
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] leading-[1.4] font-semibold text-ink">{{ $item->user?->name ?? '-' }}</p>
                                <p class="mt-0.5 text-[12px] leading-[1.45] break-all text-muted">{{ $item->user?->email ?? '-' }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="pill-primary">{{ $item->poli?->nama ?? '-' }}</span>
                                    <span class="pill-neutral">{{ $item->spesialisasi ?? '-' }}</span>
                                </div>
                            </div>
                            <p class="shrink-0 text-[14px] leading-[1.4] font-bold text-ink">Rp{{ number_format((float) $item->tarif_konsultasi, 0, ',', '.') }}</p>
                        </div>
                    @elseif ($master === 'layanan')
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-[14px] leading-[1.4] font-semibold text-ink">{{ $item->nama }}</p>
                            <span class="{{ $item->is_active ? 'pill-green' : 'pill-neutral' }} shrink-0">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <span class="pill-neutral">{{ $item->kategori ?? '-' }}</span>
                            <span class="text-[14px] leading-[1.4] font-bold text-ink">Rp{{ number_format((float) $item->tarif, 0, ',', '.') }}</span>
                        </div>
                    @else
                        <div class="flex items-start gap-2.5">
                            <span class="pill-primary shrink-0 font-mono">{{ $item->kode_icd10 }}</span>
                            <p class="text-[13px] leading-[1.45] text-ink">{{ $item->nama }}</p>
                        </div>
                    @endif

                    <div class="mt-3 flex items-center justify-end gap-2">
                        <button type="button" aria-label="Ubah {{ $jenisItem }} {{ $namaItem($item) }}" title="Ubah {{ $jenisItem }} {{ $namaItem($item) }}"
                                data-buka-data-master data-id="{{ $item->id }}"
                                data-item="{{ json_encode($payloadItem($item)) }}"
                                @if ($master === 'dokter') data-sub="{{ ($item->user?->name ?? '-').' · '.($item->poli?->nama ?? '-') }}" @endif
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                        </button>
                        <button type="button" aria-label="Hapus {{ $jenisItem }} {{ $namaItem($item) }}" title="Hapus {{ $jenisItem }} {{ $namaItem($item) }}"
                                data-buka-hapus-data-master data-id="{{ $item->id }}" data-label="{{ $labelHapus($item) }}"
                                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-rose-50 hover:text-rose-600">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                        </button>
                    </div>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada data {{ strtolower($judul) }}.</p>
            @endforelse
        </div>

        {{-- Versi desktop: tabel --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full {{ $kelasMinTabel }} table-fixed text-left">
                <colgroup>
                    @foreach ($lebarKolom as $lebar)
                        <col style="width: {{ $lebar }}%">
                    @endforeach
                </colgroup>
                <thead>
                    <tr class="table-head h-10">
                        @if ($master === 'poli')
                            <th class="rounded-l-lg px-3.5 font-semibold">Nama</th>
                            <th class="px-3.5 font-semibold">Deskripsi</th>
                            <th class="px-3.5 font-semibold">Status</th>
                        @elseif ($master === 'dokter')
                            <th class="rounded-l-lg px-3.5 font-semibold">Nama</th>
                            <th class="px-3.5 font-semibold">Email</th>
                            <th class="px-3.5 font-semibold">Poli</th>
                            <th class="px-3.5 font-semibold">Spesialisasi</th>
                            <th class="px-3.5 font-semibold">Tarif konsultasi</th>
                        @elseif ($master === 'layanan')
                            <th class="rounded-l-lg px-3.5 font-semibold">Nama</th>
                            <th class="px-3.5 font-semibold">Kategori</th>
                            <th class="px-3.5 font-semibold">Tarif</th>
                            <th class="px-3.5 font-semibold">Status</th>
                        @else
                            <th class="rounded-l-lg px-3.5 font-semibold">Kode</th>
                            <th class="px-3.5 font-semibold">Nama penyakit</th>
                        @endif
                        <th class="rounded-r-lg px-3.5 text-left font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($items as $item)
                        <tr class="h-14 hover:bg-slate-50/70">
                            @if ($master === 'poli')
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->nama }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->deskripsi ?? '-' }}</td>
                                <td class="px-3.5">
                                    <span class="{{ $item->is_active ? 'pill-green' : 'pill-neutral' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                            @elseif ($master === 'dokter')
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->user?->name ?? '-' }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->user?->email ?? '-' }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->poli?->nama ?? '-' }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->spesialisasi ?? '-' }}</td>
                                <td class="px-3.5 text-[13px] text-ink">Rp{{ number_format((float) $item->tarif_konsultasi, 0, ',', '.') }}</td>
                            @elseif ($master === 'layanan')
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->nama }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->kategori ?? '-' }}</td>
                                <td class="px-3.5 text-[13px] text-ink">Rp{{ number_format((float) $item->tarif, 0, ',', '.') }}</td>
                                <td class="px-3.5">
                                    <span class="{{ $item->is_active ? 'pill-green' : 'pill-neutral' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                            @else
                                <td class="px-3.5 font-mono text-[13px] text-ink">{{ $item->kode_icd10 }}</td>
                                <td class="truncate px-3.5 text-[13px] text-ink">{{ $item->nama }}</td>
                            @endif
                            <td class="px-3.5">
                                <div class="flex items-center justify-start gap-1">
                                    <button type="button" aria-label="Ubah {{ $jenisItem }} {{ $namaItem($item) }}" title="Ubah {{ $jenisItem }} {{ $namaItem($item) }}"
                                            data-buka-data-master data-id="{{ $item->id }}"
                                            data-item="{{ json_encode($payloadItem($item)) }}"
                                            @if ($master === 'dokter') data-sub="{{ ($item->user?->name ?? '-').' · '.($item->poli?->nama ?? '-') }}" @endif
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-slate-100 hover:text-ink">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    </button>
                                    <button type="button" aria-label="Hapus {{ $jenisItem }} {{ $namaItem($item) }}" title="Hapus {{ $jenisItem }} {{ $namaItem($item) }}"
                                            data-buka-hapus-data-master data-id="{{ $item->id }}" data-label="{{ $labelHapus($item) }}"
                                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] text-muted transition-colors hover:bg-rose-50 hover:text-rose-600">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($kolom) + 1 }}" class="px-3.5 py-10 text-center text-[13px] text-muted">Belum ada data {{ strtolower($judul) }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $items, 'selaluTampil' => true])
        </div>
    </div>

    {{-- Modal Tambah / Ubah data master --}}
    <dialog id="modal-data-master" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink" id="judul-data-master">{{ 'Tambah '.strtolower($judul) }}</h2>
                    <p class="hidden text-[13px] leading-[1.45] text-muted" id="sub-data-master"></p>
                </div>
                <button type="button" data-tutup-modal="modal-data-master" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.data-master.store', $master) }}" id="form-data-master" class="space-y-3.5">
                @csrf
                <input type="hidden" name="_method" value="POST" id="metode-data-master">
                <input type="hidden" name="dm_edit_id" id="dm-edit-id" value="{{ old('dm_edit_id') }}">

                @if ($master === 'poli')
                    <div>
                        <label for="dm-nama" class="label">Nama poli <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="100" class="input">
                        @error('nama') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-deskripsi" class="label">Deskripsi</label>
                        <textarea id="dm-deskripsi" name="deskripsi" rows="3" maxlength="2000" class="input">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                        <input type="checkbox" name="is_active" value="1" id="dm-aktif" @checked(session()->hasOldInput() ? old('is_active') : true) class="h-[18px] w-[18px] rounded border-line accent-primary">
                        Aktif
                    </label>
                @elseif ($master === 'dokter')
                    <div data-field-akun>
                        <label for="dm-user" class="label">Akun staf (role dokter) <span class="required-star text-danger" hidden>*</span></label>
                        <select id="dm-user" name="user_id" @required(! old('dm_edit_id')) class="input">
                            <option value="">Pilih akun staf</option>
                            @foreach ($opsiAkun as $kunci => $labelOpsi)
                                <option value="{{ $kunci }}" @selected((string) old('user_id') === (string) $kunci)>{{ $labelOpsi }}</option>
                            @endforeach
                        </select>
                        @if ($kosongAkun !== '')
                            <p class="mt-1 text-[12px] text-muted">{{ $kosongAkun }}</p>
                        @endif
                        @error('user_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-poli" class="label">Poli <span class="required-star text-danger" hidden>*</span></label>
                        <select id="dm-poli" name="poli_id" required class="input">
                            <option value="">Pilih poli</option>
                            @foreach ($opsiPoli as $kunci => $labelOpsi)
                                <option value="{{ $kunci }}" @selected((string) old('poli_id') === (string) $kunci)>{{ $labelOpsi }}</option>
                            @endforeach
                        </select>
                        @error('poli_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-str" class="label">Nomor STR</label>
                        <input id="dm-str" name="no_str" type="text" value="{{ old('no_str') }}" maxlength="50" class="input">
                        @error('no_str') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-spesialisasi" class="label">Spesialisasi</label>
                        <input id="dm-spesialisasi" name="spesialisasi" type="text" value="{{ old('spesialisasi') }}" maxlength="100" class="input">
                        @error('spesialisasi') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-tarif" class="label">Tarif konsultasi (Rp) <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-tarif" name="tarif_konsultasi" type="number" min="0" step="500" value="{{ old('tarif_konsultasi') }}" required class="input">
                        @error('tarif_konsultasi') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @elseif ($master === 'layanan')
                    <div>
                        <label for="dm-nama" class="label">Nama layanan <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="150" class="input">
                        @error('nama') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-kategori" class="label">Kategori</label>
                        <input id="dm-kategori" name="kategori" type="text" value="{{ old('kategori') }}" maxlength="50" class="input">
                        @error('kategori') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-tarif" class="label">Tarif (Rp) <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-tarif" name="tarif" type="number" min="0" step="500" value="{{ old('tarif') }}" required class="input">
                        @error('tarif') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                        <input type="checkbox" name="is_active" value="1" id="dm-aktif" @checked(session()->hasOldInput() ? old('is_active') : true) class="h-[18px] w-[18px] rounded border-line accent-primary">
                        Aktif
                    </label>
                @else
                    <div>
                        <label for="dm-kode" class="label">Kode ICD-10 <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-kode" name="kode_icd10" type="text" value="{{ old('kode_icd10') }}" required maxlength="10" class="input">
                        @error('kode_icd10') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="dm-nama" class="label">Nama penyakit <span class="required-star text-danger" hidden>*</span></label>
                        <input id="dm-nama" name="nama" type="text" value="{{ old('nama') }}" required maxlength="200" class="input">
                        @error('nama') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2.5 pt-1 sm:flex sm:justify-end">
                    <button type="button" data-tutup-modal="modal-data-master" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" id="tombol-data-master" class="btn-primary btn-lg sm:w-auto">{{ $dokterUbah ? 'Simpan perubahan' : 'Tambah' }}</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal konfirmasi hapus --}}
    <dialog id="modal-hapus-data-master" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-full bg-danger-soft text-danger sm:flex">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Hapus data ini?</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">
                        <span class="sm:hidden">Tindakan ini tidak bisa dibatalkan.</span>
                        <span class="hidden sm:inline">Data yang dihapus tidak dapat dikembalikan.</span>
                    </p>
                </div>
                <button type="button" data-tutup-modal="modal-hapus-data-master" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <p id="teks-hapus-data-master" class="mb-4 rounded-[10px] border border-line bg-slate-50 px-3.5 py-3 text-[13px] leading-[1.5] text-ink"></p>
            <form method="POST" action="" id="form-hapus-data-master" class="grid grid-cols-2 gap-2.5 sm:flex sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-tutup-modal="modal-hapus-data-master" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                <button type="submit" class="btn-danger btn-lg px-0 sm:w-11" title="Hapus" aria-label="Hapus">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
            </form>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const master = @json($master);
                const judulMaster = @json(strtolower($judul));
                const urlStore = @json(route('admin.data-master.store', $master));
                const urlBase = @json(url('/dashboard/data-master/'.$master));

                const form = document.getElementById('form-data-master');
                const metode = document.getElementById('metode-data-master');
                const editId = document.getElementById('dm-edit-id');
                const judul = document.getElementById('judul-data-master');
                const sub = document.getElementById('sub-data-master');
                const tombol = document.getElementById('tombol-data-master');
                const fieldAkun = form.querySelector('[data-field-akun]');
                const inputUser = document.getElementById('dm-user');

                const isiField = (data) => {
                    Object.entries(data).forEach(([nama, nilai]) => {
                        const el = form.elements[nama];
                        if (!el || nama === 'dm_edit_id' || nama === '_method') return;
                        if (el.type === 'checkbox') {
                            el.checked = String(nilai) === '1' || nilai === true;
                        } else {
                            el.value = nilai ?? '';
                        }
                    });
                };

                const bukaForm = (ubah, data = {}, teksSub = '') => {
                    form.reset();
                    form.action = ubah ? `${urlBase}/${data.id}` : urlStore;
                    metode.value = ubah ? 'PUT' : 'POST';
                    editId.value = ubah ? data.id : '';
                    judul.textContent = `${ubah ? 'Ubah' : 'Tambah'} ${judulMaster}`;
                    tombol.textContent = ubah ? 'Simpan perubahan' : 'Tambah';

                    const adaSub = ubah && teksSub !== '';
                    sub.textContent = adaSub ? teksSub : '';
                    sub.classList.toggle('hidden', !adaSub);

                    if (fieldAkun) {
                        fieldAkun.classList.toggle('hidden', ubah);
                        if (inputUser) {
                            inputUser.required = !ubah;
                            inputUser.value = '';
                        }
                    }

                    const dataBersih = { ...data };
                    delete dataBersih.id;
                    isiField(dataBersih);

                    const aktif = form.elements['is_active'];
                    if (aktif && !('is_active' in dataBersih)) aktif.checked = true;

                    window.bukaModal('modal-data-master');
                };

                document.querySelectorAll('[data-buka-data-master]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const ubah = btn.dataset.id !== undefined;
                        let data = {};
                        try {
                            data = ubah ? JSON.parse(btn.dataset.item || '{}') : {};
                        } catch (e) {
                            data = {};
                        }
                        bukaForm(ubah, { ...data, id: btn.dataset.id }, btn.dataset.sub || '');
                    });
                });

                const formHapus = document.getElementById('form-hapus-data-master');
                const teksHapus = document.getElementById('teks-hapus-data-master');
                document.querySelectorAll('[data-buka-hapus-data-master]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        formHapus.action = `${urlBase}/${btn.dataset.id}`;
                        teksHapus.textContent = `${btn.dataset.label} akan dihapus permanen dari data master.`;
                        window.bukaModal('modal-hapus-data-master');
                    });
                });

                @if ($errors->any())
                    window.bukaModal('modal-data-master');
                    @if (old('dm_edit_id'))
                        form.action = `${urlBase}/@json(old('dm_edit_id'))`;
                        metode.value = 'PUT';
                        editId.value = @json(old('dm_edit_id'));
                        judul.textContent = `Ubah ${judulMaster}`;
                        tombol.textContent = 'Simpan perubahan';
                        if (fieldAkun) {
                            fieldAkun.classList.add('hidden');
                            if (inputUser) inputUser.required = false;
                        }
                    @endif
                @endif
            })();
        </script>
    @endpush
@endsection
