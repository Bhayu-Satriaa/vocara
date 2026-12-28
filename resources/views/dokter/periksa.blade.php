@extends('layouts.app')

@section('judul', 'Pemeriksaan Pasien — ' . $visit->patient->nama_lengkap)
@section('crumb', 'Pemeriksaan dokter')

@section('isi')
    @php
        $pasien = $visit->patient;
        $rekam = $visit->medicalRecord;
        $resep = $visit->prescription;

        $statusClasses = [
            'diperiksa' => 'border-blue-200 bg-blue-50 text-blue-700',
            'farmasi' => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            'pembayaran' => 'border-cyan-200 bg-cyan-50 text-cyan-700',
            'selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        ];
        $badgeClass = $statusClasses[$visit->status] ?? 'border-slate-200 bg-slate-100 text-slate-700';

        $diagnosisAwal = old('diagnosis');
        if ($diagnosisAwal === null) {
            $diagnosisAwal = $rekam
                ? $rekam->diagnoses->map(fn ($d) => ['disease_id' => $d->disease_id, 'tipe' => $d->tipe])->values()->all()
                : [['disease_id' => '', 'tipe' => 'primer']];
        }
        if (empty($diagnosisAwal)) {
            $diagnosisAwal = [['disease_id' => '', 'tipe' => 'primer']];
        }

        $resepAwal = old('resep_items');
        if ($resepAwal === null) {
            $resepAwal = $resep
                ? $resep->items->map(fn ($i) => [
                    'nama_obat' => $i->nama_obat,
                    'jumlah' => $i->jumlah,
                    'dosis' => $i->dosis,
                    'aturan_pakai' => $i->aturan_pakai,
                ])->values()->all()
                : [];
        }
    @endphp

    <div class="space-y-6">
        {{-- Header Kunjungan --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="page-title">Pemeriksaan Pasien</h1>
                <p class="page-sub">
                    #{{ $visit->no_antrian ?? '-' }} · {{ $pasien->nama_lengkap }} · {{ $pasien->no_rm ?? 'RM belum terbit' }} · {{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}@if ($pasien->tgl_lahir) · {{ $pasien->tgl_lahir->age }} thn @endif · {{ $visit->poli?->nama ?? 'Poli' }}
                </p>
            </div>
        </div>

        @if ($hanyaBaca)
            <div class="rounded-[14px] border border-line bg-slate-50 px-4 py-3 text-[13px] text-muted">
                Pemeriksaan kunjungan ini telah selesai (<span class="font-semibold capitalize">{{ $visit->status }}</span>). Data di bawah ditampilkan dalam mode baca saja.
            </div>
        @endif

        @if ($errors->any())
            <div class="hidden">
                <p class="font-semibold">Periksa kembali data pemeriksaan:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
            {{-- Kolom Kiri: Konteks Pasien, Ringkasan Keluhan Awal, & Riwayat Rekam Medis --}}
            <aside class="space-y-5">
                @php
                    $jalur = match ((string) $visit->sumber) {
                        'online' => 'Online',
                        'walk_in', 'walkin', 'walk-in', 'datang_langsung' => 'Walk-in',
                        default => ucfirst(str_replace('_', '-', (string) $visit->sumber)),
                    };
                    [$pillStatus, $labelStatus] = match ($visit->status) {
                        'menunggu' => ['pill-amber', 'Menunggu'],
                        'diperiksa' => ['pill-primary', 'Diperiksa'],
                        'farmasi' => ['pill-indigo', 'Farmasi'],
                        'pembayaran' => ['pill-indigo', 'Pembayaran'],
                        'selesai' => ['pill-green', 'Selesai'],
                        default => ['pill-neutral', ucfirst((string) $visit->status)],
                    };
                @endphp
                <section class="card p-5">
                    <h2 class="text-[15px] font-semibold tracking-tight text-ink">Informasi kunjungan</h2>
                    <dl class="mt-3 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-2">
                            <dt class="text-muted">Tanggal</dt>
                            <dd class="text-[12.5px] font-medium text-ink">{{ $visit->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') }} · {{ $visit->jam ? substr($visit->jam, 0, 5) : '-' }} WITA</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-2">
                            <dt class="text-muted">No. antrean</dt>
                            <dd class="font-mono text-[13px] font-bold text-ink">#{{ $visit->no_antrian ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-2">
                            <dt class="text-muted">Jalur</dt>
                            <dd class="text-[12.5px] font-medium text-ink">{{ $jalur }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-2">
                            <dt class="text-muted">Status</dt>
                            <dd><span class="{{ $pillStatus }}">{{ $labelStatus }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-line-soft pb-2">
                            <dt class="text-muted">Identitas</dt>
                            <dd><span class="{{ $pasien->sudahTerverifikasi() ? 'pill-green' : 'pill-amber' }}">{{ $pasien->sudahTerverifikasi() ? 'Terverifikasi' : 'Belum verifikasi' }}</span></dd>
                        </div>
                        <div>
                            <dt class="text-muted">Keluhan awal</dt>
                            <dd class="mt-1 text-[13px] leading-[1.45] text-ink">{{ $visit->keluhan_awal ?: 'Tidak ada catatan keluhan awal.' }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($pasien->alergi)
                    <div class="rounded-[14px] border border-amber-soft bg-amber-soft px-4 py-3 text-[12.5px] leading-[1.45] text-amber-ink">
                        <p class="font-semibold">Perhatian alergi pasien</p>
                        <p class="mt-0.5">{{ $pasien->alergi }}</p>
                    </div>
                @endif

                @if ($visit->keluhan_awal)
                    <section class="rounded-[14px] border border-indigo-200/80 bg-indigo-50/40 p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <h2 class="text-[15px] font-semibold tracking-tight text-ink">Keluhan awal pasien</h2>
                        <p class="mt-2.5 text-xs leading-relaxed text-ink">
                            {{ $visit->keluhan_awal }}
                        </p>
                        <p class="mt-3 rounded-lg border border-dashed border-indigo-200 bg-white/80 px-3 py-2 text-[11px] text-muted">
                            Keluhan awal dari pasien (chatbot/booking), bukan diagnosis; keputusan medis tetap di tangan dokter.
                        </p>
                    </section>
                @endif

                <section class="card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-[15px] font-semibold tracking-tight text-ink">Riwayat terakhir</h2>
                        <span class="rounded-[6px] bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-muted">
                            {{ $riwayatMedis->count() }} kunjungan
                        </span>
                    </div>

                    @if ($riwayatMedis->isEmpty())
                        <p class="mt-3 rounded-[10px] border border-dashed border-line bg-slate-50 px-3 py-4 text-center text-xs text-faint">
                            Pasien belum memiliki riwayat rekam medis sebelumnya.
                        </p>
                    @else
                        <div class="mt-3.5 space-y-3">
                            @foreach ($riwayatMedis as $riwayat)
                                @php $mr = $riwayat->medicalRecord; @endphp
                                <details class="group rounded-xl border border-line-soft bg-canvas/60 p-3 text-xs">
                                    <summary class="cursor-pointer list-none">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-ink">
                                                {{ $riwayat->tgl_kunjungan?->format('d/m/Y') }}
                                            </span>
                                            <span class="text-[11px] text-muted">{{ $riwayat->poli?->nama }}</span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-faint">
                                            {{ $riwayat->doctor?->user?->name ?? 'Dokter' }}
                                        </p>
                                        @if ($mr->diagnoses->isNotEmpty())
                                            <p class="mt-1.5 font-medium text-primary">
                                                {{ $mr->diagnoses->map(fn ($d) => $d->disease?->kode_icd10 . ' ' . $d->disease?->nama)->implode(', ') }}
                                            </p>
                                        @endif
                                    </summary>

                                    <div class="mt-2.5 space-y-1.5 border-t border-line-soft pt-2.5 text-[11.5px] text-muted">
                                        @if ($mr->subjective)
                                            <p><strong class="text-ink">S:</strong> {{ $mr->subjective }}</p>
                                        @endif
                                        @if ($mr->objective)
                                            <p><strong class="text-ink">O:</strong> {{ $mr->objective }}</p>
                                        @endif
                                        @if ($mr->assessment)
                                            <p><strong class="text-ink">A:</strong> {{ $mr->assessment }}</p>
                                        @endif
                                        @if ($mr->plan)
                                            <p><strong class="text-ink">P:</strong> {{ $mr->plan }}</p>
                                        @endif
                                        @if ($mr->tekanan_darah || $mr->suhu || $mr->nadi)
                                            <p class="font-mono text-[11px]">
                                                TD: {{ $mr->tekanan_darah ?: '-' }} | Suhu: {{ $mr->suhu ?: '-' }}°C | Nadi: {{ $mr->nadi ?: '-' }}
                                            </p>
                                        @endif
                                        @if ($riwayat->prescription && $riwayat->prescription->items->isNotEmpty())
                                            <div class="pt-1">
                                                <p class="font-semibold text-ink">Resep:</p>
                                                <ul class="list-disc pl-4">
                                                    @foreach ($riwayat->prescription->items as $obat)
                                                        <li>
                                                            {{ $obat->nama_obat ?? $obat->medicine?->nama }}
                                                            @if ($obat->dosis) ({{ $obat->dosis }}) @endif
                                                            @if ($obat->aturan_pakai) &mdash; {{ $obat->aturan_pakai }} @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>

            {{-- Kolom Kanan: Form Tanda Vital, SOAP, Diagnosis ICD-10, & Resep Teks Bebas --}}
            <form id="form-pemeriksaan" method="POST" action="{{ route('dokter.kunjungan.simpan', $visit) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="diinput_via_suara" value="{{ old('diinput_via_suara', $rekam?->diinput_via_suara ? '1' : '0') }}">

                {{-- 1. Tanda Vital --}}
                <section class="card p-5 lg:p-6">
                    <h2 class="text-[17px] font-semibold tracking-tight text-ink">Tanda Vital</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Catat hasil pengukuran fisik dasar pasien saat pemeriksaan.</p>

                    <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                        <div>
                            <label for="tekanan_darah" class="block text-xs font-semibold text-ink">Tekanan Darah (mmHg)</label>
                            <input id="tekanan_darah" type="text" name="tekanan_darah"
                                   value="{{ old('tekanan_darah', $rekam?->tekanan_darah) }}"
                                   placeholder="120/80" maxlength="10" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('tekanan_darah')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="suhu" class="block text-xs font-semibold text-ink">Suhu Tubuh (°C)</label>
                            <input id="suhu" type="number" step="0.1" name="suhu"
                                   value="{{ old('suhu', $rekam?->suhu) }}"
                                   placeholder="36.5" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('suhu')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nadi" class="block text-xs font-semibold text-ink">Nadi (x/menit)</label>
                            <input id="nadi" type="number" name="nadi"
                                   value="{{ old('nadi', $rekam?->nadi) }}"
                                   placeholder="80" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('nadi')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="napas" class="block text-xs font-semibold text-ink">Laju Napas (x/menit)</label>
                            <input id="napas" type="number" name="napas"
                                   value="{{ old('napas', $rekam?->napas) }}"
                                   placeholder="20" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('napas')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="berat_badan" class="block text-xs font-semibold text-ink">Berat Badan (kg)</label>
                            <input id="berat_badan" type="number" step="0.01" name="berat_badan"
                                   value="{{ old('berat_badan', $rekam?->berat_badan) }}"
                                   placeholder="60.0" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('berat_badan')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tinggi_badan" class="block text-xs font-semibold text-ink">Tinggi Badan (cm)</label>
                            <input id="tinggi_badan" type="number" step="0.01" name="tinggi_badan"
                                   value="{{ old('tinggi_badan', $rekam?->tinggi_badan) }}"
                                   placeholder="165.0" @disabled($hanyaBaca)
                                   class="mt-1.5 h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                            @error('tinggi_badan')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-5 border-t border-line-soft pt-5">
                    <h2 class="text-[17px] font-semibold tracking-tight text-ink">Catatan Pemeriksaan (SOAP)</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Subjective dan Assessment wajib diisi saat menyelesaikan pemeriksaan.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="subjective" class="block text-xs font-semibold text-ink">
                                Subjective (Keluhan Utama &amp; Anamnesis) <span class="required-star text-danger" hidden>*</span>
                            </label>
                            <textarea id="subjective" name="subjective" rows="3" @disabled($hanyaBaca)
                                      placeholder="Keluhan pasien, durasi gejala, riwayat penyakit terkait..."
                                      class="mt-1.5 w-full rounded-[10px] border border-line bg-surface p-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">{{ old('subjective', $rekam?->subjective) }}</textarea>
                            @error('subjective')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="objective" class="block text-xs font-semibold text-ink">
                                Objective (Temuan Pemeriksaan Fisik)
                            </label>
                            <textarea id="objective" name="objective" rows="3" @disabled($hanyaBaca)
                                      placeholder="Hasil pemeriksaan fisik oleh dokter..."
                                      class="mt-1.5 w-full rounded-[10px] border border-line bg-surface p-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">{{ old('objective', $rekam?->objective) }}</textarea>
                            @error('objective')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="assessment" class="block text-xs font-semibold text-ink">
                                Assessment (Penilaian Klinis) <span class="required-star text-danger" hidden>*</span>
                            </label>
                            <textarea id="assessment" name="assessment" rows="3" @disabled($hanyaBaca)
                                      placeholder="Ringkasan kesimpulan klinis / diagnosis kerja..."
                                      class="mt-1.5 w-full rounded-[10px] border border-line bg-surface p-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">{{ old('assessment', $rekam?->assessment) }}</textarea>
                            @error('assessment')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="plan" class="block text-xs font-semibold text-ink">
                                Plan (Rencana Terapi &amp; Edukasi)
                            </label>
                            <textarea id="plan" name="plan" rows="3" @disabled($hanyaBaca)
                                      placeholder="Rencana terapi, tindakan, edukasi pasien, kontrol ulang..."
                                      class="mt-1.5 w-full rounded-[10px] border border-line bg-surface p-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">{{ old('plan', $rekam?->plan) }}</textarea>
                            @error('plan')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    </div>
                </section>

                {{-- 3. Diagnosis ICD-10 --}}
                <section class="card p-5 lg:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[17px] font-semibold tracking-tight text-ink">Diagnosis ICD-10 <span class="required-star text-danger" hidden>*</span></h2>
                            <p class="mt-0.5 text-[13px] text-muted">Pilih diagnosis dari daftar kode ICD-10 yang tersedia di klinik.</p>
                        </div>
                        @unless ($hanyaBaca)
                            <button type="button" id="tambah-diagnosis"
                                    class="inline-flex h-8 items-center gap-1 rounded-[9px] border border-line bg-surface px-3 text-xs font-semibold text-ink hover:bg-slate-50">
                                + Tambah Diagnosis
                            </button>
                        @endunless
                    </div>

                    @unless ($hanyaBaca)
                        <div class="mt-4">
                            <input type="text" id="filter-icd10"
                                   placeholder="Filter cepat kode atau nama penyakit ICD-10 (mis. J06, Demam, Hipertensi)..."
                                   class="h-9 w-full rounded-[10px] border border-line bg-canvas px-3 text-xs text-ink placeholder:text-faint focus:border-primary focus:outline-none">
                        </div>
                    @endunless

                    <div id="daftar-diagnosis" class="mt-4 space-y-2.5">
                        @foreach ($diagnosisAwal as $index => $diag)
                            @php
                                $manual = ($diag['disease_id'] ?? '') === '__manual__'
                                    || (empty($diag['disease_id']) && filled($diag['kode_manual'] ?? null));
                            @endphp
                            <div class="baris-diagnosis grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1fr)_140px_auto]">
                                <select name="diagnosis[{{ $index }}][disease_id]" @disabled($hanyaBaca)
                                        class="select-icd10 h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <option value="">-- Pilih diagnosis ICD-10 --</option>
                                    @foreach ($daftarPenyakit as $penyakit)
                                        <option value="{{ $penyakit->id }}"
                                                data-cari="{{ strtolower($penyakit->kode_icd10 . ' ' . $penyakit->nama) }}"
                                                @selected((string) ($diag['disease_id'] ?? '') === (string) $penyakit->id)>
                                            {{ $penyakit->kode_icd10 }} &mdash; {{ $penyakit->nama }}
                                        </option>
                                    @endforeach
                                    <option value="__manual__" @selected($manual)>
                                        Ketik manual (tidak ada di daftar)
                                    </option>
                                </select>

                                <select name="diagnosis[{{ $index }}][tipe]" @disabled($hanyaBaca)
                                        class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <option value="primer" @selected(($diag['tipe'] ?? 'primer') === 'primer')>Primer</option>
                                    <option value="sekunder" @selected(($diag['tipe'] ?? '') === 'sekunder')>Sekunder</option>
                                </select>

                                @unless ($hanyaBaca)
                                    <button type="button" class="hapus-baris inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-line bg-surface text-muted transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-700" title="Hapus diagnosis" aria-label="Hapus diagnosis">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    </button>
                                @endunless

                                <div class="manual-diagnosis {{ $manual ? '' : 'hidden' }} grid grid-cols-1 gap-2.5 sm:col-span-3 sm:grid-cols-[140px_minmax(0,1fr)]">
                                    <input type="text" name="diagnosis[{{ $index }}][kode_manual]" value="{{ $diag['kode_manual'] ?? '' }}"
                                           maxlength="10" placeholder="Kode ICD-10 (mis. J06.9)" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm uppercase text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <input type="text" name="diagnosis[{{ $index }}][nama_manual]" value="{{ $diag['nama_manual'] ?? '' }}"
                                           maxlength="200" placeholder="Nama diagnosis (mis. Infeksi saluran pernapasan akut)" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <p class="text-[11px] text-muted sm:col-span-2">
                                        Dipakai bila diagnosis tidak ada di daftar. Kode &amp; nama disimpan ke data induk ICD-10 klinik sehingga bisa dipilih lagi lain kali.
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @error('diagnosis')
                        <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    <div class="mt-5 border-t border-line-soft pt-5">
                    {{-- 4. Resep Obat Teks Bebas --}}
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[17px] font-semibold tracking-tight text-ink">Resep Obat Elektronik (Teks Bebas)</h2>
                            <p class="mt-0.5 text-[13px] text-muted">
                                Jika diisi minimal 1 obat, kunjungan otomatis berlanjut ke tahap <span class="font-medium text-ink">farmasi</span>. Kosongkan seluruh baris obat bila tanpa resep.
                            </p>
                        </div>
                        @unless ($hanyaBaca)
                            <button type="button" id="tambah-obat"
                                    class="inline-flex h-8 items-center gap-1 rounded-[9px] border border-line bg-surface px-3 text-xs font-semibold text-ink hover:bg-slate-50">
                                + Tambah Obat
                            </button>
                        @endunless
                    </div>

                    <div id="daftar-resep" class="mt-4 space-y-3">
                        @forelse ($resepAwal as $index => $item)
                            <div class="baris-resep rounded-xl border border-line-soft bg-canvas/50 p-3">
                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,2fr)_90px_minmax(0,1fr)_minmax(0,1.5fr)_auto]">
                                    <input type="text" name="resep_items[{{ $index }}][nama_obat]"
                                           value="{{ $item['nama_obat'] ?? '' }}"
                                           placeholder="Nama obat (mis. Paracetamol 500 mg)" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <input type="number" min="1" name="resep_items[{{ $index }}][jumlah]"
                                           value="{{ $item['jumlah'] ?? '' }}"
                                           placeholder="Jml" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <input type="text" name="resep_items[{{ $index }}][dosis]"
                                           value="{{ $item['dosis'] ?? '' }}"
                                           placeholder="Dosis (mis. 500 mg)" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    <input type="text" name="resep_items[{{ $index }}][aturan_pakai]"
                                           value="{{ $item['aturan_pakai'] ?? '' }}"
                                           placeholder="Aturan pakai (mis. 3x1 sesudah makan)" @disabled($hanyaBaca)
                                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">
                                    @unless ($hanyaBaca)
                                        <button type="button" class="hapus-baris inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-line bg-surface text-muted transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-700" title="Hapus obat" aria-label="Hapus obat">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                        </button>
                                    @endunless
                                </div>
                            </div>
                        @empty
                            @if ($hanyaBaca)
                                <p class="rounded-[10px] border border-dashed border-line bg-slate-50 px-3 py-4 text-center text-xs text-faint">
                                    Tidak ada resep obat pada kunjungan ini.
                                </p>
                            @endif
                        @endforelse
                    </div>

                    <div class="mt-4">
                        <label for="catatan_resep" class="block text-xs font-semibold text-ink">Catatan Resep (Opsional)</label>
                        <textarea id="catatan_resep" name="catatan_resep" rows="2" @disabled($hanyaBaca)
                                  placeholder="Catatan tambahan untuk penggunaan obat (mis. habiskan antibiotik)..."
                                  class="mt-1.5 w-full rounded-[10px] border border-line bg-surface p-3 text-sm text-ink focus:border-primary focus:outline-none disabled:bg-slate-50">{{ old('catatan_resep', $resep?->catatan) }}</textarea>
                    </div>
                    </div>
                </section>

                {{-- Tombol Simpan --}}
                @unless ($hanyaBaca)
                    <div class="flex flex-col gap-2.5 rounded-[14px] border border-line bg-surface px-4 py-4 shadow-[0_1px_2px_rgba(16,24,40,.05)] sm:flex-row sm:items-center sm:justify-end sm:gap-3 sm:px-6">
                        <button type="submit" name="aksi" value="draf"
                                class="inline-flex h-[38px] w-full items-center justify-center rounded-[9px] border border-line bg-surface px-4 text-[13.5px] font-semibold text-ink hover:bg-slate-50 sm:w-auto">
                            Simpan Draf
                        </button>
                        <button type="button" data-buka-modal="modal-selesai-periksa"
                                class="inline-flex h-[38px] w-full items-center justify-center rounded-[9px] bg-primary px-5 text-[13.5px] font-semibold text-white hover:bg-primary-hover sm:w-auto">
                            Selesai &amp; Kirim ke Farmasi
                        </button>
                    </div>
                @endunless
            </form>
        </div>
    </div>

    @unless ($hanyaBaca)
        {{-- Template Baris Dinamis --}}
        <template id="template-diagnosis">
            <div class="baris-diagnosis grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1fr)_140px_auto]">
                <select name="diagnosis[__IDX__][disease_id]"
                        class="select-icd10 h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <option value="">-- Pilih diagnosis ICD-10 --</option>
                    @foreach ($daftarPenyakit as $penyakit)
                        <option value="{{ $penyakit->id }}" data-cari="{{ strtolower($penyakit->kode_icd10 . ' ' . $penyakit->nama) }}">
                            {{ $penyakit->kode_icd10 }} &mdash; {{ $penyakit->nama }}
                        </option>
                    @endforeach
                    <option value="__manual__">Ketik manual (tidak ada di daftar)</option>
                </select>
                <select name="diagnosis[__IDX__][tipe]"
                        class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <option value="primer">Primer</option>
                    <option value="sekunder" selected>Sekunder</option>
                </select>
                <button type="button" class="hapus-baris inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-line bg-surface text-muted transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-700" title="Hapus diagnosis" aria-label="Hapus diagnosis">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
                <div class="manual-diagnosis hidden grid grid-cols-1 gap-2.5 sm:col-span-3 sm:grid-cols-[140px_minmax(0,1fr)]">
                    <input type="text" name="diagnosis[__IDX__][kode_manual]" maxlength="10"
                           placeholder="Kode ICD-10 (mis. J06.9)"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm uppercase text-ink focus:border-primary focus:outline-none">
                    <input type="text" name="diagnosis[__IDX__][nama_manual]" maxlength="200"
                           placeholder="Nama diagnosis (mis. Infeksi saluran pernapasan akut)"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <p class="text-[11px] text-muted sm:col-span-2">
                        Dipakai bila diagnosis tidak ada di daftar. Kode &amp; nama disimpan ke data induk ICD-10 klinik sehingga bisa dipilih lagi lain kali.
                    </p>
                </div>
            </div>
        </template>

        <template id="template-resep">
            <div class="baris-resep rounded-xl border border-line-soft bg-canvas/50 p-3">
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,2fr)_90px_minmax(0,1fr)_minmax(0,1.5fr)_auto]">
                    <input type="text" name="resep_items[__IDX__][nama_obat]"
                           placeholder="Nama obat (mis. Paracetamol 500 mg)"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <input type="number" min="1" name="resep_items[__IDX__][jumlah]"
                           placeholder="Jml"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 font-mono text-sm text-ink focus:border-primary focus:outline-none">
                    <input type="text" name="resep_items[__IDX__][dosis]"
                           placeholder="Dosis (mis. 500 mg)"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <input type="text" name="resep_items[__IDX__][aturan_pakai]"
                           placeholder="Aturan pakai (mis. 3x1 sesudah makan)"
                           class="h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-ink focus:border-primary focus:outline-none">
                    <button type="button" class="hapus-baris inline-flex h-10 w-10 items-center justify-center rounded-[10px] border border-line bg-surface text-muted transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-700" title="Hapus obat" aria-label="Hapus obat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                    </button>
                </div>
            </div>
        </template>

        @push('scripts')
            <script>
                (() => {
                    const daftarDiagnosis = document.getElementById('daftar-diagnosis');
                    const tmplDiagnosis = document.getElementById('template-diagnosis');
                    const btnTambahDiagnosis = document.getElementById('tambah-diagnosis');
                    const filterIcd10 = document.getElementById('filter-icd10');

                    const daftarResep = document.getElementById('daftar-resep');
                    const tmplResep = document.getElementById('template-resep');
                    const btnTambahObat = document.getElementById('tambah-obat');

                    let idxDiagnosis = daftarDiagnosis.querySelectorAll('.baris-diagnosis').length;
                    let idxResep = daftarResep.querySelectorAll('.baris-resep').length;

                    const terapkanFilterIcd10 = () => {
                        const kata = (filterIcd10?.value || '').trim().toLowerCase();
                        daftarDiagnosis.querySelectorAll('.select-icd10').forEach((select) => {
                            Array.from(select.options).forEach((opt) => {
                                if (!opt.value || opt.value === '__manual__') return;
                                const cocok = !kata || (opt.dataset.cari || '').includes(kata) || opt.selected;
                                opt.hidden = !cocok;
                            });
                        });
                    };

                    filterIcd10?.addEventListener('input', terapkanFilterIcd10);

                    const perbaruiModeManual = (select) => {
                        const baris = select.closest('.baris-diagnosis');
                        const kotak = baris?.querySelector('.manual-diagnosis');
                        if (!kotak) return;
                        const manual = select.value === '__manual__';
                        kotak.classList.toggle('hidden', !manual);
                        if (manual) kotak.querySelector('input')?.focus();
                    };

                    daftarDiagnosis.addEventListener('change', (e) => {
                        if (e.target.classList.contains('select-icd10')) perbaruiModeManual(e.target);
                    });

                    btnTambahDiagnosis?.addEventListener('click', () => {
                        const html = tmplDiagnosis.innerHTML.replaceAll('__IDX__', String(idxDiagnosis++));
                        daftarDiagnosis.insertAdjacentHTML('beforeend', html);
                        terapkanFilterIcd10();
                    });

                    btnTambahObat?.addEventListener('click', () => {
                        const html = tmplResep.innerHTML.replaceAll('__IDX__', String(idxResep++));
                        daftarResep.insertAdjacentHTML('beforeend', html);
                    });

                    document.addEventListener('click', (e) => {
                        const tombol = e.target.closest('.hapus-baris');
                        if (!tombol) return;

                        const barisDiagnosis = tombol.closest('.baris-diagnosis');
                        if (barisDiagnosis) {
                            if (daftarDiagnosis.querySelectorAll('.baris-diagnosis').length > 1) {
                                barisDiagnosis.remove();
                            } else {
                                const select = barisDiagnosis.querySelector('.select-icd10');
                                select.value = '';
                                perbaruiModeManual(select);
                                const kotak = barisDiagnosis.querySelector('.manual-diagnosis');
                                kotak?.querySelectorAll('input').forEach((input) => { input.value = ''; });
                            }
                            return;
                        }

                        const barisResep = tombol.closest('.baris-resep');
                        if (barisResep) {
                            barisResep.remove();
                        }
                    });
                })();
            </script>
        @endpush
    @endunless
@unless ($hanyaBaca)
        {{-- Modal konfirmasi Selesaikan Pemeriksaan (Figma 03a) --}}
        <dialog id="modal-selesai-periksa" class="modal-app modal-center">
            <div class="sheet-panel">
                <div class="mx-auto mb-3 h-1 w-9 rounded-full bg-slate-100 sm:hidden"></div>
                <div class="mb-4 flex items-start gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft text-primary">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-[18px] leading-[1.3] font-bold tracking-[-0.3px] text-ink">Selesaikan Pemeriksaan?</h2>
                        <p class="mt-1 text-[13px] leading-[1.45] text-muted">
                            Pemeriksaan {{ $pasien->nama_lengkap }} akan dikirim ke farmasi. Setelah diselesaikan, isi SOAP, diagnosis, dan resep tidak bisa diubah lagi.
                        </p>
                    </div>
                    <button type="button" data-tutup-modal="modal-selesai-periksa" aria-label="Tutup"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-muted hover:text-ink">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <dl class="mb-4 space-y-2 rounded-[10px] border border-line-soft bg-slate-50 px-3.5 py-3 text-[12.5px]">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Pasien</dt>
                        <dd class="font-semibold text-ink">{{ $pasien->nama_lengkap }} · {{ $pasien->no_rm ?? 'RM belum terbit' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Tujuan</dt>
                        <dd class="font-semibold text-ink">Farmasi</dd>
                    </div>
                </dl>

                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-modal="modal-selesai-periksa" class="btn-secondary btn-lg sm:w-auto">Batal</button>
                    <button type="submit" form="form-pemeriksaan" name="aksi" value="selesai" class="btn-primary btn-lg sm:w-auto">Selesai &amp; Kirim ke Farmasi</button>
                </div>
            </div>
        </dialog>
    @endunless
@endsection
