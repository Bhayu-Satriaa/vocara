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
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('dokter.antrean.index', ['tanggal' => $visit->tgl_kunjungan?->toDateString()]) }}"
                   class="inline-flex items-center gap-1.5 text-[13px] font-medium text-primary no-underline hover:underline">
                    &larr; Kembali
                </a>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <span class="inline-flex h-10 items-center justify-center rounded-xl bg-primary-soft px-3 font-mono text-sm font-bold text-primary">
                        #{{ $visit->no_antrian ?? '-' }}
                    </span>
                    <div>
                        <h1 class="text-[26px] leading-tight font-bold tracking-tight text-ink max-[820px]:text-2xl">
                            {{ $pasien->nama_lengkap }}
                        </h1>
                        <p class="mt-0.5 font-mono text-xs text-muted">
                            {{ $pasien->no_rm }}
                            &bull; {{ $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            @if ($pasien->tgl_lahir)
                                &bull; {{ $pasien->tgl_lahir->format('d/m/Y') }} ({{ $pasien->tgl_lahir->age }} thn)
                            @endif
                            &bull; Gol. Darah: {{ $pasien->golongan_darah ?: '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-semibold capitalize {{ $badgeClass }}">
                    Status: {{ $visit->status }}
                </span>
                <span class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-muted">
                    {{ $visit->poli?->nama ?? 'Poli' }} &middot; {{ $visit->tgl_kunjungan?->format('d/m/Y') }} {{ substr((string) $visit->jam, 0, 5) }}
                </span>
            </div>
        </div>

        {{-- Peringatan Alergi --}}
        @if ($pasien->alergi)
            <div class="rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                <span class="font-semibold">Perhatian Alergi Pasien:</span> {{ $pasien->alergi }}
            </div>
        @endif

        @if ($hanyaBaca)
            <div class="rounded-[14px] border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                Pemeriksaan kunjungan ini telah selesai (<span class="font-semibold capitalize">{{ $visit->status }}</span>). Data di bawah ditampilkan dalam mode baca saja.
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-[14px] border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Periksa kembali data pemeriksaan:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
            {{-- Kolom Kiri: Konteks Pasien, Triase Chatbot, & Riwayat Rekam Medis --}}
            <aside class="space-y-5">
                <section class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <h2 class="text-[15px] font-semibold tracking-tight text-ink">Informasi Kunjungan</h2>
                    <dl class="mt-3 space-y-2.5 text-xs">
                        <div>
                            <dt class="text-faint uppercase tracking-[.06em] font-semibold text-[10.5px]">Keluhan Awal</dt>
                            <dd class="mt-1 text-sm text-ink">{{ $visit->keluhan_awal ?: 'Tidak ada catatan keluhan awal.' }}</dd>
                        </div>
                        <div>
                            <dt class="text-faint uppercase tracking-[.06em] font-semibold text-[10.5px]">Sumber &amp; Verifikasi</dt>
                            <dd class="mt-1 text-muted">
                                Jalur <span class="font-medium text-ink capitalize">{{ str_replace('_', '-', $visit->sumber) }}</span>
                                &middot; Identitas:
                                <span class="font-medium {{ $pasien->sudahTerverifikasi() ? 'text-green-ink' : 'text-amber-ink' }}">
                                    {{ $pasien->sudahTerverifikasi() ? 'Terverifikasi KTP' : 'Belum verifikasi' }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                </section>

                @if ($visit->triageResult)
                    <section class="rounded-[14px] border border-indigo-200/80 bg-indigo-50/40 p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-[15px] font-semibold tracking-tight text-ink">Ringkasan Triase Chatbot</h2>
                            <span class="rounded-full bg-indigo-soft px-2.5 py-0.5 text-[11px] font-semibold capitalize text-indigo-ink">
                                Urgensi: {{ $visit->triageResult->tingkat_urgensi }}
                            </span>
                        </div>
                        <p class="mt-2.5 text-xs leading-relaxed text-ink">
                            {{ $visit->triageResult->ringkasan_keluhan }}
                        </p>
                        @if ($visit->triageResult->poli)
                            <p class="mt-2 text-[11.5px] text-muted">
                                Saran poli: <span class="font-medium text-ink">{{ $visit->triageResult->poli->nama }}</span>
                            </p>
                        @endif
                        <p class="mt-3 rounded-lg border border-dashed border-indigo-200 bg-white/80 px-3 py-2 text-[11px] text-muted">
                            Catatan triase chatbot AI bukan pengganti dokter; keputusan medis tetap di tangan dokter.
                        </p>
                    </section>
                @endif

                <section class="rounded-[14px] border border-line bg-surface p-5 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <div class="flex items-center justify-between">
                        <h2 class="text-[15px] font-semibold tracking-tight text-ink">Riwayat Rekam Medis</h2>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-muted">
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
            <form method="POST" action="{{ route('dokter.kunjungan.simpan', $visit) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="diinput_via_suara" value="{{ old('diinput_via_suara', $rekam?->diinput_via_suara ? '1' : '0') }}">

                {{-- 1. Tanda Vital --}}
                <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <h2 class="text-[17px] font-semibold tracking-tight text-ink">Tanda Vital</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Catat hasil pengukuran fisik dasar pasien saat pemeriksaan.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                </section>

                {{-- 2. Catatan SOAP --}}
                <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <h2 class="text-[17px] font-semibold tracking-tight text-ink">Catatan Pemeriksaan (SOAP)</h2>
                    <p class="mt-0.5 text-[13px] text-muted">Subjective dan Assessment wajib diisi saat menyelesaikan pemeriksaan.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="subjective" class="block text-xs font-semibold text-ink">
                                Subjective (Keluhan Utama &amp; Anamnesis) <span class="text-red-600">*</span>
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
                                Assessment (Penilaian Klinis) <span class="text-red-600">*</span>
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
                </section>

                {{-- 3. Diagnosis ICD-10 --}}
                <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[17px] font-semibold tracking-tight text-ink">Diagnosis ICD-10 <span class="text-red-600">*</span></h2>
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
                                    <button type="button" class="hapus-baris h-10 rounded-[10px] border border-line px-3 text-xs font-medium text-muted hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                        Hapus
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
                </section>

                {{-- 4. Resep Obat Teks Bebas --}}
                <section class="rounded-[14px] border border-line bg-surface p-6 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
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
                                        <button type="button" class="hapus-baris h-10 rounded-[10px] border border-line bg-surface px-3 text-xs font-medium text-muted hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                                            Hapus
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
                </section>

                {{-- Tombol Simpan --}}
                @unless ($hanyaBaca)
                    <div class="flex flex-wrap items-center justify-end gap-3 rounded-[14px] border border-line bg-surface px-6 py-4 shadow-[0_1px_2px_rgba(16,24,40,.05)]">
                        <button type="submit" name="aksi" value="draf"
                                class="inline-flex h-[38px] items-center rounded-[9px] border border-line bg-surface px-4 text-[13.5px] font-semibold text-ink hover:bg-slate-50">
                            Simpan Draf
                        </button>
                        <button type="submit" name="aksi" value="selesai"
                                class="inline-flex h-[38px] items-center rounded-[9px] bg-primary px-5 text-[13.5px] font-semibold text-white hover:bg-primary-hover">
                            Selesaikan Pemeriksaan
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
                <button type="button" class="hapus-baris h-10 rounded-[10px] border border-line px-3 text-xs font-medium text-muted hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                    Hapus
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
                    <button type="button" class="hapus-baris h-10 rounded-[10px] border border-line bg-surface px-3 text-xs font-medium text-muted hover:border-red-200 hover:bg-red-50 hover:text-red-700">
                        Hapus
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
@endsection
