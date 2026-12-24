<?php

namespace Tests\Feature;

use App\Models\Disease;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QrScanLog;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Desain admin sesuai Figma: modal detail pasien, antrean admin, jadwal dokter kalender, akun staf, pengetahuan, laporan. */
class AdminDesainTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->role('admin')->create(['name' => 'Admin Klinik']);
    }

    private function dokter(Poli $poli, string $nama = 'dr. Andi Pratama'): Doctor
    {
        $user = User::factory()->role('dokter')->create(['name' => $nama]);

        return Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-'.Str::random(5),
            'spesialisasi' => 'Umum',
            'tarif_konsultasi' => 25000,
        ]);
    }

    public function test_data_master_admin_tampil_sesuai_desain_figma(): void
    {
        $admin = $this->admin();
        $poli = Poli::query()->create(['nama' => 'Poli Umum', 'deskripsi' => 'Pemeriksaan umum dan konsultasi awal', 'is_active' => true]);
        $this->dokter($poli, 'dr. Ayu Lestari');
        Service::query()->create(['nama' => 'Konsultasi Dokter', 'kategori' => 'konsultasi', 'tarif' => 25000, 'is_active' => true]);
        Disease::query()->create(['kode_icd10' => 'J06.9', 'nama' => 'Infeksi saluran pernapasan akut (ISPA)']);

        $this->actingAs($admin)->get(route('admin.data-master.index', 'poli'))
            ->assertOk()
            ->assertSee('Kelola data referensi klinik yang dipakai pendaftaran, pemeriksaan, dan pembayaran.')
            ->assertSee('Tambah poli')
            ->assertSee('Layanan & tarif')
            ->assertSee('Kode ICD-10')
            ->assertSee('Poli Umum')
            ->assertSee('Pemeriksaan umum dan konsultasi awal')
            ->assertSee('Menampilkan 1–1 dari 1')
            ->assertSee('id="modal-data-master"', false)
            ->assertSee('id="modal-hapus-data-master"', false)
            ->assertSee('Hapus data ini?')
            ->assertSee('Data yang dihapus tidak dapat dikembalikan.')
            ->assertSee('data-buka-data-master', false)
            ->assertSee('data-buka-hapus-data-master', false);

        $this->actingAs($admin)->get(route('admin.data-master.index', 'dokter'))
            ->assertOk()
            ->assertSee('Tarif konsultasi')
            ->assertSee('dr. Ayu Lestari')
            ->assertSee('Rp25.000')
            ->assertSee('Ubah')
            ->assertSee('Hapus');

        $this->actingAs($admin)->get(route('admin.data-master.index', 'layanan'))
            ->assertOk()
            ->assertSee('Konsultasi Dokter')
            ->assertSee('Rp25.000')
            ->assertSee('Tambah layanan & tarif');

        $this->actingAs($admin)->get(route('admin.data-master.index', 'icd10'))
            ->assertOk()
            ->assertSee('J06.9')
            ->assertSee('Infeksi saluran pernapasan akut (ISPA)')
            ->assertSee('Tambah kode icd-10');
    }

    public function test_detail_pasien_admin_tersedia_dalam_bentuk_json_untuk_modal(): void
    {
        $admin = $this->admin();
        $poli = Poli::query()->create(['nama' => 'Poli Umum']);
        $dokter = $this->dokter($poli);
        $pasien = Patient::query()->create([
            'nama_lengkap' => 'Siti Aminah', 'no_rm' => 'RM-000214', 'no_wa' => '081234567890',
            'tgl_lahir' => '1992-03-12', 'jenis_kelamin' => 'P', 'alamat' => 'Jl. Melati No. 5',
            'qr_token' => (string) Str::uuid(), 'verification_status' => 'terverifikasi',
        ]);
        Visit::query()->create([
            'patient_id' => $pasien->id, 'doctor_id' => $dokter->id, 'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(), 'jam' => '08:00', 'status' => 'selesai', 'no_antrian' => 1,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.pasien.show', ['pasien' => $pasien, 'format' => 'json']))
            ->assertOk()
            ->assertJsonPath('nama_lengkap', 'Siti Aminah')
            ->assertJsonPath('statistik.total_kunjungan', 1)
            ->assertJsonPath('statistik.poli_terakhir', 'Poli Umum')
            ->assertJsonStructure(['qr_svg', 'qr_token', 'riwayat', 'cetak_url']);

        // qr_svg harus string SVG, bukan objek HtmlString.
        $qr = $this->actingAs($admin)
            ->getJson(route('admin.pasien.show', ['pasien' => $pasien, 'format' => 'json']))
            ->json('qr_svg');
        $this->assertIsString($qr);
        $this->assertStringContainsString('<svg', $qr);
    }

    public function test_dashboard_admin_tidak_lagi_menampilkan_tombol_tambah_akun(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.akun-staf.create'))
            ->assertDontSee('Tambah akun');
    }

    public function test_admin_melihat_halaman_antrean_desain_baru_dan_petugas_tetap_punya_halaman_sendiri(): void
    {
        $admin = $this->admin();
        $petugas = User::factory()->role('petugas')->create();
        $poli = Poli::query()->create(['nama' => 'Poli Umum']);
        $dokter = $this->dokter($poli);
        $pasien = Patient::query()->create([
            'nama_lengkap' => 'Dewi Sartika', 'no_wa' => '085722223333',
            'tgl_lahir' => '1998-02-21', 'jenis_kelamin' => 'P', 'verification_status' => 'belum',
        ]);
        Visit::query()->create([
            'patient_id' => $pasien->id, 'doctor_id' => $dokter->id, 'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(), 'jam' => '09:20', 'status' => 'menunggu', 'no_antrian' => 15,
        ]);

        $this->actingAs($admin)->get(route('petugas.antrean.index'))
            ->assertOk()
            ->assertSee('Kelola antrean pasien hari ini dan verifikasi data diri pendaftar walk-in.')
            ->assertSee('Booking online (')
            ->assertSee('Dewi Sartika')
            ->assertSee('Belum ada RM')
            ->assertSee('Verifikasi data diri')
            ->assertSee('Tolak pendaftaran?');

        $this->actingAs($petugas)->get(route('petugas.antrean.index'))
            ->assertOk()
            ->assertSee('Cari data pasien terdaftar sekaligus pantau antrean hari ini.')
            ->assertSee('Booking online (')
            ->assertSee('Antrean hari ini');
    }

    public function test_jadwal_dokter_tampil_sebagai_kalender_mingguan(): void
    {
        $admin = $this->admin();
        $poli = Poli::query()->create(['nama' => 'Poli Umum']);
        $dokter = $this->dokter($poli);
        $dokter->schedules()->create([
            'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '12:00',
            'durasi_slot' => 30, 'kuota' => 20, 'is_active' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.jadwal-dokter.index'))
            ->assertOk()
            ->assertSee('Kalender praktik dokter mingguan per poli.')
            ->assertSee('dr. Andi Pratama')
            ->assertSee('Kuota 20')
            ->assertSee('Tutup')
            ->assertSee('Atur jadwal')
            ->assertSee('data-jadwal-dokter="'.$dokter->id.'"', false)
            ->assertSee('modal-jadwal-dokter');

        $this->actingAs($admin)
            ->getJson(route('admin.jadwal-dokter.show', ['dokter' => $dokter, 'format' => 'json']))
            ->assertOk()
            ->assertJsonPath('nama', 'dr. Andi Pratama')
            ->assertJsonPath('jadwal.0.hari', 'Senin')
            ->assertJsonPath('jadwal.0.jam_mulai', '08:00')
            ->assertJsonStructure(['hari_tersedia', 'update_base', 'store_url']);
    }

    public function test_akun_staf_menampilkan_tab_dengan_jumlah_per_role(): void
    {
        $admin = $this->admin();
        User::factory()->role('dokter')->create();
        User::factory()->role('apoteker')->create();

        $this->actingAs($admin)->get(route('admin.akun-staf.index'))
            ->assertOk()
            ->assertSee('Semua (3)')
            ->assertSee('dokter (1)')
            ->assertSee('apoteker (1)');
    }

    public function test_laporan_menampilkan_dua_panel_desain_baru(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan & Log Aktivitas')
            ->assertSee('Tanpa kunjungan batal.')
            ->assertSee('Ekspor CSV')
            ->assertSee('Semua aksi')
            ->assertSee('Cari pengguna atau detail...');
    }

    public function test_scan_qr_pasien_lebar_dua_kolom_dengan_scan_terakhir(): void
    {
        $admin = $this->admin();
        $pasien = Patient::query()->create([
            'nama_lengkap' => 'Siti Aminah', 'no_rm' => 'RM-000214', 'no_wa' => '081234567890',
            'tgl_lahir' => '1992-03-12', 'jenis_kelamin' => 'P', 'qr_token' => (string) Str::uuid(),
            'verification_status' => 'terverifikasi',
        ]);
        QrScanLog::query()->create([
            'patient_id' => $pasien->id, 'scanned_by' => $admin->id, 'konteks' => 'checkin',
        ]);

        $this->actingAs($admin)->get(route('petugas.scan'))
            ->assertOk()
            ->assertSee('Pindai kartu QR pasien untuk check-in dan verifikasi identitas.')
            ->assertSee('Scan terakhir')
            ->assertSee('Berhasil')
            ->assertSee('RM-000214');
    }
}
