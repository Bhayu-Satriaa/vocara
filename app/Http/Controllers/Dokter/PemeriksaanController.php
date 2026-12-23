<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dokter\SimpanPemeriksaanRequest;
use App\Models\ActivityLog;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Models\MedicalRecordDiagnosis;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PemeriksaanController extends Controller
{
    /**
     * Tampilkan halaman pemeriksaan dokter (SOAP, tanda vital, diagnosis ICD-10,
     * resep teks bebas) beserta ringkasan pasien, ringkasan keluhan awal, dan riwayat medis.
     */
    public function show(Request $request, Visit $visit): View|RedirectResponse
    {
        $this->otorisasiKunjungan($request->user(), $visit);

        if (in_array($visit->status, ['booking', 'batal'], true)) {
            return redirect()
                ->route('dokter.antrean.index')
                ->with('peringatan', 'Kunjungan ini belum check-in atau sudah dibatalkan.');
        }

        if ($visit->status === 'menunggu') {
            return redirect()
                ->route('dokter.antrean.index', ['tanggal' => $visit->tgl_kunjungan?->toDateString()])
                ->with('peringatan', 'Klik tombol Mulai Periksa terlebih dahulu sebelum membuka form pemeriksaan.');
        }

        $visit->load([
            'patient',
            'poli',
            'doctor.user',
            'medicalRecord.diagnoses.disease',
            'prescription.items',
        ]);

        $riwayatMedis = Visit::query()
            ->with(['doctor.user', 'poli', 'medicalRecord.diagnoses.disease', 'prescription.items'])
            ->where('patient_id', $visit->patient_id)
            ->where('id', '!=', $visit->id)
            ->whereHas('medicalRecord')
            ->whereDate('tgl_kunjungan', '<', today())
            ->orderByDesc('tgl_kunjungan')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $daftarPenyakit = Disease::query()
            ->orderBy('kode_icd10')
            ->get();

        // Sesuai aturan AGENTS.md: akses rekam medis pasien wajib dicatat di activity_logs.
        ActivityLog::catat(
            'akses_rekam_medis',
            "Dokter membuka halaman pemeriksaan & rekam medis {$visit->patient->nama_lengkap} ({$visit->patient->no_rm})",
            $visit,
        );

        return view('dokter.periksa', [
            'visit' => $visit,
            'riwayatMedis' => $riwayatMedis,
            'daftarPenyakit' => $daftarPenyakit,
            'hanyaBaca' => $visit->status !== 'diperiksa',
        ]);
    }

    /**
     * Simpan pemeriksaan (draf atau selesai) secara transaksional:
     * - Catatan SOAP + tanda vital ke `medical_records`
     * - Diagnosis ICD-10 ke `medical_record_diagnoses`
     * - Resep obat teks bebas ke `prescriptions` & `prescription_items`
     * - Transisi status `visits`: `farmasi` jika ada resep, atau `pembayaran` jika tanpa resep.
     */
    public function simpan(SimpanPemeriksaanRequest $request, Visit $visit): RedirectResponse
    {
        $doctor = $this->otorisasiKunjungan($request->user(), $visit);

        if ($visit->status !== 'diperiksa') {
            return redirect()
                ->route('dokter.kunjungan.periksa', $visit)
                ->with('peringatan', 'Pemeriksaan ini sudah difinalisasi dan tidak dapat diubah lagi.');
        }

        $validated = $request->validated();
        $aksi = $validated['aksi'];
        $resepItems = $validated['resep_items'] ?? [];
        $diagnosisList = $validated['diagnosis'] ?? [];

        $statusBaru = DB::transaction(function () use ($request, $visit, $doctor, $validated, $aksi, $resepItems, $diagnosisList) {
            $rekamMedis = MedicalRecord::query()->updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'subjective' => $validated['subjective'] ?? null,
                    'objective' => $validated['objective'] ?? null,
                    'assessment' => $validated['assessment'] ?? null,
                    'plan' => $validated['plan'] ?? null,
                    'tekanan_darah' => $validated['tekanan_darah'] ?? null,
                    'suhu' => $validated['suhu'] ?? null,
                    'nadi' => $validated['nadi'] ?? null,
                    'napas' => $validated['napas'] ?? null,
                    'berat_badan' => $validated['berat_badan'] ?? null,
                    'tinggi_badan' => $validated['tinggi_badan'] ?? null,
                    'diinput_via_suara' => $request->boolean('diinput_via_suara'),
                ],
            );

            $rekamMedis->diagnoses()->delete();
            foreach ($diagnosisList as $diag) {
                $diseaseId = $diag['disease_id'] ?? null;

                // Diagnosis yang diketik manual langsung masuk data induk diseases
                // (kode_icd10 unik), jadi tampil sama seperti pilihan daftar di
                // riwayat/rekam medis dan bisa dipilih lagi di pemeriksaan berikutnya.
                if (! $diseaseId) {
                    $diseaseId = Disease::query()
                        ->firstOrCreate(
                            ['kode_icd10' => $diag['kode_manual']],
                            ['nama' => $diag['nama_manual']],
                        )
                        ->id;
                }

                MedicalRecordDiagnosis::query()->create([
                    'medical_record_id' => $rekamMedis->id,
                    'disease_id' => $diseaseId,
                    'tipe' => $diag['tipe'],
                ]);
            }

            if (count($resepItems) > 0) {
                $resep = Prescription::query()->updateOrCreate(
                    ['visit_id' => $visit->id],
                    [
                        'doctor_id' => $doctor->id,
                        'status' => 'menunggu',
                        'catatan' => $validated['catatan_resep'] ?? null,
                    ],
                );

                $resep->items()->delete();
                foreach ($resepItems as $item) {
                    PrescriptionItem::query()->create([
                        'prescription_id' => $resep->id,
                        'medicine_id' => null,
                        'nama_obat' => $item['nama_obat'],
                        'jumlah' => $item['jumlah'] ?? null,
                        'dosis' => $item['dosis'] ?? null,
                        'aturan_pakai' => $item['aturan_pakai'] ?? null,
                        'harga' => 0,
                    ]);
                }
            } else {
                // Hapus draf resep sebelumnya bila seluruh baris obat dikosongkan.
                $visit->prescription?->delete();
            }

            if ($aksi === 'selesai') {
                $statusBerikutnya = count($resepItems) > 0 ? 'farmasi' : 'pembayaran';
                $visit->update(['status' => $statusBerikutnya]);

                if ($statusBerikutnya === 'pembayaran') {
                    Payment::pastikan($visit);
                }

                ActivityLog::catat(
                    'selesai_pemeriksaan',
                    "Dokter menyelesaikan pemeriksaan #{$visit->no_antrian} ({$visit->patient->nama_lengkap}), status menjadi {$statusBerikutnya}",
                    $visit,
                );

                return $statusBerikutnya;
            }

            ActivityLog::catat(
                'simpan_draf_pemeriksaan',
                "Dokter menyimpan draf pemeriksaan #{$visit->no_antrian} ({$visit->patient->nama_lengkap})",
                $visit,
            );

            return 'diperiksa';
        });

        if ($aksi === 'selesai') {
            $pesan = $statusBaru === 'farmasi'
                ? "Pemeriksaan {$visit->patient->nama_lengkap} selesai. Resep dikirim ke tahap farmasi."
                : "Pemeriksaan {$visit->patient->nama_lengkap} selesai tanpa resep. Kunjungan dilanjutkan ke tahap pembayaran.";

            return redirect()
                ->route('dokter.antrean.index', ['tanggal' => $visit->tgl_kunjungan?->toDateString()])
                ->with('sukses', $pesan);
        }

        return redirect()
            ->route('dokter.kunjungan.periksa', $visit)
            ->with('sukses', 'Draf pemeriksaan berhasil disimpan.');
    }

    /** Riwayat rekam medis semua pasien yang pernah ditangani dokter ini. */
    public function riwayat(Request $request): View
    {
        $dokter = $this->dokter();
        $q = trim((string) $request->input('q', ''));

        $daftar = Visit::with(['patient', 'medicalRecord.diagnoses.disease', 'prescription'])
            ->where('doctor_id', $dokter->id)
            ->whereHas('medicalRecord')
            ->whereDate('tgl_kunjungan', '<', today())
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('patient', function ($pasien) use ($q) {
                    $pasien->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('tgl_kunjungan')
            ->orderByDesc('id')
            ->paginate(5)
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

    private function otorisasiKunjungan(User $user, Visit $visit): Doctor
    {
        $doctor = $user->doctor;
        abort_if(! $doctor, 403, 'Profil dokter belum tertaut pada akun ini.');
        abort_unless((int) $visit->doctor_id === (int) $doctor->id, 403, 'Anda tidak berwenang mengakses kunjungan dokter lain.');

        return $doctor;
    }
}
