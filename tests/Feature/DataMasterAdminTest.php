<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\Poli;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMasterAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_kelola_poli(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)->post(route('admin.data-master.store', 'poli'), [
            'nama' => 'Poli Anak', 'deskripsi' => 'Kesehatan anak', 'is_active' => '1',
        ])->assertRedirect(route('admin.data-master.index', 'poli'));

        $poli = Poli::where('nama', 'Poli Anak')->first();
        $this->assertNotNull($poli);
        $this->assertTrue($poli->is_active);

        $this->actingAs($admin)->put(route('admin.data-master.update', ['poli', $poli->id]), [
            'nama' => 'Poli Anak', 'deskripsi' => 'Diubah',
        ])->assertRedirect(route('admin.data-master.index', 'poli'));
        $this->assertFalse($poli->refresh()->is_active);
        $this->assertSame('Diubah', $poli->deskripsi);

        // Poli yang sudah dipakai dokter tidak boleh dihapus.
        $dokterUser = User::factory()->role('dokter')->create();
        Doctor::create(['user_id' => $dokterUser->id, 'poli_id' => $poli->id]);

        $this->actingAs($admin)->delete(route('admin.data-master.destroy', ['poli', $poli->id]))
            ->assertSessionHas('peringatan');
        $this->assertDatabaseHas('polis', ['id' => $poli->id]);
    }

    public function test_admin_bisa_kelola_dokter_dan_akun_terkait(): void
    {
        $admin = User::factory()->role('admin')->create();
        $poli = Poli::create(['nama' => 'Poli Umum']);
        $akun = User::factory()->role('dokter')->create(['name' => 'dr. Baru']);

        $this->actingAs($admin)->post(route('admin.data-master.store', 'dokter'), [
            'user_id' => $akun->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-1',
            'spesialisasi' => 'Umum',
            'tarif_konsultasi' => 30000,
        ])->assertRedirect(route('admin.data-master.index', 'dokter'));

        $dokter = Doctor::where('user_id', $akun->id)->first();
        $this->assertNotNull($dokter);
        $this->assertSame('30000.00', $dokter->tarif_konsultasi);

        $this->actingAs($admin)->put(route('admin.data-master.update', ['dokter', $dokter->id]), [
            'poli_id' => $poli->id,
            'no_str' => 'STR-1',
            'spesialisasi' => 'Anak',
            'tarif_konsultasi' => 45000,
        ])->assertRedirect(route('admin.data-master.index', 'dokter'));
        $this->assertSame('Anak', $dokter->refresh()->spesialisasi);

        // Akun yang sudah punya profil dokter tidak muncul lagi di pilihan tambah.
        $this->actingAs($admin)->get(route('admin.data-master.create', 'dokter'))
            ->assertOk()
            ->assertDontSee('dr. Baru');

        $this->actingAs($admin)->delete(route('admin.data-master.destroy', ['dokter', $dokter->id]))
            ->assertRedirect(route('admin.data-master.index', 'dokter'));
        $this->assertDatabaseMissing('doctors', ['id' => $dokter->id]);
    }

    public function test_dokter_tidak_boleh_ditambah_dua_kali_dan_role_salah_ditolak(): void
    {
        $admin = User::factory()->role('admin')->create();
        $poli = Poli::create(['nama' => 'Poli Umum']);
        $akunDokter = User::factory()->role('dokter')->create();
        $akunPetugas = User::factory()->role('petugas')->create();
        Doctor::create(['user_id' => $akunDokter->id, 'poli_id' => $poli->id]);

        $this->actingAs($admin)->post(route('admin.data-master.store', 'dokter'), [
            'user_id' => $akunDokter->id, 'poli_id' => $poli->id, 'tarif_konsultasi' => 1000,
        ])->assertSessionHasErrors('user_id');

        $this->actingAs($admin)->post(route('admin.data-master.store', 'dokter'), [
            'user_id' => $akunPetugas->id, 'poli_id' => $poli->id, 'tarif_konsultasi' => 1000,
        ])->assertSessionHasErrors('user_id');
    }

    public function test_admin_bisa_kelola_layanan_dan_icd10(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)->post(route('admin.data-master.store', 'layanan'), [
            'nama' => 'Cek Darah', 'kategori' => 'Laboratorium', 'tarif' => 75000, 'is_active' => '1',
        ])->assertRedirect(route('admin.data-master.index', 'layanan'));
        $layanan = Service::where('nama', 'Cek Darah')->first();
        $this->assertNotNull($layanan);

        $this->actingAs($admin)->post(route('admin.data-master.store', 'icd10'), [
            'kode_icd10' => 'J06.9', 'nama' => 'Infeksi saluran pernapasan atas akut',
        ])->assertRedirect(route('admin.data-master.index', 'icd10'));
        $penyakit = Disease::where('kode_icd10', 'J06.9')->first();
        $this->assertNotNull($penyakit);

        $this->actingAs($admin)->post(route('admin.data-master.store', 'icd10'), [
            'kode_icd10' => 'J06.9', 'nama' => 'Duplikat',
        ])->assertSessionHasErrors('kode_icd10');

        $this->actingAs($admin)->get(route('admin.data-master.index', 'icd10'))
            ->assertOk()->assertSee('J06.9');

        $this->assertSame(2, ActivityLog::where('aksi', 'data_master_tambah')->count());
    }

    public function test_selain_admin_tidak_boleh_membuka_data_master(): void
    {
        User::factory()->role('dokter')->create();

        $this->actingAs(User::factory()->role('dokter')->create())
            ->get(route('admin.data-master.index', 'poli'))
            ->assertForbidden();
    }
}
