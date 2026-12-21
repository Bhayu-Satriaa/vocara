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
                <button type="button" data-buka-modal="modal-tambah-jadwal" class="btn-primary">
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
            <div class="grid min-w-[1080px] grid-cols-7 gap-2.5">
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
                            <div class="flex min-h-[340px] items-center justify-center rounded-[10px] bg-slate-100">
                                <span class="text-[12.5px] font-medium text-faint">Tutup</span>
                            </div>
                        @else
                            <div class="space-y-2">
                                @forelse ($daftar as $j)
                                    @php [$box, $teks, $_] = $warnaPoli($j->doctor?->poli?->nama); @endphp
                                    <a href="{{ route('admin.jadwal-dokter.show', $j->doctor) }}"
                                       title="Atur jadwal {{ $j->doctor->user->name ?? '-' }}"
                                       class="block rounded-[10px] border p-2.5 no-underline transition hover:shadow-sm {{ $box }}">
                                        <p class="text-[11.5px] font-semibold {{ $teks }}">
                                            {{ str_replace(':', '.', substr((string) $j->jam_mulai, 0, 5)) }}–{{ str_replace(':', '.', substr((string) $j->jam_selesai, 0, 5)) }}
                                        </p>
                                        <p class="mt-0.5 truncate text-[12.5px] font-semibold text-ink">{{ $j->doctor->user->name ?? '-' }}</p>
                                        <p class="text-[11.5px] text-muted">Kuota {{ $j->kuota }}</p>
                                        <span class="sr-only">Atur jadwal {{ $j->doctor->user->name ?? '-' }}</span>
                                    </a>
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
            <div class="mb-4 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xl leading-none font-semibold text-primary">+</span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Tambah jadwal praktik</h2>
                    <p class="text-[13px] leading-[1.45] text-muted" id="sub-jadwal">Pilih dokter, hari, dan jam praktik.</p>
                </div>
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
                        <label for="j-dokter" class="label">Dokter <span class="text-danger">*</span></label>
                        <select id="j-dokter" name="dokter_id" required class="input">
                            <option value="">Pilih dokter</option>
                            @foreach ($dokterUntukModal as $d)
                                <option value="{{ $d['id'] }}">{{ $d['nama'] }} · {{ $d['poli'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="j-hari" class="label">Hari <span class="text-danger">*</span></label>
                            <select id="j-hari" name="hari" required class="input">
                                <option value="">Pilih dokter dulu</option>
                            </select>
                        </div>
                        <div>
                            <label for="j-durasi" class="label">Slot (menit) <span class="text-danger">*</span></label>
                            <input id="j-durasi" type="number" name="durasi_slot" value="30" min="5" max="480" required class="input">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="j-mulai" class="label">Mulai <span class="text-danger">*</span></label>
                            <input id="j-mulai" type="time" name="jam_mulai" value="08:00" required class="input">
                        </div>
                        <div>
                            <label for="j-selesai" class="label">Selesai <span class="text-danger">*</span></label>
                            <input id="j-selesai" type="time" name="jam_selesai" value="12:00" required class="input">
                        </div>
                        <div>
                            <label for="j-kuota" class="label">Kuota <span class="text-danger">*</span></label>
                            <input id="j-kuota" type="number" name="kuota" value="20" min="1" max="500" required class="input">
                        </div>
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink">
                        <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-line accent-primary">
                        Jadwal aktif
                    </label>
                    <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:justify-end">
                        <button type="button" data-tutup-modal="modal-tambah-jadwal" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                        <button type="submit" class="btn-primary btn-lg sm:w-auto">Simpan jadwal</button>
                    </div>
                </form>
            @endif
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
                    document.getElementById('sub-jadwal').textContent = pilihan
                        ? `${pilihan.nama} · ${pilihan.poli}`
                        : 'Pilih dokter, hari, dan jam praktik.';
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
        </script>
    @endpush
@endsection
