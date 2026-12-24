@extends('layouts.app')

@section('judul', 'Jadwal Dokter')

@section('isi')
    @php
        $labelRentang = $senin->locale('id')->translatedFormat('j').' – '.$sampai->locale('id')->translatedFormat('j F Y');
        $hariIni = today()->toDateString();

        // Warna kartu jadwal mengikuti poli (mengacu pada pil poli di Figma).
        $warnaPoli = function (?string $nama): array {
            $n = strtolower((string) $nama);
            return match (true) {
                str_contains($n, 'umum') => ['bg-primary-soft border-primary/25', 'text-primary', 'bg-primary-soft text-primary'],
                str_contains($n, 'gigi') => ['bg-amber-soft border-amber-soft', 'text-amber-ink', 'bg-amber-soft text-amber-ink'],
                str_contains($n, 'anak') => ['bg-indigo-soft border-indigo-soft', 'text-indigo-ink', 'bg-indigo-soft text-indigo-ink'],
                str_contains($n, 'kandungan') => ['bg-green-soft border-green-soft', 'text-green-ink', 'bg-green-soft text-green-ink'],
                default => ['bg-slate-100 border-line', 'text-muted', 'bg-slate-100 text-muted'],
            };
        };
    @endphp

    <div class="mb-5">
        <h1 class="page-title">Jadwal Dokter</h1>
        <p class="page-sub">Kalender praktik dokter mingguan per poli.</p>
    </div>

    <div class="card-lg p-5 lg:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.jadwal-dokter.index', array_filter(['minggu' => $senin->copy()->subWeek()->toDateString(), 'poli_id' => $poliId])) }}"
                   aria-label="Minggu sebelumnya" class="icon-btn border border-line">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
                <p class="px-2 text-[18px] font-bold tracking-[-0.4px] text-ink">{{ $labelRentang }}</p>
                <a href="{{ route('admin.jadwal-dokter.index', array_filter(['minggu' => $senin->copy()->addWeek()->toDateString(), 'poli_id' => $poliId])) }}"
                   aria-label="Minggu berikutnya" class="icon-btn border border-line">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.jadwal-dokter.index') }}">
                    <input type="hidden" name="minggu" value="{{ $senin->toDateString() }}">
                    <select name="poli_id" aria-label="Filter poli" onchange="this.form.submit()"
                            class="h-10 rounded-[8px] border border-line bg-surface px-3 text-[13px] text-ink focus:border-primary focus:outline-none">
                        <option value="">Semua poli</option>
                        @foreach ($polis as $poli)
                            <option value="{{ $poli->id }}" @selected($poliId === $poli->id)>{{ $poli->nama }}</option>
                        @endforeach
                    </select>
                </form>
                <button type="button" data-buka-modal="modal-tambah-jadwal" class="btn-primary max-sm:w-full max-sm:justify-center">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah jadwal
                </button>
            </div>
        </div>

        {{-- Pil poli (legenda warna sekaligus filter) --}}
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.jadwal-dokter.index', ['minggu' => $senin->toDateString()]) }}"
               class="{{ ! $poliId ? 'bg-primary-soft text-primary' : 'border border-line bg-surface text-muted hover:text-ink' }} rounded-lg px-3 py-1.5 text-[12px] font-semibold no-underline">Semua poli</a>
            @foreach ($polis as $poli)
                @php [, , $pilWarna] = $warnaPoli($poli->nama); @endphp
                <a href="{{ route('admin.jadwal-dokter.index', ['minggu' => $senin->toDateString(), 'poli_id' => $poli->id]) }}"
                   class="{{ $pilWarna }} {{ $poliId === $poli->id ? 'ring-2 ring-primary/30' : '' }} rounded-lg px-3 py-1.5 text-[12px] font-semibold no-underline">{{ $poli->nama }}</a>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:min-w-[1080px] lg:grid-cols-7">
                @foreach ($hari as $tanggal)
                    @php
                        $namaHari = $tanggal->locale('id')->translatedFormat('l');
                        $daftar = $jadwalPerHari->get($namaHari, collect());
                        $iniHariIni = $tanggal->toDateString() === $hariIni;
                    @endphp
                    <div class="rounded-[14px] border {{ $iniHariIni ? 'border-primary/40 bg-primary-soft/20' : 'border-line-soft' }} p-2">
                        <div class="mb-2 rounded-[8px] px-2 py-1.5 {{ $iniHariIni ? 'bg-primary-soft' : '' }}">
                            <p class="text-[13px] font-semibold {{ $iniHariIni ? 'text-primary' : 'text-ink' }}">{{ $namaHari }}</p>
                            <p class="text-[11.5px] {{ $iniHariIni ? 'text-primary' : 'text-muted' }}">{{ $tanggal->locale('id')->translatedFormat('j M') }}</p>
                        </div>

                        @if ($namaHari === 'Minggu' && $daftar->isEmpty())
                            <div class="flex min-h-[88px] items-center justify-center rounded-[10px] bg-slate-100 sm:min-h-[340px]">
                                <span class="text-[12.5px] font-medium text-faint">Tutup</span>
                            </div>
                        @else
                            <div class="space-y-2">
                                @forelse ($daftar as $j)
                                    @php [$box, $teks, $_] = $warnaPoli($j->doctor?->poli?->nama); @endphp
                                    <button type="button"
                                            data-jadwal-dokter="{{ $j->doctor_id }}"
                                            data-jadwal-url="{{ route('admin.jadwal-dokter.show', $j->doctor) }}"
                                            title="Atur jadwal {{ $j->doctor->user->name ?? '-' }}"
                                            class="block w-full rounded-[10px] border p-2.5 text-left transition hover:shadow-sm {{ $box }}">
                                        <p class="text-[11.5px] font-semibold {{ $teks }}">
                                            {{ str_replace(':', '.', substr((string) $j->jam_mulai, 0, 5)) }}–{{ str_replace(':', '.', substr((string) $j->jam_selesai, 0, 5)) }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[12.5px] font-semibold text-ink">{{ $j->doctor->user->name ?? '-' }}</p>
                                        <p class="text-[11.5px] text-muted">Kuota {{ $j->kuota }}</p>
                                        <span class="sr-only">Atur jadwal {{ $j->doctor->user->name ?? '-' }}</span>
                                    </button>
                                @empty
                                    <p class="py-3 text-center text-[11.5px] text-faint">—</p>
                                @endforelse
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal Tambah jadwal (pilih dokter + hari praktik) --}}
    <dialog id="modal-tambah-jadwal" class="modal-app modal-center">
        <div class="sheet-panel">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-[18px] leading-[1.4] font-semibold tracking-[-0.18px] text-ink">Tambah jadwal praktik</h2>
                <button type="button" data-tutup-modal="modal-tambah-jadwal" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            @if ($dokterUntukModal->isEmpty())
                <p class="rounded-[12px] border border-line bg-slate-50 p-4 text-[13px] text-muted">Belum ada dokter terdaftar. Tambahkan dokter lewat akun staf terlebih dahulu.</p>
            @else
                <form method="POST" action="" id="form-jadwal" class="space-y-4">
                    @csrf
                    <div>
                        <label for="j-dokter" class="label">Dokter <span class="required-star text-danger" hidden>*</span></label>
                        <select id="j-dokter" name="dokter_id" required class="input">
                            <option value="">Pilih dokter</option>
                            @foreach ($dokterUntukModal as $d)
                                <option value="{{ $d['id'] }}">{{ $d['nama'] }} · {{ $d['poli'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="j-hari" class="label">Hari <span class="required-star text-danger" hidden>*</span></label>
                        <select id="j-hari" name="hari" required class="input">
                            <option value="">Pilih dokter dulu</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="j-mulai" class="label">Jam mulai <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-mulai" type="time" name="jam_mulai" value="08:00" required class="input">
                        </div>
                        <div>
                            <label for="j-selesai" class="label">Jam selesai <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-selesai" type="time" name="jam_selesai" value="13:00" required class="input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="j-durasi" class="label">Durasi slot (mnt) <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-durasi" type="number" name="durasi_slot" value="15" min="5" max="480" required class="input">
                        </div>
                        <div>
                            <label for="j-kuota" class="label">Kuota <span class="required-star text-danger" hidden>*</span></label>
                            <input id="j-kuota" type="number" name="kuota" value="20" min="1" max="500" required class="input">
                        </div>
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-[14px] leading-[1.5] text-ink">
                        <input type="checkbox" name="is_active" value="1" checked class="h-[18px] w-[18px] rounded border-line accent-primary">
                        Aktif
                    </label>
                    <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                        <button type="button" data-tutup-modal="modal-tambah-jadwal" class="btn-secondary h-10 w-full px-4 sm:w-auto">Batal</button>
                        <button type="submit" class="btn-primary h-10 w-full px-4 sm:w-auto">Simpan jadwal</button>
                    </div>
                </form>
            @endif
        </div>
    </dialog>

    {{-- Modal Detail jadwal dokter (bentuk kalender mingguan) --}}
    <dialog id="modal-jadwal-dokter" class="modal-app modal-center">
        <div class="sheet-panel sheet-panel-md flex flex-col gap-4">
            <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
            <div id="kepala-jadwal-dokter" class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-[20px] leading-[1.3] font-bold tracking-[-0.4px] text-ink" id="judul-jadwal-dokter">Jadwal dokter</h2>
                    <p class="mt-0.5 text-[13px] leading-[1.45] text-muted" id="sub-jadwal-dokter">—</p>
                </div>
                <button type="button" data-tutup-modal="modal-jadwal-dokter" aria-label="Tutup"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <div id="jadwal-dokter-isi"></div>
        </div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const dokter = @json($dokterUntukModal);
                const hariSemua = @json(\App\Http\Controllers\Admin\JadwalDokterController::HARI);
                const base = @json(url('/dashboard/jadwal-dokter'));
                const selectDokter = document.getElementById('j-dokter');
                const selectHari = document.getElementById('j-hari');
                const form = document.getElementById('form-jadwal');

                if (!selectDokter || !form) return;

                const perbaruiHari = () => {
                    const pilihan = dokter.find((d) => String(d.id) === selectDokter.value);
                    selectHari.innerHTML = '';
                    if (!pilihan) {
                        selectHari.innerHTML = '<option value="">Pilih dokter dulu</option>';
                        return;
                    }
                    const tersedia = hariSemua.filter((h) => !pilihan.hari_terpakai.includes(h));
                    if (!tersedia.length) {
                        selectHari.innerHTML = '<option value="">Semua hari sudah terisi</option>';
                        return;
                    }
                    selectHari.innerHTML = '<option value="">Pilih hari</option>' +
                        tersedia.map((h) => `<option value="${h}">${h}</option>`).join('');
                };

                selectDokter.addEventListener('change', () => {
                    perbaruiHari();
                    const pilihan = dokter.find((d) => String(d.id) === selectDokter.value);
                    form.action = pilihan ? `${base}/${pilihan.id}` : '';
                });

                form.addEventListener('submit', (e) => {
                    if (!form.action || !selectDokter.value) {
                        e.preventDefault();
                        selectDokter.focus();
                        return;
                    }
                    if (!selectHari.value) {
                        e.preventDefault();
                        selectHari.focus();
                    }
                });

                @if ($errors->any())
                    const pilihanLama = dokter.find((d) => String(d.id) === @json(old('dokter_id', '')));
                    if (pilihanLama) {
                        selectDokter.value = String(pilihanLama.id);
                        selectDokter.dispatchEvent(new Event('change'));
                        selectHari.value = @json(old('hari', ''));
                        document.getElementById('j-mulai').value = @json(old('jam_mulai', '08:00'));
                        document.getElementById('j-selesai').value = @json(old('jam_selesai', '12:00'));
                        document.getElementById('j-kuota').value = @json(old('kuota', 20));
                    }
                    window.bukaModal('modal-tambah-jadwal');
                @endif

            })();

            // ---------- Modal detail jadwal dokter (kalender mingguan) ----------
            (() => {
                const modal = document.getElementById('modal-jadwal-dokter');
                if (!modal) return;

                const hariSemua = @json(\App\Http\Controllers\Admin\JadwalDokterController::HARI);
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const isi = document.getElementById('jadwal-dokter-isi');
                const kepala = document.getElementById('kepala-jadwal-dokter');
                const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                let dokterAktif = null;

                const warna = (poli) => {
                    const n = String(poli || '').toLowerCase();
                    if (n.includes('umum')) return { kartu: 'bg-primary-soft border-primary/25', teks: 'text-primary' };
                    if (n.includes('gigi')) return { kartu: 'bg-amber-soft border-amber-soft', teks: 'text-amber-ink' };
                    if (n.includes('anak')) return { kartu: 'bg-indigo-soft border-indigo-soft', teks: 'text-indigo-ink' };
                    if (n.includes('kandungan')) return { kartu: 'bg-green-soft border-green-soft', teks: 'text-green-ink' };
                    return { kartu: 'bg-slate-100 border-line', teks: 'text-ink' };
                };

                const gantiIsi = (html) => {
                    isi.innerHTML = html;
                    isi.classList.remove('jadwal-isi-masuk');
                    void isi.offsetWidth;
                    isi.classList.add('jadwal-isi-masuk');
                };

                const renderKalender = (d, animasi = true) => {
                    dokterAktif = d;
                    kepala.classList.remove('hidden');
                    document.getElementById('judul-jadwal-dokter').textContent = d.nama;
                    document.getElementById('sub-jadwal-dokter').textContent = `${d.poli}${d.spesialisasi ? ' · ' + d.spesialisasi : ''} · jadwal praktik mingguan`;
                    const warnaKartu = warna(d.poli);

                    const kolom = hariSemua.map((hari) => {
                        const daftar = d.jadwal.filter((j) => j.hari === hari);
                        const isiHari = daftar.length
                            ? daftar.map((j) => {
                                const aktif = !!j.is_active;
                                const jam = `${esc(String(j.jam_mulai).replace(':', '.'))}–${esc(String(j.jam_selesai).replace(':', '.'))}`;
                                return `
                                <div class="min-w-0 rounded-[10px] border p-2.5 ${warnaKartu.kartu} ${aktif ? '' : 'opacity-60'}">
                                    <p class="text-[11.5px] leading-[1.4] font-semibold ${warnaKartu.teks}">${jam}</p>
                                    <p class="text-[11.5px] leading-[1.4] ${aktif ? 'text-muted' : 'text-faint'}">Slot ${esc(j.durasi_slot)} menit</p>
                                    <p class="text-[11.5px] leading-[1.4] ${aktif ? 'text-muted' : 'text-faint'}">Kuota ${esc(j.kuota)}</p>
                                    ${aktif ? '' : '<span class="mt-1 inline-flex h-[18px] items-center rounded-[4px] bg-surface px-1.5 text-[11px] leading-[1.3] font-semibold text-muted">Nonaktif</span>'}
                                    <div class="flex flex-wrap gap-1.5 pt-2">
                                        <button type="button" data-ubah-jadwal="${esc(j.id)}" title="Ubah jadwal hari ${esc(j.hari)}" aria-label="Ubah jadwal hari ${esc(j.hari)}" class="inline-flex h-[22px] w-[22px] items-center justify-center rounded-[6px] bg-surface text-muted shadow-[0_1px_2px_rgba(0,0,0,.05)] transition-colors hover:bg-slate-50 hover:text-ink">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                        </button>
                                        <button type="button" data-hapus-jadwal="${esc(j.id)}" data-hari="${esc(j.hari)}" title="Hapus jadwal hari ${esc(j.hari)}" aria-label="Hapus jadwal hari ${esc(j.hari)}" class="inline-flex h-[22px] w-[22px] items-center justify-center rounded-[6px] bg-surface text-danger shadow-[0_1px_2px_rgba(0,0,0,.05)] transition-colors hover:bg-rose-50">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    </div>
                                </div>`;
                            }).join('')
                            : (hari === 'Minggu'
                                ? '<div class="flex min-h-[120px] flex-1 items-center justify-center rounded-[10px] bg-slate-100 text-[11.5px] leading-[1.4] font-medium text-faint sm:flex-none sm:h-[120px]">Tutup</div>'
                                : '<div class="flex min-h-[120px] flex-1 items-center justify-center rounded-[10px] border border-dashed border-line text-[11.5px] leading-[1.4] font-medium text-faint sm:flex-none sm:h-[120px]">Kosong</div>');
                        return `
                            <div class="flex min-w-0 flex-col gap-2 rounded-[12px] border border-line-soft p-2 sm:h-[190px]">
                                <p class="truncate text-[12px] leading-[1.3] font-semibold text-ink">${esc(hari)}</p>
                                ${isiHari}
                            </div>`;
                    }).join('');

                    const html = `
                        <div class="flex flex-col gap-4">
                            <div class="overflow-x-auto">
                                <div class="grid grid-cols-1 gap-2 sm:min-w-[820px] sm:grid-cols-7">${kolom}</div>
                            </div>
                            <div class="flex flex-wrap justify-end gap-2.5">
                                ${d.hari_tersedia.length
                                    ? '<button type="button" id="tombol-tambah-hari-dokter" class="inline-flex h-[34px] items-center justify-center rounded-[8px] bg-primary px-3 text-[12px] leading-[1.3] font-semibold text-white transition-colors hover:bg-primary-hover">+ Tambah jadwal</button>'
                                    : '<p class="text-[12px] text-faint">Semua hari sudah terisi jadwal.</p>'}
                            </div>
                        </div>`;

                    if (animasi) {
                        gantiIsi(html);
                    } else {
                        isi.classList.remove('jadwal-isi-masuk');
                        isi.innerHTML = html;
                    }
                };

                const tombolTutup = `
                    <button type="button" data-tutup-modal="modal-jadwal-dokter" aria-label="Tutup"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>`;

                const formJadwal = (mode, data, jadwal = null) => {
                    kepala.classList.add('hidden');

                    if (mode === 'ubah') {
                        gantiIsi(`
                            <form method="POST" action="${data.update_base}/${jadwal.id}" class="space-y-4">
                                <input type="hidden" name="_token" value="${esc(csrf)}">
                                <input type="hidden" name="_method" value="PUT">
                                <input type="hidden" name="hari" value="${esc(jadwal.hari)}">
                                <button type="button" data-kembali-kalender class="inline-flex items-center gap-1.5 text-[12.5px] leading-[1.4] font-semibold text-primary hover:underline">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                                    Kembali ke detail jadwal
                                </button>
                                <p class="text-[14px] leading-[1.5] font-semibold tracking-[-0.2px] text-ink">Ubah jadwal hari ${esc(jadwal.hari)}</p>
                                <div class="sm:w-[248px]">
                                    <label for="md-durasi" class="label">Slot (menit) <span class="required-star text-danger" hidden>*</span></label>
                                    <input id="md-durasi" type="number" name="durasi_slot" value="${esc(jadwal.durasi_slot)}" min="5" max="480" required class="input">
                                </div>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                    <div>
                                        <label for="md-mulai" class="label">Mulai <span class="required-star text-danger" hidden>*</span></label>
                                        <input id="md-mulai" type="time" name="jam_mulai" value="${esc(jadwal.jam_mulai)}" required class="input">
                                    </div>
                                    <div>
                                        <label for="md-selesai" class="label">Selesai <span class="required-star text-danger" hidden>*</span></label>
                                        <input id="md-selesai" type="time" name="jam_selesai" value="${esc(jadwal.jam_selesai)}" required class="input">
                                    </div>
                                    <div>
                                        <label for="md-kuota" class="label">Kuota <span class="required-star text-danger" hidden>*</span></label>
                                        <input id="md-kuota" type="number" name="kuota" value="${esc(jadwal.kuota)}" min="1" max="500" required class="input">
                                    </div>
                                </div>
                                <label class="flex cursor-pointer items-center gap-2 text-[13px] leading-[1.45] text-ink">
                                    <input type="checkbox" name="is_active" value="1" ${jadwal.is_active ? 'checked' : ''} class="h-[18px] w-[18px] rounded border-line accent-primary">
                                    Jadwal aktif
                                </label>
                                <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                                    <button type="button" data-kembali-kalender class="btn-secondary h-10 w-full px-4 sm:w-auto">Kembali ke detail jadwal</button>
                                    <button type="submit" class="btn-primary h-10 w-full px-4 sm:w-auto">Simpan perubahan</button>
                                </div>
                            </form>`);
                        return;
                    }

                    gantiIsi(`
                        <form method="POST" action="${data.store_url}" class="space-y-4">
                            <input type="hidden" name="_token" value="${esc(csrf)}">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="text-[18px] leading-[1.4] font-semibold tracking-[-0.18px] text-ink">Tambah jadwal praktik</h2>
                                ${tombolTutup}
                            </div>
                            <div>
                                <label for="md-hari" class="label">Hari <span class="required-star text-danger" hidden>*</span></label>
                                <select id="md-hari" name="hari" required class="input">
                                    ${data.hari_tersedia.map((h) => `<option value="${esc(h)}">${esc(h)}</option>`).join('')}
                                </select>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="md-mulai" class="label">Jam mulai <span class="required-star text-danger" hidden>*</span></label>
                                    <input id="md-mulai" type="time" name="jam_mulai" value="08:00" required class="input">
                                </div>
                                <div>
                                    <label for="md-selesai" class="label">Jam selesai <span class="required-star text-danger" hidden>*</span></label>
                                    <input id="md-selesai" type="time" name="jam_selesai" value="13:00" required class="input">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="md-durasi" class="label">Durasi slot (mnt) <span class="required-star text-danger" hidden>*</span></label>
                                    <input id="md-durasi" type="number" name="durasi_slot" value="15" min="5" max="480" required class="input">
                                </div>
                                <div>
                                    <label for="md-kuota" class="label">Kuota <span class="required-star text-danger" hidden>*</span></label>
                                    <input id="md-kuota" type="number" name="kuota" value="20" min="1" max="500" required class="input">
                                </div>
                            </div>
                            <label class="flex cursor-pointer items-center gap-2 text-[14px] leading-[1.5] text-ink">
                                <input type="checkbox" name="is_active" value="1" checked class="h-[18px] w-[18px] rounded border-line accent-primary">
                                Aktif
                            </label>
                            <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                                <button type="button" data-kembali-kalender class="btn-secondary h-10 w-full px-4 sm:w-auto">Batal</button>
                                <button type="submit" class="btn-primary h-10 w-full px-4 sm:w-auto">Simpan jadwal</button>
                            </div>
                        </form>`);
                };

                document.addEventListener('click', async (e) => {
                    const pemicu = e.target.closest('[data-jadwal-dokter]');
                    if (pemicu) {
                        try {
                            const res = await fetch(`${pemicu.dataset.jadwalUrl}?format=json`, { headers: { 'Accept': 'application/json' } });
                            if (!res.ok) throw new Error('gagal');
                            const data = await res.json();
                            renderKalender(data, false);
                            window.bukaModal('modal-jadwal-dokter');
                        } catch (err) {
                            alert('Detail jadwal dokter gagal dimuat. Coba lagi.');
                        }
                        return;
                    }

                    if (!modal.open) return;

                    if (e.target.id === 'tombol-tambah-hari-dokter' && dokterAktif) {
                        formJadwal('tambah', dokterAktif);
                    } else if (e.target.closest('[data-kembali-kalender]') && dokterAktif) {
                        renderKalender(dokterAktif);
                    } else if (e.target.closest('[data-ubah-jadwal]') && dokterAktif) {
                        const id = Number(e.target.closest('[data-ubah-jadwal]').dataset.ubahJadwal);
                        const j = dokterAktif.jadwal.find((x) => x.id === id);
                        if (j) formJadwal('ubah', dokterAktif, j);
                    } else if (e.target.closest('[data-hapus-jadwal]') && dokterAktif) {
                        const btn = e.target.closest('[data-hapus-jadwal]');
                        if (!confirm(`Hapus jadwal hari ${btn.dataset.hari}?`)) return;
                        const id = Number(btn.dataset.hapusJadwal);
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `${dokterAktif.update_base}/${id}`;
                        form.innerHTML = `<input type="hidden" name="_token" value="${esc(csrf)}"><input type="hidden" name="_method" value="DELETE">`;
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            })();
        </script>
    @endpush
@endsection
