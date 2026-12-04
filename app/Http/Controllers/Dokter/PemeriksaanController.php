<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Wilayah dokter: daftar pasien hari ini, pemeriksaan SOAP + tanda vital,
 * diagnosis ICD-10, dan resep elektronik teks bebas.
 *
 * Aturan yang dijaga di sini:
 * - Dokter hanya membuka kunjungan miliknya sendiri (bukan semua dokter).
 * - Rekam medis hanya bisa diisi pada kunjungan berstatus `menunggu`/`diperiksa`.
 * - Setiap akses & perubahan rekam medis tercatat di `activity_logs` (AGENTS.md).
 * - Setelah pemeriksaan disimpan, kunjungan pindah ke `farmasi` (kalau ada resep)
 *   atau langsung ke `pembayaran` (kalau tidak ada obat).
 */
class PemeriksaanController extends Controller
{
    /** Daftar pasien hari ini untuk dokter yang sedang login. */
    public function index(Request $request): View
    {
        $dokter = $this->dokter();
        $status = $request->input('status', 'aktif');
        $q = trim((string) $request->input('q', ''));

        $query = Visit::with(['patient', 'poli', 'medicalRecord'])
            ->where('doctor_id', $dokter->id)
            ->whereDate('tgl_kunjungan', today());

        if ($status === 'aktif') {
            $query->whereIn('status', ['menunggu', 'diperiksa']);
        } elseif ($status !== 'semua' && in_array($status, Visit::STATUS, true)) {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->whereHas('patient', function ($pasien) use ($q) {
                $pasien->where('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('no_rm', 'like', "%{$q}%");
            });
        }

        $kunjungan = $query
            ->orderByRaw("case status when 'diperiksa' then 0 when 'menunggu' then 1 else 2 end")
            ->orderBy('no_antrian')
            ->orderBy('jam')
            ->paginate(15)
            ->withQueryString();

        $hitung = Visit::query()
            ->where('doctor_id', $dokter->id)
            ->whereDate('tgl_kunjungan', today())
            ->selectRaw('
                count(*) as total,
                sum(case when status = ? then 1 else 0 end) as menunggu,
                sum(case when status = ? then 1 else 0 end) as diperiksa,
                sum(case when status = ? then 1 else 0 end) as farmasi,
                sum(case when status = ? then 1 else 0 end) as selesai
            ', ['menunggu', 'diperiksa', 'farmasi', 'selesai'])
            ->first();

        return view('dokter.pasien.index', [
            'dokter' => $dokter->load('poli', 'user'),
            'kunjungan' => $kunjungan,
            'statistik' => [
                'total' => (int) ($hitung->total ?? 0),
                'menunggu' => (int) ($hitung->menunggu ?? 0),
                'diperiksa' => (int) ($hitung->diperiksa ?? 0),
                'farmasi' => (int) ($hitung->farmasi ?? 0),
                'selesai' => (int) ($hitung->selesai ?? 0),
            ],
            'filterStatus' => $status,
            'searchQuery' => $q,
        ]);
    }

    /** Halaman pemeriksaan: data pasien, SOAP, tanda vital, ICD-10, resep. */
    public function show(Visit $visit): View
    {
        $this->pastikanMilikSendiri($visit);

        if ($visit->status === 'batal') {
            abort(403, 'Kunjungan ini dibatalkan, rekam medisnya tidak bisa dibuka.');
        }

        $visit->load([
            'patient',
            'poli',
            'doctor.user',
            'medicalRecord.diagnoses.disease',
            'prescription.items',
        ]);

        // Riwayat pemeriksaan pasien yang sama (kecuali kunjungan ini).
        $riwayat = Visit::with(['medicalRecord.diagnoses.disease', 'doctor.user', 'poli'])
            ->where('patient_id', $visit->patient_id)
            ->where('id', '!=', $visit->id)
            ->whereIn('status', ['farmasi', 'pembayaran', 'selesai'])
            ->orderByDesc('tgl_kunjungan')
            ->orderByDesc('jam')
            ->limit(5)
            ->get();

        ActivityLog::catat(
            'buka_rekam_medis',
            "Dokter membuka rekam medis {$visit->patient->nama_lengkap} ({$visit->patient->no_rm}) kunjungan #{$visit->id}",
            $visit
        );

        return view('dokter.pasien.periksa', [
            'visit' => $visit,
            'rekamMedis' => $visit->medicalRecord,
            'resep' => $visit->prescription,
            'riwayat' => $riwayat,
            'daftarPenyakit' => Disease::query()->orderBy('kode_icd10')->get(),
            'bolehDiperiksa' => in_array($visit->status, ['menunggu', 'diperiksa'], true),
        ]);
    }

    /** Mulai pemeriksaan: status kunjungan `menunggu` → `diperiksa`. */
    public function mulai(Visit $visit): RedirectResponse
    {
        $this->pastikanMilikSendiri($visit);

        if ($visit->status !== 'menunggu') {
            return back()->with('peringatan', 'Hanya pasien berstatus menunggu yang bisa mulai diperiksa.');
        }

        $visit->update(['status' => 'diperiksa']);

        ActivityLog::catat(
            'mulai_pemeriksaan',
            "Dokter mulai memeriksa {$visit->patient->nama_lengkap} ({$visit->patient->no_rm})",
            $visit
        );

        return redirect()
            ->route('dokter.kunjungan.show', $visit)
            ->with('sukses', "Pemeriksaan {$visit->patient->nama_lengkap} dimulai.");
    }

    /** Simpan SOAP + tanda vital + diagnosis + resep, lalu pindahkan status kunjungan. */
    public function simpan(Request $request, Visit $visit): RedirectResponse
    {
        $this->pastikanMilikSendiri($visit);

        if (! in_array($visit->status, ['menunggu', 'diperiksa'], true)) {
            return back()->with('peringatan', 'Kunjungan ini sudah selesai diperiksa; rekam medisnya tidak bisa diubah lagi.');
        }

        $data = $request->validate([
            'subjective' => ['required', 'string', 'max:5000'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'assessment' => ['required', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'tekanan_darah' => ['nullable', 'string', 'max:10', 'regex:/^\d{2,3}\s*\/\s*\d{2,3}$/'],
            'suhu' => ['nullable', 'numeric', 'between:30,45'],
            'nadi' => ['nullable', 'integer', 'between:20,250'],
            'napas' => ['nullable', 'integer', 'between:5,80'],
            'berat_badan' => ['nullable', 'numeric', 'between:1,300'],
            'tinggi_badan' => ['nullable', 'numeric', 'between:30,250'],
            'diagnosa_primer' => ['nullable', 'integer', 'exists:diseases,id'],
            'diagnosa_sekunder' => ['nullable', 'array', 'max:5'],
            'diagnosa_sekunder.*' => ['integer', 'exists:diseases,id', 'distinct'],
            'obat' => ['nullable', 'array', 'max:10'],
            'obat.*.nama_obat' => ['nullable', 'string', 'max:150'],
            'obat.*.jumlah' => ['nullable', 'integer', 'min:1', 'max:999'],
            'obat.*.dosis' => ['nullable', 'string', 'max:100'],
            'obat.*.aturan_pakai' => ['nullable', 'string', 'max:150'],
            'catatan_resep' => ['nullable', 'string', 'max:1000'],
        ], [
            'subjective.required' => 'Catatan subjektif (keluhan pasien) wajib diisi.',
            'assessment.required' => 'Assessment / diagnosis kerja wajib diisi.',
            'tekanan_darah.regex' => 'Tekanan darah ditulis seperti 120/80.',
            'suhu.between' => 'Suhu tubuh wajar antara 30 sampai 45 °C.',
            'nadi.between' => 'Nadi ditulis dalam denyut per menit (20–250).',
            'napas.between' => 'Napas ditulis dalam kali per menit (5–80).',
            'diagnosa_primer.exists' => 'Kode ICD-10 yang dipilih tidak ada di data master.',
            'obat.*.jumlah.integer' => 'Jumlah obat harus berupa angka.',
        ]);

        // Baris obat yang benar-benar diisi (baris kosong diabaikan).
        $obat = collect($data['obat'] ?? [])
            ->filter(fn ($baris) => filled($baris['nama_obat'] ?? null))
            ->values();

        foreach ($obat as $index => $baris) {
            if (blank($baris['jumlah'] ?? null)) {
                return back()
                    ->withInput()
                    ->withErrors(["obat.{$index}.jumlah" => 'Jumlah obat wajib diisi untuk setiap obat yang ditulis.']);
            }
        }

        DB::transaction(function () use ($visit, $data, $obat) {
            $rekamMedis = MedicalRecord::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'subjective' => $data['subjective'],
                    'objective' => $data['objective'] ?? null,
                    'assessment' => $data['assessment'],
                    'plan' => $data['plan'] ?? null,
                    'tekanan_darah' => isset($data['tekanan_darah']) ? str_replace(' ', '', $data['tekanan_darah']) : null,
                    'suhu' => $data['suhu'] ?? null,
                    'nadi' => $data['nadi'] ?? null,
                    'napas' => $data['napas'] ?? null,
                    'berat_badan' => $data['berat_badan'] ?? null,
                    'tinggi_badan' => $data['tinggi_badan'] ?? null,
                    'diinput_via_suara' => false,
                ]
            );

            // Diagnosis ditulis ulang setiap simpan supaya tidak ada duplikat.
            $rekamMedis->diagnoses()->delete();

            if (! empty($data['diagnosa_primer'])) {
                $rekamMedis->diagnoses()->create([
                    'disease_id' => $data['diagnosa_primer'],
                    'tipe' => 'primer',
                ]);
            }

            foreach (array_unique($data['diagnosa_sekunder'] ?? []) as $diseaseId) {
                if ((int) $diseaseId === (int) ($data['diagnosa_primer'] ?? 0)) {
                    continue;
                }

                $rekamMedis->diagnoses()->create([
                    'disease_id' => $diseaseId,
                    'tipe' => 'sekunder',
                ]);
            }

            // Resep: hanya dibuat kalau dokter menulis minimal satu obat. Resep yang
            // sudah disiapkan apoteker tidak boleh ditimpa lagi.
            $resepLama = $visit->prescription;

            if ($obat->isNotEmpty()) {
                $resep = Prescription::query()->updateOrCreate(
                    ['visit_id' => $visit->id],
                    [
                        'doctor_id' => $visit->doctor_id,
                        'status' => 'menunggu',
                        'catatan' => $data['catatan_resep'] ?? null,
                        'apoteker_id' => null,
                        'diserahkan_at' => null,
                    ]
                );

                $resep->items()->delete();
                foreach ($obat as $baris) {
                    $resep->items()->create([
                        'medicine_id' => null,
                        'nama_obat' => $baris['nama_obat'],
                        'jumlah' => (int) $baris['jumlah'],
                        'dosis' => $baris['dosis'] ?? null,
                        'aturan_pakai' => $baris['aturan_pakai'] ?? null,
                        'harga' => 0,
                    ]);
                }
            } elseif ($resepLama && $resepLama->status === 'menunggu') {
                $resepLama->items()->delete();
                $resepLama->delete();
            }

            // Status kunjungan hanya bergerak maju; kunjungan yang sudah di farmasi
            // atau pembayaran tidak diturunkan lagi.
            if (in_array($visit->status, ['menunggu', 'diperiksa'], true)) {
                $visit->update(['status' => $obat->isNotEmpty() ? 'farmasi' : 'pembayaran']);
            }

            ActivityLog::catat(
                'simpan_pemeriksaan',
                "Dokter menyimpan pemeriksaan {$visit->patient->nama_lengkap} ({$visit->patient->no_rm})"
                .($obat->isNotEmpty() ? ' dengan resep '.$obat->count().' obat' : ' tanpa resep'),
                $visit
            );
        });

        return redirect()
            ->route('dokter.pasien.index')
            ->with('sukses', $obat->isNotEmpty()
                ? "Pemeriksaan {$visit->patient->nama_lengkap} tersimpan. Resep dikirim ke apoteker."
                : "Pemeriksaan {$visit->patient->nama_lengkap} tersimpan. Pasien diarahkan ke pembayaran.");
    }

    /** Riwayat rekam medis semua pasien yang pernah ditangani dokter ini. */
    public function riwayat(Request $request): View
    {
        $dokter = $this->dokter();
        $q = trim((string) $request->input('q', ''));

        $daftar = Visit::with(['patient', 'medicalRecord.diagnoses.disease', 'prescription'])
            ->where('doctor_id', $dokter->id)
            ->whereHas('medicalRecord')
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('patient', function ($pasien) use ($q) {
                    $pasien->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('tgl_kunjungan')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('dokter.riwayat', [
            'daftar' => $daftar,
            'searchQuery' => $q,
        ]);
    }

    /** Profil dokter milik akun yang login. */
    private function dokter(): Doctor
    {
        $dokter = auth()->user()->doctor;

        abort_if(! $dokter, 403, 'Akun ini belum tertaut ke data dokter. Hubungi admin klinik.');

        return $dokter;
    }

    /** Kunjungan hanya boleh dibuka dokter yang bersangkutan. */
    private function pastikanMilikSendiri(Visit $visit): void
    {
        abort_if((int) $visit->doctor_id !== (int) $this->dokter()->id, 403, 'Kunjungan ini bukan pasien Anda.');
    }
}
