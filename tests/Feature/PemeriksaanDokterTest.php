<?php

namespace Tests\Feature;


use App\Models\Disease;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordDiagnosis;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\PrescriptionItem;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemeriksaanDokterTest extends TestCase
{
    use RefreshDatabase;

    private function buatDokter(string $nama = 'dr. Ayu Lestari', string $namaPoli = 'Poli Umum'): array
    {
        $poli = Poli::query()->firstOrCreate(['nama' => $namaPoli], ['is_active' => true]);
        $user = User::factory()->role('dokter')->create(['name' => $nama]);
        $doctor = Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-'.fake()->unique()->numerify('####'),
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);

        return [$user, $doctor, $poli];
    }

    private function buatPasien(string $nama = 'Budi Santoso'): Patient
    {
        return Patient::query()->create([
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'alergi' => 'Seafood',
        ]);
    }

    public function test_role_selain_dokter_ditolak_membuka_antrean_dokter(): void
    {
        $this->get(route('dokter.antrean.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('dokter.antrean.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->pasien()->create())
            ->get(route('dokter.antrean.index'))
            ->assertForbidden();
    }

    public function test_dokter_tanpa_profil_doctors_tetap_bisa_membuka_dashboard_dan_antrean(): void
    {
        $userDokter = User::factory()->role('dokter')->create();

        $this->actingAs($userDokter)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Profil dokter belum tertaut');

        $this->actingAs($userDokter)
            ->get(route('dokter.antrean.index'))
            ->assertOk()
            ->assertSee('Profil dokter belum tertaut');
    }

    public function test_dokter_hanya_melihat_antrean_pasien_miliknya_hari_ini(): void
    {
        [$userA, $dokterA, $poli] = $this->buatDokter('dr. Ayu', 'Poli Umum');
        [, $dokterB] = $this->buatDokter('dr. Beni', 'Poli Gigi');

        $pasienA = $this->buatPasien('Pasien Milik Ayu');
        $pasienB = $this->buatPasien('Pasien Milik Beni');
        $pasienBooking = $this->buatPasien('Pasien Belum Checkin');

        Visit::query()->create([
            'patient_id' => $pasienA->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
            'keluhan_awal' => 'Demam sejak kemarin',
        ]);

        Visit::query()->create([
            'patient_id' => $pasienBooking->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:30:00',
            'status' => 'booking',
        ]);

        Visit::query()->create([
            'patient_id' => $pasienB->id,
            'doctor_id' => $dokterB->id,
            'poli_id' => $dokterB->poli_id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
        ]);

        $this->actingAs($userA)
            ->get(route('dokter.antrean.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Ayu')
            ->assertSee('Demam sejak kemarin')
            ->assertDontSee('Pasien Milik Beni')
            ->assertDontSee('Pasien Belum Checkin');

        $this->actingAs($userA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pasien Milik Ayu');
    }

    public function test_dokter_bisa_memulai_pemeriksaan_dan_tercatat_di_log(): void
    {
        [$userA, $dokterA, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien('Siti Aminah');

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
        ]);

        $this->actingAs($userA)
            ->post(route('dokter.kunjungan.mulai', $visit))
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('visits', [
            'id' => $visit->id,
            'status' => 'diperiksa',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $userA->id,
            'aksi' => 'mulai_pemeriksaan',
            'subjek_id' => $visit->id,
        ]);
    }

    public function test_tanggal_filter_tidak_valid_jatuh_kembali_ke_hari_ini(): void
    {
        [$userA, $dokterA, $poli] = $this->buatDokter('dr. Ayu');
        $pasien = $this->buatPasien('Pasien Hari Ini');

        Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
        ]);

        foreach (['2026-99-99', '2026-02-30', 'bukan-tanggal'] as $tanggalNgawur) {
            $this->actingAs($userA)
                ->get(route('dokter.antrean.index', ['tanggal' => $tanggalNgawur]))
                ->assertOk()
                ->assertSee('Pasien Hari Ini');
        }
    }

    public function test_dokter_tidak_bisa_memulai_pemeriksaan_pasien_dokter_lain(): void
    {
        [$userA] = $this->buatDokter('dr. Ayu');
        [, $dokterB, $poliB] = $this->buatDokter('dr. Beni', 'Poli Gigi');
        $pasien = $this->buatPasien();

        $visitLain = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterB->id,
            'poli_id' => $poliB->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
        ]);

        $this->actingAs($userA)
            ->post(route('dokter.kunjungan.mulai', $visitLain))
            ->assertForbidden();

        $this->assertDatabaseHas('visits', [
            'id' => $visitLain->id,
            'status' => 'menunggu',
        ]);
    }

    public function test_item_resep_teks_bebas_bisa_disimpan_tanpa_medicine_id(): void
    {
        [, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $resep = Prescription::query()->create([
            'visit_id' => $visit->id,
            'doctor_id' => $dokter->id,
            'status' => 'menunggu',
            'catatan' => 'Habiskan antibiotik',
        ]);

        $item = PrescriptionItem::query()->create([
            'prescription_id' => $resep->id,
            'medicine_id' => null,
            'nama_obat' => 'Paracetamol 500 mg',
            'jumlah' => 10,
            'dosis' => '500 mg',
            'aturan_pakai' => '3x1 sesudah makan',
            'harga' => 0,
        ]);

        $this->assertDatabaseHas('prescription_items', [
            'id' => $item->id,
            'medicine_id' => null,
            'nama_obat' => 'Paracetamol 500 mg',
            'dosis' => '500 mg',
            'aturan_pakai' => '3x1 sesudah makan',
        ]);
    }

    public function test_dokter_bisa_membuka_halaman_pemeriksaan_melihat_riwayat_triase_dan_tercatat_akses(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien('Dewi Kartika');

        $ispa = Disease::query()->create(['kode_icd10' => 'J06.9', 'nama' => 'Infeksi saluran pernapasan akut']);

        // Kunjungan lama yang sudah punya rekam medis
        $kunjunganLama = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->subDays(10)->toDateString(),
            'jam' => '09:00:00',
            'no_antrian' => 1,
            'status' => 'selesai',
        ]);
        $mrLama = MedicalRecord::query()->create([
            'visit_id' => $kunjunganLama->id,
            'subjective' => 'Batuk kering 3 hari sebelumnya',
            'assessment' => 'ISPA ringan',
        ]);
        MedicalRecordDiagnosis::query()->create([
            'medical_record_id' => $mrLama->id,
            'disease_id' => $ispa->id,
            'tipe' => 'primer',
        ]);

        // Kunjungan hari ini yang sedang diperiksa + triase chatbot
        $kunjunganKini = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00:00',
            'no_antrian' => 2,
            'status' => 'diperiksa',
            'keluhan_awal' => 'Demam tinggi sejak semalam',
        ]);

        $this->actingAs($user)
            ->get(route('dokter.kunjungan.periksa', $kunjunganKini))
            ->assertOk()
            ->assertSee('Dewi Kartika')
            ->assertSee('Seafood')
            ->assertSee('Demam tinggi sejak semalam')
            ->assertSee('Keluhan awal pasien')
            ->assertSee('Batuk kering 3 hari sebelumnya')
            ->assertSee('J06.9');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'aksi' => 'akses_rekam_medis',
            'subjek_id' => $kunjunganKini->id,
        ]);
    }

    public function test_halaman_periksa_menolak_kunjungan_belum_mulai_batal_dan_dokter_lain(): void
    {
        [$userA, $dokterA, $poliA] = $this->buatDokter('dr. Ayu');
        [, $dokterB, $poliB] = $this->buatDokter('dr. Beni', 'Poli Gigi');
        $pasien = $this->buatPasien();

        $menunggu = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poliA->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
        ]);

        $batal = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterA->id,
            'poli_id' => $poliA->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:30:00',
            'status' => 'batal',
        ]);

        $milikDokterLain = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokterB->id,
            'poli_id' => $poliB->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:00:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($userA)
            ->get(route('dokter.kunjungan.periksa', $menunggu))
            ->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]))
            ->assertSessionHas('peringatan');

        $this->actingAs($userA)
            ->get(route('dokter.kunjungan.periksa', $batal))
            ->assertRedirect(route('dokter.antrean.index'))
            ->assertSessionHas('peringatan');

        $this->actingAs($userA)
            ->get(route('dokter.kunjungan.periksa', $milikDokterLain))
            ->assertForbidden();

        $this->actingAs($userA)
            ->post(route('dokter.kunjungan.simpan', $milikDokterLain), ['aksi' => 'draf'])
            ->assertForbidden();

        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('dokter.kunjungan.periksa', $menunggu))
            ->assertForbidden();
    }

    public function test_simpan_draf_menjaga_status_diperiksa_dan_bisa_menghapus_draf_resep_bila_dikosongkan(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();
        $penyakit = Disease::query()->create(['kode_icd10' => 'R50.9', 'nama' => 'Demam, tidak spesifik']);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:30:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'draf',
                'subjective' => 'Badan terasa hangat',
                'tekanan_darah' => '115/75',
                'suhu' => '37.8',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                ],
                'resep_items' => [
                    ['nama_obat' => 'Paracetamol 500 mg', 'jumlah' => 6, 'dosis' => '500 mg', 'aturan_pakai' => '3x1'],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('visits', ['id' => $visit->id, 'status' => 'diperiksa']);
        $this->assertDatabaseHas('medical_records', ['visit_id' => $visit->id, 'tekanan_darah' => '115/75']);
        $this->assertDatabaseHas('prescriptions', ['visit_id' => $visit->id, 'status' => 'menunggu']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'aksi' => 'simpan_draf_pemeriksaan']);

        // Simpan draf ulang dengan baris resep kosong -> draf resep lama dihapus.
        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'draf',
                'subjective' => 'Badan terasa hangat sejak pagi',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                ],
                'resep_items' => [
                    ['nama_obat' => '', 'jumlah' => '', 'dosis' => '', 'aturan_pakai' => ''],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit));

        $this->assertDatabaseMissing('prescriptions', ['visit_id' => $visit->id]);
    }

    public function test_selesai_pemeriksaan_dengan_resep_teks_bebas_memindahkan_status_ke_farmasi(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien('Ahmad Fauzi');
        $primer = Disease::query()->create(['kode_icd10' => 'J06.9', 'nama' => 'ISPA']);
        $sekunder = Disease::query()->create(['kode_icd10' => 'R50.9', 'nama' => 'Demam']);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Demam dan batuk berdahak 2 hari',
                'objective' => 'Faring tampak hiperemis',
                'assessment' => 'ISPA akut dengan febris',
                'plan' => 'Istirahat cukup, minum air hangat, terapi simtomatik',
                'tekanan_darah' => '120/80',
                'suhu' => '38.2',
                'nadi' => 88,
                'napas' => 20,
                'berat_badan' => 65.5,
                'tinggi_badan' => 170,
                'diinput_via_suara' => '0',
                'diagnosis' => [
                    ['disease_id' => $primer->id, 'tipe' => 'primer'],
                    ['disease_id' => $sekunder->id, 'tipe' => 'sekunder'],
                ],
                'catatan_resep' => 'Diminum sesudah makan',
                'resep_items' => [
                    ['nama_obat' => 'Paracetamol 500 mg', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan_pakai' => '3x1 bila demam'],
                    ['nama_obat' => 'Ambroxol Syrup', 'jumlah' => 1, 'dosis' => '15 mg/5ml', 'aturan_pakai' => '3x1 sendok takar'],
                ],
            ])
            ->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('visits', [
            'id' => $visit->id,
            'status' => 'farmasi',
        ]);

        $rekam = MedicalRecord::query()->where('visit_id', $visit->id)->firstOrFail();
        $this->assertSame('120/80', $rekam->tekanan_darah);
        $this->assertSame(88, $rekam->nadi);
        $this->assertFalse($rekam->diinput_via_suara);

        $this->assertDatabaseHas('medical_record_diagnoses', [
            'medical_record_id' => $rekam->id,
            'disease_id' => $primer->id,
            'tipe' => 'primer',
        ]);
        $this->assertDatabaseHas('medical_record_diagnoses', [
            'medical_record_id' => $rekam->id,
            'disease_id' => $sekunder->id,
            'tipe' => 'sekunder',
        ]);

        $resep = Prescription::query()->where('visit_id', $visit->id)->firstOrFail();
        $this->assertSame('menunggu', $resep->status);
        $this->assertSame('Diminum sesudah makan', $resep->catatan);
        $this->assertDatabaseCount('prescription_items', 2);
        $this->assertDatabaseHas('prescription_items', [
            'prescription_id' => $resep->id,
            'medicine_id' => null,
            'nama_obat' => 'Paracetamol 500 mg',
            'jumlah' => 10,
            'harga' => 0,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'aksi' => 'selesai_pemeriksaan',
            'subjek_id' => $visit->id,
        ]);
    }

    public function test_selesai_pemeriksaan_tanpa_resep_memindahkan_status_langsung_ke_pembayaran(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();
        $penyakit = Disease::query()->create(['kode_icd10' => 'M54.5', 'nama' => 'Nyeri punggung bawah']);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '11:00:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Pegel punggung setelah mengangkat barang',
                'assessment' => 'Low back pain mekanik',
                'plan' => 'Fisioterapi ringan dan peregangan',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                ],
                'resep_items' => [
                    ['nama_obat' => '', 'jumlah' => '', 'dosis' => '', 'aturan_pakai' => ''],
                ],
            ])
            ->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('visits', [
            'id' => $visit->id,
            'status' => 'pembayaran',
        ]);
        $this->assertDatabaseMissing('prescriptions', ['visit_id' => $visit->id]);
    }

    public function test_validasi_pemeriksaan_menolak_input_tidak_valid_saat_selesai(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();
        $penyakit = Disease::query()->create(['kode_icd10' => 'K30', 'nama' => 'Dispepsia']);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '11:30:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($user)
            ->from(route('dokter.kunjungan.periksa', $visit))
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => '',
                'assessment' => '',
                'tekanan_darah' => 'tidak-valid',
                'suhu' => '99',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                    ['disease_id' => $penyakit->id, 'tipe' => 'sekunder'],
                ],
                'resep_items' => [
                    ['nama_obat' => '', 'jumlah' => 5, 'dosis' => '500 mg', 'aturan_pakai' => '3x1'],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit))
            ->assertSessionHasErrors([
                'subjective',
                'assessment',
                'tekanan_darah',
                'suhu',
                'diagnosis',
                'resep_items.0.nama_obat',
            ]);

        $this->assertDatabaseHas('visits', ['id' => $visit->id, 'status' => 'diperiksa']);
    }

    public function test_kunjungan_yang_sudah_selesai_tampil_mode_baca_saja_dan_tidak_bisa_diubah(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();
        $penyakit = Disease::query()->create(['kode_icd10' => 'I10', 'nama' => 'Hipertensi esensial']);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '12:00:00',
            'no_antrian' => 1,
            'status' => 'farmasi',
        ]);

        MedicalRecord::query()->create([
            'visit_id' => $visit->id,
            'subjective' => 'Pusing sejak pagi',
            'assessment' => 'Hipertensi terkontrol',
        ]);

        $this->actingAs($user)
            ->get(route('dokter.kunjungan.periksa', $visit))
            ->assertOk()
            ->assertSee('mode baca saja')
            ->assertSee('Pusing sejak pagi')
            ->assertDontSee('Selesaikan Pemeriksaan');

        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Diubah paksa',
                'assessment' => 'Diubah paksa',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit))
            ->assertSessionHas('peringatan');

        $this->assertDatabaseHas('medical_records', [
            'visit_id' => $visit->id,
            'subjective' => 'Pusing sejak pagi',
        ]);
    }

    private function buatVisitDiperiksa(): array
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien();

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '13:00:00',
            'no_antrian' => 1,
            'status' => 'diperiksa',
        ]);

        return [$user, $visit];
    }

    public function test_diagnosis_icd10_manual_disimpan_ke_data_induk(): void
    {
        [$user, $visit] = $this->buatVisitDiperiksa();

        $this->actingAs($user)
            ->get(route('dokter.kunjungan.periksa', $visit))
            ->assertOk()
            ->assertSee('Ketik manual (tidak ada di daftar)')
            ->assertSee('kode_manual', false)
            ->assertSee('nama_manual', false);

        $this->actingAs($user)
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Tebalnya kulit di telapak kaki',
                'assessment' => 'Kalus kulit',
                'diagnosis' => [
                    ['disease_id' => '__manual__', 'kode_manual' => 'l84.0', 'nama_manual' => 'Kalus kulit', 'tipe' => 'primer'],
                ],
            ])
            ->assertRedirect(route('dokter.antrean.index', ['tanggal' => today()->toDateString()]))
            ->assertSessionHas('sukses');

        $disease = Disease::query()->where('kode_icd10', 'L84.0')->first();
        $this->assertNotNull($disease);
        $this->assertSame('Kalus kulit', $disease->nama);
        $this->assertDatabaseHas('medical_record_diagnoses', [
            'disease_id' => $disease->id,
            'tipe' => 'primer',
        ]);
    }

    public function test_diagnosis_icd10_manual_wajib_kode_format_dan_nama(): void
    {
        [$user, $visit] = $this->buatVisitDiperiksa();

        $this->actingAs($user)
            ->from(route('dokter.kunjungan.periksa', $visit))
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Keluhan',
                'assessment' => 'Assessment',
                'diagnosis' => [
                    ['disease_id' => '__manual__', 'kode_manual' => '', 'nama_manual' => 'Ada nama tanpa kode', 'tipe' => 'primer'],
                    ['disease_id' => '__manual__', 'kode_manual' => '123', 'nama_manual' => 'Kode salah format', 'tipe' => 'sekunder'],
                    ['disease_id' => '__manual__', 'kode_manual' => 'Z99.9', 'nama_manual' => '', 'tipe' => 'sekunder'],
                ],
            ])
            ->assertRedirect(route('dokter.kunjungan.periksa', $visit))
            ->assertSessionHasErrors([
                'diagnosis.0.kode_manual',
                'diagnosis.1.kode_manual',
                'diagnosis.2.nama_manual',
            ]);

        $this->assertDatabaseMissing('diseases', ['kode_icd10' => 'Z99.9']);
        $this->assertDatabaseHas('visits', ['id' => $visit->id, 'status' => 'diperiksa']);
    }

    public function test_diagnosis_icd10_manual_duplikat_dengan_pilihan_daftar_ditolak(): void
    {
        [$user, $visit] = $this->buatVisitDiperiksa();
        $penyakit = Disease::query()->create(['kode_icd10' => 'K30', 'nama' => 'Dispepsia']);

        $this->actingAs($user)
            ->from(route('dokter.kunjungan.periksa', $visit))
            ->post(route('dokter.kunjungan.simpan', $visit), [
                'aksi' => 'selesai',
                'subjective' => 'Mual',
                'assessment' => 'Dispepsia',
                'diagnosis' => [
                    ['disease_id' => $penyakit->id, 'tipe' => 'primer'],
                    ['disease_id' => '__manual__', 'kode_manual' => 'k30', 'nama_manual' => 'Dispepsia', 'tipe' => 'sekunder'],
                ],
            ])
            ->assertSessionHasErrors(['diagnosis']);

        $this->assertSame(1, Disease::query()->where('kode_icd10', 'K30')->count());
    }

    public function test_kartu_dashboard_dokter_menautkan_ke_antrean_terfilter(): void
    {
        [$user] = $this->buatDokter();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(e(route('dokter.antrean.index', ['status' => 'semua'])), false)
            ->assertSee(e(route('dokter.antrean.index', ['status' => 'menunggu'])), false)
            ->assertSee(e(route('dokter.antrean.index', ['status' => 'diperiksa'])), false)
            ->assertSee(e(route('dokter.antrean.index', ['status' => 'selesai_periksa'])), false);
    }

    public function test_riwayat_rekam_medis_hanya_menampilkan_kunjungan_sebelum_hari_ini(): void
    {
        [$user, $dokter, $poli] = $this->buatDokter();
        $pasien = $this->buatPasien('Sari Hari Ini');

        $kunjunganKemarin = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->subDay()->toDateString(),
            'jam' => '09:00:00',
            'no_antrian' => 1,
            'status' => 'selesai',
        ]);
        MedicalRecord::query()->create([
            'visit_id' => $kunjunganKemarin->id,
            'subjective' => 'Keluhan kemarin masih tampil',
        ]);

        // Kunjungan hari ini sudah selesai + punya rekam medis: tidak boleh dianggap riwayat.
        $kunjunganHariIni = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00:00',
            'no_antrian' => 2,
            'status' => 'farmasi',
        ]);
        MedicalRecord::query()->create([
            'visit_id' => $kunjunganHariIni->id,
            'subjective' => 'Keluhan pagi ini bukan riwayat',
        ]);

        $kunjunganAktif = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00:00',
            'no_antrian' => 3,
            'status' => 'diperiksa',
        ]);

        $this->actingAs($user)
            ->get(route('dokter.kunjungan.periksa', $kunjunganAktif))
            ->assertOk()
            ->assertSee('Keluhan kemarin masih tampil')
            ->assertDontSee('Keluhan pagi ini bukan riwayat');

        $this->actingAs($user)
            ->get(route('dokter.riwayat'))
            ->assertOk()
            ->assertSee('1 rekam medis')
            ->assertDontSee('2 rekam medis');
    }
}
