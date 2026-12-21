@extends('layouts.app')

@section('judul', 'Stok Obat')

@section('isi')
    @php
        $statusPill = fn ($m) => $m->stok <= 0 ? ['pill-danger', 'Habis'] : ($m->stok <= $m->stok_minimum ? ['pill-amber', 'Menipis'] : ['pill-green', 'Aman']);
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Stok obat</h1>
        <p class="page-sub">Pantau stok, stok minimum, dan kedaluwarsa. Catat obat masuk dan keluar.</p>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Total obat', 'nilai' => $ringkasan['total'], 'satuan' => 'jenis', 'note' => 'Di gudang farmasi', 'ikon' => 'kotak'],
            ['label' => 'Stok menipis', 'nilai' => $ringkasan['menipis'], 'satuan' => 'obat', 'note' => 'Di bawah stok minimum', 'ikon' => 'kalender'],
            ['label' => 'Stok habis', 'nilai' => $ringkasan['habis'], 'satuan' => 'obat', 'note' => 'Perlu restock', 'ikon' => 'kotak'],
            ['label' => 'Segera kedaluwarsa', 'nilai' => $ringkasan['kedaluwarsa'], 'satuan' => 'obat', 'note' => 'Dalam 90 hari', 'ikon' => 'kalender'],
        ] as $k)
            <div class="kpi max-lg:min-h-[128px] max-lg:p-3.5">
                <div class="flex items-start justify-between gap-2">
                    <p class="kpi-label max-lg:text-[12.5px]">{{ $k['label'] }}</p>
                    <span class="kpi-icon max-lg:h-8 max-lg:w-8">
                        @if ($k['ikon'] === 'kotak')
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                        @else
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        @endif
                    </span>
                </div>
                <p class="flex items-baseline gap-1.5">
                    <span class="kpi-value max-lg:text-[26px] max-lg:tracking-[-1.5px]">{{ $k['nilai'] }}</span>
                    <span class="kpi-unit max-lg:text-[12px]">{{ $k['satuan'] }}</span>
                </p>
                <p class="kpi-note max-lg:text-[11px]">{{ $k['note'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="card-lg mt-5 p-5 lg:p-6">
        <form method="GET" action="{{ route('apoteker.stok.index') }}" class="flex flex-wrap items-center gap-2.5">
            <label class="relative block w-full sm:min-w-0 sm:flex-1 sm:max-w-[280px]">
                <span class="sr-only">Cari obat</span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama obat..." class="h-10 w-full rounded-[8px] border border-line bg-surface pr-3 pl-9 text-[13px] text-ink placeholder:text-muted focus:border-primary focus:outline-none">
            </label>
            <select name="kategori" aria-label="Filter kategori" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <option value="">Semua kategori</option>
                @foreach ($daftarKategori as $kat)
                    <option value="{{ $kat }}" @selected($kategori === $kat)>{{ $kat }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter status" class="h-10 min-w-0 flex-1 rounded-[8px] border border-line bg-surface px-2.5 text-[12.5px] text-ink focus:border-primary focus:outline-none sm:flex-none sm:px-3 sm:text-[13px]">
                <option value="semua" @selected($status === 'semua')>Semua status</option>
                <option value="aman" @selected($status === 'aman')>Aman</option>
                <option value="menipis" @selected($status === 'menipis')>Menipis</option>
                <option value="habis" @selected($status === 'habis')>Habis</option>
                <option value="kedaluwarsa" @selected($status === 'kedaluwarsa')>Segera kedaluwarsa</option>
            </select>
            <button type="submit" class="btn-primary h-10 flex-1 justify-center px-4 sm:flex-none">Filter</button>
            @if ($q !== '' || $kategori !== '' || $status !== 'semua')
                <a href="{{ route('apoteker.stok.index') }}" class="text-[12.5px] text-muted hover:text-ink no-underline">Reset</a>
            @endif
            <div class="flex w-full flex-wrap gap-2.5 sm:ml-auto sm:w-auto">
                <button type="button" data-buka-masuk="" class="btn-secondary flex-1 sm:flex-none">Stok masuk</button>
                <button type="button" data-buka-modal="modal-tambah-obat" class="btn-primary flex-1 sm:flex-none">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah obat
                </button>
            </div>
        </form>

        <div class="mt-4 hidden overflow-x-auto md:block">
            <table class="w-full min-w-[900px] text-left">
                <thead>
                    <tr class="table-head">
                        <th class="rounded-l-lg px-4 py-3 font-semibold">Nama obat</th>
                        <th class="px-4 py-3 font-semibold">Kategori</th>
                        <th class="px-4 py-3 font-semibold">Stok</th>
                        <th class="px-4 py-3 font-semibold">Stok min</th>
                        <th class="px-4 py-3 font-semibold">Kedaluwarsa</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="rounded-r-lg px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line-soft">
                    @forelse ($obat as $m)
                        @php [$pill, $label] = $statusPill($m); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="cell-strong">{{ $m->nama }}</p>
                                <p class="cell-muted font-mono">{{ $m->kode }}</p>
                            </td>
                            <td class="px-4 py-3 text-[13px] text-ink">{{ $m->kategori ?: '—' }}</td>
                            <td class="px-4 py-3 text-[13px] text-ink">{{ $m->stok }} {{ $m->satuan }}</td>
                            <td class="px-4 py-3 text-[13px] text-muted">{{ $m->stok_minimum }}</td>
                            <td class="px-4 py-3 text-[13px] text-muted">{{ $m->tgl_kedaluwarsa?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="{{ $pill }}">{{ $label }}</span></td>
                            <td class="px-4 py-3 text-left">
                                <button type="button" data-detail-obat="{{ $m->id }}" aria-label="Detail {{ $m->nama }}" class="icon-btn">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-[13px] text-muted">Belum ada obat yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Kartu mobile --}}
        <div class="mt-4 space-y-2.5 md:hidden">
            @forelse ($obat as $m)
                @php [$pillM, $labelM] = $statusPill($m); @endphp
                <div class="rounded-[12px] border border-line p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-ink">{{ $m->nama }}</p>
                            <p class="font-mono text-[11.5px] text-muted">{{ $m->kode }} · {{ $m->kategori ?: '—' }}</p>
                        </div>
                        <span class="{{ $pillM }} shrink-0">{{ $labelM }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[12px] text-muted">
                        <span>Stok <b class="text-ink">{{ $m->stok }} {{ $m->satuan }}</b></span>
                        <span>Min <b class="text-ink">{{ $m->stok_minimum }}</b></span>
                        <span>ED {{ $m->tgl_kedaluwarsa?->locale('id')->translatedFormat('d M Y') ?? '—' }}</span>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="button" data-detail-obat="{{ $m->id }}" class="btn-secondary btn-sm">Lihat detail</button>
                    </div>
                </div>
            @empty
                <p class="rounded-[12px] border border-dashed border-line px-4 py-6 text-center text-[13px] text-muted">Belum ada obat yang cocok.</p>
            @endforelse
        </div>

        <div class="mt-4">
            @include('admin._pagination', ['paginator' => $obat, 'suffix' => ' jenis obat'])
        </div>
    </div>

    {{-- Modal Tambah obat --}}
    <dialog id="modal-tambah-obat" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-semibold text-primary">+</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Tambah obat</h2>
                    <p class="text-[13px] leading-[1.45] text-muted">Data obat baru masuk ke stok gudang farmasi.</p>
                </div>
                <button type="button" data-tutup-modal="modal-tambah-obat" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="{{ route('apoteker.stok.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="o-nama" class="label">Nama obat <span class="required-star text-danger" hidden>*</span></label>
                    <input id="o-nama" name="nama" type="text" required maxlength="150" class="input" placeholder="Contoh: Amoksisilin 500 mg">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="o-kategori" class="label">Kategori <span class="required-star text-danger" hidden>*</span></label>
                        <input id="o-kategori" name="kategori" type="text" required maxlength="60" class="input" list="daftar-kategori" placeholder="Pilih atau tulis kategori">
                        <datalist id="daftar-kategori">
                            @foreach ($daftarKategori as $kat)
                                <option value="{{ $kat }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="o-satuan" class="label">Satuan <span class="required-star text-danger" hidden>*</span></label>
                        <select id="o-satuan" name="satuan" required class="input">
                            <option value="">Pilih satuan</option>
                            @foreach (['tablet', 'kapsul', 'sachet', 'botol', 'tube', 'strip'] as $satuan)
                                <option value="{{ $satuan }}">{{ $satuan }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="o-stok" class="label">Stok awal <span class="required-star text-danger" hidden>*</span></label>
                        <input id="o-stok" name="stok_awal" type="number" min="0" value="0" required class="input">
                    </div>
                    <div>
                        <label for="o-min" class="label">Stok minimum <span class="required-star text-danger" hidden>*</span></label>
                        <input id="o-min" name="stok_minimum" type="number" min="0" value="50" required class="input">
                    </div>
                </div>
                <div>
                    <label for="o-exp" class="label">Kedaluwarsa <span class="required-star text-danger" hidden>*</span></label>
                    <input id="o-exp" name="tgl_kedaluwarsa" type="date" required class="input">
                </div>
                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-tambah-obat" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto">Simpan obat</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal Stok masuk --}}
    <dialog id="modal-stok-masuk" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Stok masuk</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="sub-stok-masuk">Catat penambahan stok obat.</p>
                </div>
                <button type="button" data-tutup-modal="modal-stok-masuk" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <form method="POST" action="" id="form-stok-masuk" class="space-y-4">
                @csrf
                <div id="pilih-obat-masuk">
                    <label for="m-obat" class="label">Obat <span class="required-star text-danger" hidden>*</span></label>
                    <select id="m-obat" class="input">
                        <option value="">Pilih obat</option>
                        @foreach ($semuaObat as $so)
                            <option value="{{ $so->id }}">{{ $so->nama }} (stok {{ $so->stok }} {{ $so->satuan }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="m-jumlah" class="label">Jumlah masuk <span class="required-star text-danger" hidden>*</span></label>
                        <input id="m-jumlah" name="jumlah" type="number" min="1" required class="input">
                    </div>
                    <div>
                        <label for="m-exp" class="label">Kedaluwarsa (opsional)</label>
                        <input id="m-exp" name="tgl_kedaluwarsa" type="date" class="input">
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-stok-masuk" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" class="btn-primary btn-lg sm:w-auto">Simpan stok masuk</button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- Modal Detail obat --}}
    <dialog id="modal-detail-obat" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[18px] font-semibold text-primary">i</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Detail obat</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="detail-kode-nama"></p>
                </div>
                <button type="button" data-tutup-modal="modal-detail-obat" aria-label="Tutup" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <dl class="space-y-2 text-[13px]" id="detail-isi"></dl>
            <div class="mt-4">
                <p class="mb-2 text-[13px] font-semibold text-ink">Riwayat stok terakhir</p>
                <div id="detail-riwayat" class="space-y-2"></div>
            </div>
            <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button type="button" data-tutup-modal="modal-detail-obat" class="btn-secondary btn-lg sm:w-auto">Tutup</button>
                <button type="button" data-masuk-dari-detail class="btn-primary btn-lg sm:w-auto">Stok masuk</button>
            </div>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const formMasuk = document.getElementById('form-stok-masuk');
                const pilihObat = document.getElementById('pilih-obat-masuk');
                const selectObat = document.getElementById('m-obat');
                const base = @json(url('/apoteker/stok'));

                const aturFormMasuk = (id, nama) => {
                    if (id) {
                        formMasuk.action = `${base}/${id}/masuk`;
                        pilihObat.classList.add('hidden');
                        document.getElementById('sub-stok-masuk').textContent = `Catat stok masuk untuk ${nama || 'obat'}.`;
                    } else {
                        formMasuk.action = '';
                        pilihObat.classList.remove('hidden');
                        document.getElementById('sub-stok-masuk').textContent = 'Catat penambahan stok obat.';
                    }
                };

                document.querySelectorAll('[data-buka-masuk]').forEach((btn) => btn.addEventListener('click', () => {
                    formMasuk.reset();
                    aturFormMasuk(null);
                    window.bukaModal('modal-stok-masuk');
                }));

                selectObat.addEventListener('change', () => {
                    const opsi = selectObat.selectedOptions[0];
                    if (opsi && opsi.value) {
                        formMasuk.action = `${base}/${opsi.value}/masuk`;
                        formMasuk.dataset.siap = '1';
                    }
                });

                formMasuk.addEventListener('submit', (e) => {
                    if (!formMasuk.action) {
                        if (!selectObat.value) { e.preventDefault(); selectObat.focus(); return; }
                        formMasuk.action = `${base}/${selectObat.value}/masuk`;
                    }
                });

                let obatAktif = null;
                const tampilDetail = (d) => {
                    obatAktif = d;
                    document.getElementById('detail-kode-nama').textContent = `${d.kode} · ${d.nama}`;
                    const baris = [
                        ['Kategori', d.kategori], ['Satuan', d.satuan],
                        ['Stok saat ini', `${d.stok} ${d.satuan}`], ['Stok minimum', `${d.stok_minimum} ${d.satuan}`],
                        ['Kedaluwarsa', d.tgl_kedaluwarsa], ['Status', d.status],
                    ];
                    document.getElementById('detail-isi').innerHTML = baris.map(([k, v]) =>
                        `<div class="flex items-start justify-between gap-3"><dt class="text-muted">${k}</dt><dd class="text-right font-medium text-ink">${v}</dd></div>`
                    ).join('');
                    document.getElementById('detail-riwayat').innerHTML = d.riwayat.length
                        ? d.riwayat.map((r) => `<div class="flex items-center justify-between gap-3 rounded-lg border border-line px-3 py-2"><div><p class="text-[12.5px] font-semibold text-ink">Stok ${r.tipe} ${r.jumlah > 0 ? '+' : ''}${r.jumlah}</p><p class="text-[11.5px] text-muted">${r.tanggal} · ${r.keterangan}</p></div></div>`).join('')
                        : '<p class="text-[12.5px] text-muted">Belum ada pergerakan stok.</p>';
                    window.bukaModal('modal-detail-obat');
                };

                document.querySelectorAll('[data-detail-obat]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const res = await fetch(`${base}/${btn.dataset.detailObat}`, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) tampilDetail(await res.json());
                    });
                });

                document.querySelector('[data-masuk-dari-detail]').addEventListener('click', () => {
                    if (!obatAktif) return;
                    window.tutupModal('modal-detail-obat');
                    formMasuk.reset();
                    aturFormMasuk(obatAktif.id, obatAktif.nama);
                    window.bukaModal('modal-stok-masuk');
                });

                @if ($errors->any())
                    window.bukaModal('modal-tambah-obat');
                @endif
            })();
        </script>
    @endpush
@endsection
