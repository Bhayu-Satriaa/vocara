<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman kunjungan pasien: antrean hari ini, riwayat, resep, tagihan.
 * Semua dibatasi ke data diri yang sedang aktif dipakai akun.
 */
class KunjunganPasienTest extends TestCase
{
    use RefreshDatabase;

    private function dokter(string $nama = 'dr. Ayu'): Doctor
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Pemeriksaan umum']);
        $user = User::factory()->role('dokter')->create(['name' => $nama]);

        return Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-UJI',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);
    }

    /** @return array{0: User, 1: Patient} */
    private function pasien(string $nama = 'Budi Santoso', string $email = 'pasien@klinik.test'): array
    {
        $user = User::factory()->pasien()->create(['email' => $email]);

        $pasien = Patient::query()->create([
            'user_id' => $user->id,
            'no_rm' => 'RM-'.str_pad((string) (Patient::query()->count() + 1), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);

        return [$user, $pasien];
    }

    private function kunjungan(Patient $pasien, Doctor $dokter, array $ubah = []): Visit
    {
        return Visit::query()->create(array_merge([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00',
            'status' => 'menunggu',
            'sumber' => 'online',
        ], $ubah));
    }

    public function test_antrean_hanya_menampilkan_kunjungan_hari_ini_profil_aktif(): void
    {
        $dokter = $this->dokter();
        [$user, $aktif] = $this->pasien();
        [, $keluarga] = $this->pasien('Anak Budi', 'keluarga@klinik.test');
        // Akun multi-profile: data diri keluarga dibuat jadi yang aktif.
        $keluarga->update(['user_id' => $user->id]);
        $keluarga->jadikanUtama();

        $this->kunjungan($keluarga, $dokter, ['jam' => '08:00', 'no_antrian' => 7, 'status' => 'menunggu']);
        $this->kunjungan($aktif, $dokter, ['jam' => '08:30', 'no_antrian' => 8, 'status' => 'menunggu']);
        $this->kunjungan($keluarga, $dokter, ['tgl_kunjungan' => today()->subDay()->toDateString(), 'no_antrian' => 3, 'status' => 'selesai']);

        $this->actingAs($user)
            ->get(route('pasien.antrean'))
            ->assertOk()
            ->assertSee('Anak Budi')
            ->assertSee('#7')
            ->assertDontSee('#8')
            ->assertDontSee('#3');
    }

    public function test_riwayat_resep_dan_tagihan_hanya_profil_aktif_dan_milik_akun(): void
    {
        $dokter = $this->dokter();
        [$user, $aktif] = $this->pasien();
        [, $keluarga] = $this->pasien('Anak Budi', 'keluarga@klinik.test');
        [, $orangLain] = $this->pasien('Orang Lain', 'lain@klinik.test');
        $keluarga->update(['user_id' => $user->id]);
        $keluarga->jadikanUtama();

        $visitAktif = $this->kunjungan($keluarga, $dokter, [
            'tgl_kunjungan' => today()->subDay()->toDateString(),
            'status' => 'selesai',
            'keluhan_awal' => 'keluhan aktif',
        ]);
        $visitLain = $this->kunjungan($orangLain, $dokter, [
            'tgl_kunjungan' => today()->subDay()->toDateString(),
            'jam' => '08:30',
            'status' => 'selesai',
            'keluhan_awal' => 'keluhan rahasia lain',
        ]);
        $this->kunjungan($aktif, $dokter, [
            'tgl_kunjungan' => today()->subDays(2)->toDateString(),
            'status' => 'selesai',
            'keluhan_awal' => 'keluhan bukan profil aktif',
        ]);

        $resep = Prescription::query()->create([
            'visit_id' => $visitAktif->id,
            'doctor_id' => $dokter->id,
            'status' => 'selesai',
            'catatan' => 'habiskan antibiotik',
        ]);
        PrescriptionItem::query()->create([
            'prescription_id' => $resep->id,
            'nama_obat' => 'Amoksisilin 500mg',
            'jumlah' => 10,
            'dosis' => '3x1',
            'aturan_pakai' => 'sesudah makan',
            'harga' => 5000,
        ]);

        $resepLain = Prescription::query()->create([
            'visit_id' => $visitLain->id,
            'doctor_id' => $dokter->id,
            'status' => 'selesai',
        ]);
        PrescriptionItem::query()->create([
            'prescription_id' => $resepLain->id,
            'nama_obat' => 'Obat Rahasia Lain',
            'jumlah' => 5,
            'harga' => 1000,
        ]);

        Payment::query()->create([
            'visit_id' => $visitAktif->id,
            'nomor_kwitansi' => 'KW-0001',
            'total_jasa' => 25000,
            'total_obat' => 5000,
            'total_bayar' => 30000,
            'metode' => 'tunai',
            'status' => 'lunas',
            'dibayar_at' => now(),
        ]);
        Payment::query()->create([
            'visit_id' => $visitLain->id,
            'nomor_kwitansi' => 'KW-RAHASIA',
            'total_bayar' => 99999,
            'status' => 'lunas',
        ]);

        $this->actingAs($user)
            ->get(route('pasien.riwayat'))
            ->assertOk()
            ->assertSee('keluhan aktif')
            ->assertDontSee('keluhan rahasia lain')
            ->assertDontSee('keluhan bukan profil aktif');

        $this->actingAs($user)
            ->get(route('pasien.resep'))
            ->assertOk()
            ->assertSee('Amoksisilin 500mg')
            ->assertSee('habiskan antibiotik')
            ->assertDontSee('Obat Rahasia Lain');

        $this->actingAs($user)
            ->get(route('pasien.tagihan'))
            ->assertOk()
            ->assertSee('KW-0001')
            ->assertSee('Rp 30.000')
            ->assertSee('Lunas')
            ->assertSee('data-buka-modal="modal-tagihan-pasien-', false)
            ->assertDontSee('KW-RAHASIA');
    }

    public function test_tagihan_menampilkan_kunjungan_menunggu_tagihan_kasir(): void
    {
        $dokter = $this->dokter();
        [$user, $pasien] = $this->pasien();

        $this->kunjungan($pasien, $dokter, ['status' => 'pembayaran']);

        $this->actingAs($user)
            ->get(route('pasien.tagihan'))
            ->assertOk()
            ->assertSee('Menunggu tagihan dari kasir');
    }

    public function test_data_polling_antrean_mengikuti_status_terkini_profil_aktif(): void
    {
        $dokter = $this->dokter();
        [$user, $aktif] = $this->pasien();
        [, $keluarga] = $this->pasien('Anak Budi', 'keluarga@klinik.test');
        $keluarga->update(['user_id' => $user->id]);
        $keluarga->jadikanUtama();

        $visit = $this->kunjungan($keluarga, $dokter, ['no_antrian' => 7, 'status' => 'menunggu']);
        $this->kunjungan($aktif, $dokter, ['jam' => '08:30', 'no_antrian' => 8, 'status' => 'menunggu']);
        $this->kunjungan($keluarga, $dokter, ['tgl_kunjungan' => today()->subDay()->toDateString(), 'status' => 'selesai']);

        $this->actingAs($user)
            ->getJson(route('pasien.antrean.data'))
            ->assertOk()
            ->assertJsonCount(1, 'kunjungan')
            ->assertJsonPath('kunjungan.0.id', $visit->id)
            ->assertJsonPath('kunjungan.0.status', 'menunggu')
            ->assertJsonPath('kunjungan.0.no_antrian', 7);

        // Petugas memanggil → status berubah, polling berikutnya melihat status baru.
        $visit->update(['status' => 'diperiksa']);

        $this->actingAs($user)
            ->getJson(route('pasien.antrean.data'))
            ->assertOk()
            ->assertJsonPath('kunjungan.0.status', 'diperiksa');
    }

    public function test_halaman_kunjungan_butuh_profil_lengkap(): void
    {
        $baru = User::factory()->pasien()->create(['email' => 'baru@klinik.test']);

        foreach (['pasien.antrean', 'pasien.riwayat', 'pasien.resep', 'pasien.tagihan'] as $rute) {
            $this->actingAs($baru)
                ->get(route($rute))
                ->assertRedirect(route('pasien.profil'))
                ->assertSessionHas('peringatan');
        }
    }
}
