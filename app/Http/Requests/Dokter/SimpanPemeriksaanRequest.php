<?php

namespace App\Http\Requests\Dokter;

use App\Models\Disease;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanPemeriksaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        return (bool) ($user && $user->punyaRole('dokter') && $user->doctor && $visit && (int) $visit->doctor_id === (int) $user->doctor->id);
    }

    /**
     * Bersihkan baris diagnosis/resep yang benar-benar kosong dari form dinamis
     * sebelum aturan validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        // Baris dengan pilihan "__manual__" berarti dokter mengetik diagnosis sendiri
        // (kode + nama ICD-10 di luar daftar). disease_id dinolkan supaya lolos ke
        // validasi manual, lalu disimpan sebagai data induk diseases oleh controller.
        $diagnosis = collect($this->input('diagnosis', []))
            ->map(function ($row) {
                if (! is_array($row)) {
                    return $row;
                }
                if (($row['disease_id'] ?? null) === '__manual__') {
                    $row['disease_id'] = null;
                }
                $row['kode_manual'] = filled($row['kode_manual'] ?? null) ? strtoupper(trim((string) $row['kode_manual'])) : null;
                $row['nama_manual'] = filled($row['nama_manual'] ?? null) ? trim((string) $row['nama_manual']) : null;

                return $row;
            })
            ->filter(fn ($row) => is_array($row) && (
                filled($row['disease_id'] ?? null)
                || filled($row['kode_manual'] ?? null)
                || filled($row['nama_manual'] ?? null)
            ))
            ->values()
            ->all();

        $resepItems = collect($this->input('resep_items', []))
            ->filter(function ($row) {
                if (! is_array($row)) {
                    return false;
                }

                return filled(trim((string) ($row['nama_obat'] ?? '')))
                    || filled($row['jumlah'] ?? null)
                    || filled(trim((string) ($row['dosis'] ?? '')))
                    || filled(trim((string) ($row['aturan_pakai'] ?? '')));
            })
            ->map(function (array $row) {
                $row['nama_obat'] = trim((string) ($row['nama_obat'] ?? ''));
                $row['dosis'] = filled($row['dosis'] ?? null) ? trim((string) $row['dosis']) : null;
                $row['aturan_pakai'] = filled($row['aturan_pakai'] ?? null) ? trim((string) $row['aturan_pakai']) : null;
                $row['jumlah'] = filled($row['jumlah'] ?? null) ? $row['jumlah'] : null;

                return $row;
            })
            ->values()
            ->all();

        $this->merge([
            'diagnosis' => $diagnosis,
            'resep_items' => $resepItems,
            'tekanan_darah' => filled($this->input('tekanan_darah')) ? trim((string) $this->input('tekanan_darah')) : null,
            'catatan_resep' => filled($this->input('catatan_resep')) ? trim((string) $this->input('catatan_resep')) : null,
        ]);
    }

    public function rules(): array
    {
        $selesai = $this->input('aksi') === 'selesai';

        return [
            'aksi' => ['required', Rule::in(['draf', 'selesai'])],

            // Catatan SOAP
            'subjective' => [$selesai ? 'required' : 'nullable', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'assessment' => [$selesai ? 'required' : 'nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'diinput_via_suara' => ['nullable', 'boolean'],

            // Tanda Vital
            'tekanan_darah' => ['nullable', 'string', 'max:10', 'regex:/^\d{2,3}\/\d{2,3}$/'],
            'suhu' => ['nullable', 'numeric', 'between:30,45'],
            'nadi' => ['nullable', 'integer', 'between:20,250'],
            'napas' => ['nullable', 'integer', 'between:5,80'],
            'berat_badan' => ['nullable', 'numeric', 'between:0.5,500'],
            'tinggi_badan' => ['nullable', 'numeric', 'between:20,300'],

            // Diagnosis ICD-10
            'diagnosis' => ['nullable', 'array'],
            'diagnosis.*.disease_id' => ['nullable', 'integer', 'exists:diseases,id'],
            'diagnosis.*.kode_manual' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z][A-Z0-9.]{0,9}$/', 'required_without:diagnosis.*.disease_id'],
            'diagnosis.*.nama_manual' => ['nullable', 'string', 'max:200', 'required_without:diagnosis.*.disease_id'],
            'diagnosis.*.tipe' => ['required', Rule::in(['primer', 'sekunder'])],

            // Resep obat teks bebas
            'catatan_resep' => ['nullable', 'string', 'max:2000'],
            'resep_items' => ['nullable', 'array'],
            'resep_items.*.nama_obat' => ['required', 'string', 'max:150'],
            'resep_items.*.jumlah' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'resep_items.*.dosis' => ['nullable', 'string', 'max:100'],
            'resep_items.*.aturan_pakai' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $diagnosis = $this->input('diagnosis', []);

            if ($this->input('aksi') === 'selesai' && count($diagnosis) === 0) {
                $validator->errors()->add('diagnosis', 'Minimal satu diagnosis ICD-10 wajib dipilih sebelum menyelesaikan pemeriksaan.');
            }

            // Kode manual yang sudah ada di master disamakan dengan id-nya supaya
            // pilih dari daftar + ketik manual kode yang sama tetap terdeteksi duplikat.
            $kunci = collect($diagnosis)->map(function ($row) {
                if (! is_array($row)) {
                    return null;
                }
                if (filled($row['disease_id'] ?? null)) {
                    return 'id:'.$row['disease_id'];
                }
                $kode = strtoupper(trim((string) ($row['kode_manual'] ?? '')));
                if ($kode === '') {
                    return null;
                }
                $ada = Disease::query()->where('kode_icd10', $kode)->value('id');

                return $ada ? 'id:'.$ada : 'kode:'.$kode;
            })->filter();

            if ($kunci->count() !== $kunci->unique()->count()) {
                $validator->errors()->add('diagnosis', 'Diagnosis ICD-10 yang sama tidak boleh dipilih lebih dari satu kali.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'subjective.required' => 'Keluhan subjektif (Subjective) wajib diisi sebelum menyelesaikan pemeriksaan.',
            'assessment.required' => 'Penilaian klinis (Assessment) wajib diisi sebelum menyelesaikan pemeriksaan.',
            'tekanan_darah.regex' => 'Format tekanan darah harus berupa angka sistolik/diastolik, contoh: 120/80.',
            'suhu.between' => 'Suhu tubuh harus berada di antara 30 sampai 45 °C.',
            'nadi.between' => 'Frekuensi nadi harus di antara 20 sampai 250 x/menit.',
            'napas.between' => 'Frekuensi napas harus di antara 5 sampai 80 x/menit.',
            'diagnosis.*.disease_id.exists' => 'Kode ICD-10 yang dipilih tidak ditemukan.',
            'diagnosis.*.kode_manual.required_without' => 'Kode ICD-10 manual wajib diisi bila diagnosis tidak dipilih dari daftar.',
            'diagnosis.*.kode_manual.regex' => 'Format kode ICD-10 manual harus diawali huruf, maksimal 10 karakter, contoh: J06.9.',
            'diagnosis.*.nama_manual.required_without' => 'Nama diagnosis manual wajib diisi bila diagnosis tidak dipilih dari daftar.',
            'resep_items.*.nama_obat.required' => 'Nama obat wajib diisi untuk setiap baris resep.',
            'resep_items.*.jumlah.integer' => 'Jumlah obat harus berupa angka bulat.',
        ];
    }
}
