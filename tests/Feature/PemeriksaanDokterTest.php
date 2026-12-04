<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\QrScanLog;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Modul dokter: daftar pasien hari ini, pemeriksaan SOAP + tanda vital,
 * diagnosis ICD-10, dan resep elektronik teks bebas.
 */
class PemeriksaanDokterTest extends TestCase
{
    use RefreshDatabase;

    private function dokter(string $nama = 'dr. Ayu'): Doctor
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Pemeriksaan umum']);
        $user = User::factory()->role('dokter')->create(['name' => $nama]);

        return Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-'.$user->id,
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);
    }

    private function pasien(string $nama = 'Budi Santoso'): Patient
    {
        $user = User::factory()->pasien()->create();

        return Patient::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
        ]);
    }

    private function kunjungan(Doctor $dokter, Patient $pasien, array $ubah = []): Visit
    {
        return Visit::query()->create(array_merge([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
            'sumber' => 'online',
            'keluhan_awal' => 'Demam tiga hari',
        ], $ubah));
    }

    private function penyakit(): Disease
    {
        return Disease::query()->firstOrCreate(
            ['kode_icd10' => 'J06.9'],
            ['nama' => 'Infeksi saluran napas atas akut']
        );
    }

    public function test_dokter_melihat_pasien_hari_ini(): void
    {
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $this->kunjungan($dokter, $pasien);

        $this->actingAs($dokter->user)
            ->get(route('dokter.pasien.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($pasien->no_rm);
    }

    public function test_dokter_tidak_melihat_pasien_dokter_lain(): void
    {
        $dokter = $this->dokter();
        $dokterLain = $this->dokter('dr. Bima');
        $this->kunjungan($dokterLain, $this->pasien('Siti Aminah'));

        $this->actingAs($dokter->user)
            ->get(route('dokter.pasien.index'))
            ->assertOk()
            ->assertDontSee('Siti Aminah');
    }

    public function test_role_lain_tidak_bisa_membuka_modul_dokter(): void
    {
        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('dokter.pasien.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->role('pasien')->create())
            ->get(route('dokter.scan'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('dokter.pasien.index'))->assertRedirect(route('login'));
    }

    public function test_dokter_tidak_bisa_membuka_kunjungan_dokter_lain(): void
    {
        $dokter = $this->dokter();
        $dokterLain = $this->dokter('dr. Bima');
        $visit = $this->kunjungan($dokterLain, $this->pasien());

        $this->actingAs($dokter->user)
            ->get(route('dokter.kunjungan.show', $visit))
            ->assertForbidden();
    }

    public function test_mulai_pemeriksaan_mengubah_status_dan_mencatat_log(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien());

        $this->actingAs($dokter->user)
            ->post(route('dokter.kunjungan.mulai', $visit))
            ->assertRedirect(route('dokter.kunjungan.show', $visit));

        $this->assertSame('diperiksa', $visit->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'mulai_pemeriksaan']);
    }

    public function test_buka_rekam_medis_tercatat_di_activity_log(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->get(route('dokter.kunjungan.show', $visit))
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'aksi' => 'buka_rekam_medis',
            'subjek_tipe' => Visit::class,
            'subjek_id' => $visit->id,
        ]);
    }

    public function test_simpan_pemeriksaan_tanpa_resep_masuk_pembayaran(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [
                'subjective' => 'Demam tiga hari, batuk kering.',
                'objective' => 'Faring hiperemis.',
                'assessment' => 'ISPA ringan.',
                'plan' => 'Istirahat, banyak minum.',
                'tekanan_darah' => '120/80',
                'suhu' => '38.2',
                'nadi' => 92,
                'napas' => 20,
                'berat_badan' => 60.5,
                'tinggi_badan' => 168,
            ])
            ->assertRedirect(route('dokter.pasien.index'));

        $this->assertDatabaseHas('medical_records', [
            'visit_id' => $visit->id,
            'tekanan_darah' => '120/80',
            'assessment' => 'ISPA ringan.',
        ]);

        $this->assertSame('pembayaran', $visit->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'simpan_pemeriksaan']);
        $this->assertDatabaseCount('prescriptions', 0);
    }

    public function test_simpan_pemeriksaan_dengan_resep_teks_bebas_masuk_farmasi(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [
                'subjective' => 'Batuk berdahak lima hari.',
                'assessment' => 'ISPA dengan batuk produktif.',
                'obat' => [
                    ['nama_obat' => 'Amoksisilin 500 mg', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan_pakai' => '3x1 sesudah makan'],
                    ['nama_obat' => 'Paracetamol 500 mg', 'jumlah' => 6, 'dosis' => '500 mg', 'aturan_pakai' => 'bila demam'],
                ],
                'catatan_resep' => 'Habiskan antibiotik.',
            ])
            ->assertRedirect(route('dokter.pasien.index'));

        $resep = Prescription::query()->where('visit_id', $visit->id)->first();

        $this->assertNotNull($resep);
        $this->assertSame('menunggu', $resep->status);
        $this->assertCount(2, $resep->items);
        $this->assertSame('Amoksisilin 500 mg', $resep->items->first()->nama_obat);
        $this->assertNull($resep->items->first()->medicine_id);
        $this->assertSame('farmasi', $visit->fresh()->status);
    }

    public function test_diagnosis_primer_dan_sekunder_tersimpan(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);
        $primer = $this->penyakit();
        $sekunder = Disease::query()->create(['kode_icd10' => 'R50.9', 'nama' => 'Demam tidak spesifik']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [
                'subjective' => 'Demam.',
                'assessment' => 'ISPA.',
                'diagnosa_primer' => $primer->id,
                'diagnosa_sekunder' => [$sekunder->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('medical_record_diagnoses', [
            'disease_id' => $primer->id,
            'tipe' => 'primer',
        ]);
        $this->assertDatabaseHas('medical_record_diagnoses', [
            'disease_id' => $sekunder->id,
            'tipe' => 'sekunder',
        ]);
    }

    public function test_simpan_pemeriksaan_wajib_subjektif_dan_assessment(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [])
            ->assertSessionHasErrors(['subjective', 'assessment']);

        $this->assertDatabaseCount('medical_records', 0);
    }

    public function test_obat_tanpa_jumlah_ditolak(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [
                'subjective' => 'Batuk.',
                'assessment' => 'ISPA.',
                'obat' => [['nama_obat' => 'Amoksisilin 500 mg', 'jumlah' => '']],
            ])
            ->assertSessionHasErrors('obat.0.jumlah');
    }

    public function test_kunjungan_yang_sudah_selesai_tidak_bisa_diubah(): void
    {
        $dokter = $this->dokter();
        $visit = $this->kunjungan($dokter, $this->pasien(), ['status' => 'selesai']);

        $this->actingAs($dokter->user)
            ->put(route('dokter.kunjungan.simpan', $visit), [
                'subjective' => 'Ulang.',
                'assessment' => 'Ulang.',
            ])
            ->assertSessionHas('peringatan');

        $this->assertDatabaseCount('medical_records', 0);
    }

    public function test_scan_qr_membuka_kunjungan_hari_ini_dan_tercatat(): void
    {
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->kunjungan($dokter, $pasien, ['status' => 'diperiksa']);

        $this->actingAs($dokter->user)
            ->post(route('dokter.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('dokter.kunjungan.show', $visit));

        $this->assertDatabaseHas('qr_scan_logs', [
            'patient_id' => $pasien->id,
            'konteks' => 'pemeriksaan',
        ]);
        $this->assertSame(1, QrScanLog::query()->count());
    }

    public function test_scan_qr_token_tidak_dikenal_tidak_mencatat_apa_pun(): void
    {
        $dokter = $this->dokter();

        $this->actingAs($dokter->user)
            ->post(route('dokter.scan.cari'), ['token' => 'token-ngawur'])
            ->assertSessionHas('peringatan');

        $this->assertSame(0, QrScanLog::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }
}
