@extends('layouts.app')

@section('judul', 'Pemeriksaan '.$visit->patient->nama_lengkap)
@section('crumb', 'Dokter / Pemeriksaan')

@section('isi')
    @php
        $pasien = $visit->patient;
        $primerLama = $rekamMedis?->diagnoses->firstWhere('tipe', 'primer')?->disease_id;
        $sekunderLama = $rekamMedis?->diagnoses->where('tipe', 'sekunder')->pluck('disease_id')->all() ?? [];

        $barisObat = old('obat');
        if ($barisObat === null) {
            $barisObat = $resep
                ? $resep->items->map(fn ($item) => [
                    'nama_obat' => $item->nama_obat,
                    'jumlah' => $item->jumlah,
                    'dosis' => $item->dosis,
                    'aturan_pakai' => $item->aturan_pakai,
                ])->all()
                : [];
        }
        if (count($barisObat) === 0) {
            $barisObat = [['nama_obat' => '', 'jumlah' => '', 'dosis' => '', 'aturan_pakai' => '']];
        }

        $badge = [
            'menunggu' => 'bg-amber-50 text-amber-700 border-amber-200',
            'diperiksa' => 'bg-blue-50 text-blue-700 border-blue-200',
            'farmasi' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'pembayaran' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
            'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ][$visit->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    @endphp

    <div class="space-y-6">
        {{-- Header pasien --}}
        <div class="rounded-2xl border border-line bg-surface p-5 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3.5">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary text-lg font-bold text-white">
                        {{ $visit->no_antrian ?? '#' }}
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-ink">{{ $pasien->nama_lengkap }}</h1>
                        <p class="mt-0.5 font-mono text-xs text-muted">
                            {{ $pasien->no_rm }} &bull;
                            {{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            @if ($pasien->tgl_lahir)
                                &bull; {{ $pasien->tgl_lahir->age }} tahun ({{ $pasien->tgl_lahir->locale('id')->translatedFormat('d F Y') }})
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            {{ $visit->poli?->nama ?? '-' }} &bull; {{ $visit->jam ? substr($visit->jam, 0, 5) : '-' }} WITA &bull;
                            {{ $visit->tgl_kunjungan?->locale('id')->translatedFormat('l, d F Y') }}
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px]">
                            <span class="inline-flex items-center rounded-lg border px-2 py-0.5 font-semibold capitalize {{ $badge }}">{{ $visit->status }}</span>
                            @if ($pasien->alergi)
                                <span class="inline-flex items-center rounded-lg border border-red-200 bg-red-50 px-2 py-0.5 font-semibold text-red-700">Alergi: {{ $pasien->alergi }}</span>
                            @endif
                            @if ($pasien->golongan_darah && $pasien->golongan_darah !== '-')
                                <span class="inline-flex items-center rounded-lg border border-line bg-canvas px-2 py-0.5 font-semibold text-muted">Gol. darah {{ $pasien->golongan_darah }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('dokter.pasien.index') }}"
                       class="inline-flex h-9 items-center rounded-xl border border-line bg-surface px-3.5 text-xs font-semibold text-muted hover:text-ink no-underline">
                        Kembali
                    </a>
                    @if ($visit->status === 'menunggu')
                        <form method="POST" action="{{ route('dokter.kunjungan.mulai', $visit) }}">
                            @csrf
                            <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-primary px-3.5 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs">
                                Mulai periksa
                            </button>
                        </form>
                    @endif
                    @if ($bolehDiperiksa)
                        <button type="submit" form="form-pemeriksaan"
                                class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-primary px-3.5 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            Simpan
                        </button>
                    @endif
                </div>
            </div>

            @if ($visit->keluhan_awal)
                <p class="mt-4 rounded-xl border border-line-soft bg-slate-50/70 px-3.5 py-2.5 text-xs text-muted">
                    <span class="font-semibold text-ink">Keluhan saat booking:</span> {{ $visit->keluhan_awal }}
                </p>
            @endif

            @if (! $bolehDiperiksa)
                <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800">
                    Pemeriksaan kunjungan ini sudah disimpan ({{ $visit->status }}), jadi rekam medis hanya bisa dibaca.
                </p>
            @endif
        </div>

        <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
            {{-- Form pemeriksaan --}}
            <form method="POST" action="{{ route('dokter.kunjungan.simpan', $visit) }}"
                  class="space-y-5" id="form-pemeriksaan">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-700">
                        <p class="mb-1 font-semibold">Ada {{ $errors->count() }} isian yang perlu diperbaiki:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $pesan)
                                <li>{{ $pesan }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- SOAP --}}
                <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-xs" @disabled(! $bolehDiperiksa)>
                    <legend class="sr-only">Catatan SOAP</legend>
                    <h2 class="text-base font-bold tracking-tight text-ink">Catatan SOAP</h2>

                    <div class="mt-3 space-y-4">
                        @foreach ([
                            ['subjective', 'S — Subjektif', 'Keluhan yang disampaikan pasien, riwayat singkat penyakit.', true],
                            ['objective', 'O — Objektif', 'Temuan pemeriksaan fisik di luar tanda vital.', false],
                            ['assessment', 'A — Assessment', 'Diagnosis kerja / penilaian dokter.', true],
                            ['plan', 'P — Plan', 'Rencana tindakan, edukasi, kontrol ulang.', false],
                        ] as [$nama, $label, $petunjuk, $wajib])
                            <div>
                                <label for="{{ $nama }}" class="mb-1 block text-xs font-semibold text-ink">
                                    {{ $label }} @if ($wajib)<span class="text-red-500">*</span>@endif
                                </label>
                                <textarea id="{{ $nama }}" name="{{ $nama }}" rows="3"
                                          class="w-full rounded-xl border bg-canvas p-2.5 text-xs text-ink focus:border-primary focus:outline-none {{ $errors->has($nama) ? 'border-red-400' : 'border-line' }}"
                                          placeholder="{{ $petunjuk }}">{{ old($nama, $rekamMedis?->{$nama}) }}</textarea>
                                @error($nama)
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Tanda vital --}}
                <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-xs" @disabled(! $bolehDiperiksa)>
                    <legend class="sr-only">Tanda vital</legend>
                    <h2 class="text-base font-bold tracking-tight text-ink">Tanda vital</h2>
                    <div class="mt-3 grid grid-cols-2 gap-3.5 sm:grid-cols-3">
                        @foreach ([
                            ['tekanan_darah', 'Tekanan darah', '120/80', 'mmHg', 'text'],
                            ['suhu', 'Suhu', '36.5', '°C', 'number'],
                            ['nadi', 'Nadi', '80', 'x/menit', 'number'],
                            ['napas', 'Napas', '18', 'x/menit', 'number'],
                            ['berat_badan', 'Berat badan', '60', 'kg', 'number'],
                            ['tinggi_badan', 'Tinggi badan', '165', 'cm', 'number'],
                        ] as [$nama, $label, $contoh, $satuan, $tipe])
                            <div>
                                <label for="{{ $nama }}" class="mb-1 block text-xs font-semibold text-ink">{{ $label }}</label>
                                <div class="relative">
                                    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}"
                                           @if ($tipe === 'number') step="any" inputmode="decimal" @endif
                                           value="{{ old($nama, $rekamMedis?->{$nama}) }}" placeholder="{{ $contoh }}"
                                           class="h-9 w-full rounded-xl border bg-canvas pl-2.5 pr-14 text-xs text-ink focus:border-primary focus:outline-none {{ $errors->has($nama) ? 'border-red-400' : 'border-line' }}">
                                    <span class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[11px] text-faint">{{ $satuan }}</span>
                                </div>
                                @error($nama)
                                    <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Diagnosis ICD-10 --}}
                <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-xs" @disabled(! $bolehDiperiksa)>
                    <legend class="sr-only">Diagnosis (ICD-10)</legend>
                    <h2 class="text-base font-bold tracking-tight text-ink">Diagnosis (ICD-10)</h2>
                    <p class="mt-1 text-[11px] text-faint">
                        Assessment di atas adalah catatan bebas dokter; kode di sini dipakai untuk rekap medis.
                    </p>

                    <div class="mt-3 space-y-4">
                        <div>
                            <label for="diagnosa_primer" class="mb-1 block text-xs font-semibold text-ink">Diagnosis primer</label>
                            <select id="diagnosa_primer" name="diagnosa_primer"
                                    class="h-9 w-full rounded-xl border bg-canvas px-2.5 text-xs text-ink focus:border-primary focus:outline-none {{ $errors->has('diagnosa_primer') ? 'border-red-400' : 'border-line' }}">
                                <option value="">— Belum ditentukan —</option>
                                @foreach ($daftarPenyakit as $penyakit)
                                    <option value="{{ $penyakit->id }}" @selected((string) old('diagnosa_primer', $primerLama) === (string) $penyakit->id)>
                                        {{ $penyakit->kode_icd10 }} — {{ $penyakit->nama }}
                                    </option>
                                @endforeach
                            </select>
                            @error('diagnosa_primer')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <span class="mb-1 block text-xs font-semibold text-ink">Diagnosis sekunder (boleh lebih dari satu)</span>
                            <div class="max-h-40 overflow-y-auto rounded-xl border border-line bg-canvas p-2">
                                @forelse ($daftarPenyakit as $penyakit)
                                    <label class="flex items-center gap-2 rounded-lg px-1.5 py-1 text-xs text-ink hover:bg-slate-50">
                                        <input type="checkbox" name="diagnosa_sekunder[]" value="{{ $penyakit->id }}"
                                               @checked(in_array($penyakit->id, old('diagnosa_sekunder', $sekunderLama)))>
                                        <span class="font-mono text-[11px] text-muted">{{ $penyakit->kode_icd10 }}</span>
                                        <span>{{ $penyakit->nama }}</span>
                                    </label>
                                @empty
                                    <p class="px-1 py-3 text-xs text-faint">Data ICD-10 belum diisi. Jalankan seeder data master.</p>
                                @endforelse
                            </div>
                            @error('diagnosa_sekunder')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                {{-- Resep elektronik --}}
                <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-xs" @disabled(! $bolehDiperiksa)>
                    <legend class="sr-only">Resep elektronik</legend>
                    <h2 class="text-base font-bold tracking-tight text-ink">Resep elektronik</h2>
                    <p class="mt-1 text-[11px] text-faint">
                        Ditulis bebas: nama obat, jumlah, dosis, aturan pakai. Kosongkan kalau pasien tidak perlu obat —
                        kunjungan langsung masuk tahap pembayaran.
                    </p>

                    <div class="mt-3 space-y-2.5" id="daftar-obat">
                        @foreach ($barisObat as $i => $baris)
                            <div class="grid grid-cols-12 items-start gap-2 rounded-xl border border-line-soft bg-canvas p-2.5 obat-baris">
                                <div class="col-span-12 sm:col-span-4">
                                    <input name="obat[{{ $i }}][nama_obat]" value="{{ $baris['nama_obat'] ?? '' }}"
                                           placeholder="Nama obat" class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
                                    @error("obat.{$i}.nama_obat")
                                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="col-span-4 sm:col-span-2">
                                    <input name="obat[{{ $i }}][jumlah]" value="{{ $baris['jumlah'] ?? '' }}" type="number" min="1"
                                           placeholder="Jumlah" class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
                                    @error("obat.{$i}.jumlah")
                                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="col-span-8 sm:col-span-2">
                                    <input name="obat[{{ $i }}][dosis]" value="{{ $baris['dosis'] ?? '' }}"
                                           placeholder="Dosis (500 mg)" class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
                                </div>
                                <div class="col-span-10 sm:col-span-3">
                                    <input name="obat[{{ $i }}][aturan_pakai]" value="{{ $baris['aturan_pakai'] ?? '' }}"
                                           placeholder="Aturan pakai (3x1)" class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
                                </div>
                                <div class="col-span-2 sm:col-span-1 text-right">
                                    <button type="button" class="btn-hapus-obat inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line text-muted hover:border-red-300 hover:bg-red-50 hover:text-red-600" title="Hapus baris">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="btn-tambah-obat"
                            class="mt-2.5 inline-flex h-8 items-center gap-1.5 rounded-lg border border-dashed border-line px-2.5 text-[11.5px] font-semibold text-muted hover:border-primary hover:text-primary">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah obat
                    </button>

                    <div class="mt-3">
                        <label for="catatan_resep" class="mb-1 block text-xs font-semibold text-ink">Catatan resep (opsional)</label>
                        <input id="catatan_resep" name="catatan_resep" value="{{ old('catatan_resep', $resep?->catatan) }}"
                               placeholder="cth. habiskan antibiotik, kontrol 5 hari"
                               class="h-9 w-full rounded-xl border border-line bg-canvas px-2.5 text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                </fieldset>

                @if ($bolehDiperiksa)
                    <div class="flex items-center justify-end gap-2.5">
                        <a href="{{ route('dokter.pasien.index') }}"
                           class="inline-flex h-10 items-center rounded-xl border border-line bg-surface px-4 text-xs font-semibold text-muted hover:text-ink no-underline">
                            Batal
                        </a>
                        <button type="submit"
                                class="inline-flex h-10 items-center gap-2 rounded-xl bg-primary px-5 text-xs font-semibold text-white hover:bg-primary-hover shadow-xs">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            Simpan pemeriksaan
                        </button>
                    </div>
                @endif
            </form>

            {{-- Sidebar: riwayat & info --}}
            <aside class="space-y-4">
                <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
                    <h2 class="text-sm font-bold text-ink">Riwayat pemeriksaan</h2>
                    <p class="mt-0.5 text-[11px] text-faint">Kunjungan terakhir pasien ini (maksimal 5).</p>

                    <div class="mt-3 space-y-3">
                        @forelse ($riwayat as $lampau)
                            <div class="rounded-xl border border-line-soft bg-canvas p-3">
                                <p class="text-[11px] font-semibold text-ink">
                                    {{ $lampau->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }} &bull;
                                    {{ $lampau->doctor?->user?->name }}
                                </p>
                                @if ($lampau->medicalRecord?->assessment)
                                    <p class="mt-1 text-[11.5px] text-muted">{{ \Illuminate\Support\Str::limit($lampau->medicalRecord->assessment, 90) }}</p>
                                @endif
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    @foreach ($lampau->medicalRecord?->diagnoses ?? [] as $diagnosis)
                                        <span title="{{ $diagnosis->disease?->nama }}" class="rounded-md bg-primary-soft px-1.5 py-0.5 font-mono text-[10px] font-semibold text-primary">
                                            {{ $diagnosis->disease?->kode_icd10 }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="rounded-xl border border-dashed border-line px-3 py-4 text-center text-[11px] text-faint">
                                Belum ada riwayat pemeriksaan sebelumnya.
                            </p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
                    <h2 class="text-sm font-bold text-ink">Kontak pasien</h2>
                    <dl class="mt-2 space-y-1.5 text-[11.5px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted">No. WhatsApp</dt>
                            <dd class="font-mono text-ink">{{ $pasien->no_wa ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted">Alamat</dt>
                            <dd class="max-w-[170px] text-right text-ink">{{ \Illuminate\Support\Str::limit($pasien->alamat ?: '-', 60) }}</dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const daftar = document.getElementById('daftar-obat');
    const tombolTambah = document.getElementById('btn-tambah-obat');
    let urutan = {{ count($barisObat) }};

    function barisBaru(index) {
        const bungkus = document.createElement('div');
        bungkus.className = 'grid grid-cols-12 items-start gap-2 rounded-xl border border-line-soft bg-canvas p-2.5 obat-baris';
        bungkus.innerHTML = `
            <div class="col-span-12 sm:col-span-4">
                <input name="obat[${index}][nama_obat]" placeholder="Nama obat"
                       class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
            </div>
            <div class="col-span-4 sm:col-span-2">
                <input name="obat[${index}][jumlah]" type="number" min="1" placeholder="Jumlah"
                       class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
            </div>
            <div class="col-span-8 sm:col-span-2">
                <input name="obat[${index}][dosis]" placeholder="Dosis (500 mg)"
                       class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
            </div>
            <div class="col-span-10 sm:col-span-3">
                <input name="obat[${index}][aturan_pakai]" placeholder="Aturan pakai (3x1)"
                                           class="h-8 w-full rounded-lg border border-line bg-surface px-2 text-xs text-ink focus:border-primary focus:outline-none">
            </div>
            <div class="col-span-2 sm:col-span-1 text-right">
                <button type="button" class="btn-hapus-obat inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line text-muted hover:border-red-300 hover:bg-red-50 hover:text-red-600" title="Hapus baris">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>`;
        return bungkus;
    }

    tombolTambah?.addEventListener('click', function () {
        daftar.appendChild(barisBaru(urutan++));
    });

    daftar?.addEventListener('click', function (event) {
        const tombol = event.target.closest('.btn-hapus-obat');
        if (!tombol) return;

        const semuaBaris = daftar.querySelectorAll('.obat-baris');
        if (semuaBaris.length === 1) {
            // Sisakan satu baris kosong supaya form tidak kehilangan bentuknya.
            tombol.closest('.obat-baris').querySelectorAll('input').forEach(input => input.value = '');
            return;
        }

        tombol.closest('.obat-baris').remove();
    });
});
</script>
@endpush
