<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesainBaruTest extends TestCase
{
    use RefreshDatabase;

    public function test_apoteker_menambah_obat_dan_stok_masuk(): void
    {
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)->post(route('apoteker.stok.store'), [
            'nama' => 'Amoksisilin 500 mg',
            'kategori' => 'Antibiotik',
            'satuan' => 'tablet',
            'stok_awal' => 24,
            'stok_minimum' => 10,
            'tgl_kedaluwarsa' => today()->addMonths(6)->toDateString(),
        ])->assertSessionHas('sukses');

        $obat = Medicine::query()->firstOrFail();
        $this->assertSame(24, $obat->stok);
        $this->assertSame('Antibiotik', $obat->kategori);
        $this->assertDatabaseHas('medicine_stock_movements', ['medicine_id' => $obat->id, 'tipe' => 'masuk', 'jumlah' => 24]);

        $this->actingAs($apoteker)->post(route('apoteker.stok.masuk', $obat), ['jumlah' => 6])->assertSessionHas('sukses');
        $this->assertSame(30, $obat->refresh()->stok);

        $this->actingAs($apoteker)->get(route('apoteker.stok.index'))->assertOk()->assertSee('Amoksisilin 500 mg');
        $this->actingAs($apoteker)->getJson(route('apoteker.stok.show', $obat))->assertOk()->assertJson(['nama' => 'Amoksisilin 500 mg', 'stok' => 30]);
    }

    public function test_selain_apoteker_tidak_boleh_membuka_stok_obat(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)->get(route('apoteker.stok.index'))->assertForbidden();
    }

    public function test_admin_bisa_menonaktifkan_dan_mengaktifkan_akun_staf(): void
    {
        $admin = User::factory()->role('admin')->create();
        $staf = User::factory()->role('petugas')->create(['is_active' => true]);

        $this->actingAs($admin)->post(route('admin.akun-staf.toggle', $staf))->assertSessionHas('sukses');
        $this->assertFalse($staf->refresh()->is_active);

        $this->actingAs($admin)->post(route('admin.akun-staf.toggle', $staf))->assertSessionHas('sukses');
        $this->assertTrue($staf->refresh()->is_active);

        // Akun sendiri tidak bisa dinonaktifkan.
        $this->actingAs($admin)->post(route('admin.akun-staf.toggle', $admin))->assertSessionHas('peringatan');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_bisa_mencari_pasien_dan_akun_staf(): void
    {
        $admin = User::factory()->role('admin')->create(['name' => 'Admin Klinik']);
        $staf = User::factory()->role('dokter')->create(['name' => 'Andi Pratama']);
        Patient::create([
            'nama_lengkap' => 'Siti Aminah', 'no_wa' => '081234567890',
            'tgl_lahir' => '1992-03-12', 'jenis_kelamin' => 'P',
        ]);

        $this->actingAs($admin)->get(route('admin.cari', ['q' => 'Siti']))
            ->assertOk()->assertSee('Siti Aminah');

        $this->actingAs($admin)->get(route('admin.cari', ['q' => 'Andi']))
            ->assertOk()->assertSee('Andi Pratama');
    }

    public function test_petugas_membuka_halaman_konfirmasi_booking_dan_panggil_antrean(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)->get(route('petugas.booking.index'))
            ->assertOk()->assertSee('Konfirmasi Booking Online');

        $this->actingAs($petugas)->get(route('petugas.panggil.index'))
            ->assertOk()->assertSee('Panggil Antrean');
    }

    public function test_apoteker_membuka_halaman_cetak_etiket(): void
    {
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)->get(route('apoteker.etiket.index'))
            ->assertOk()->assertSee('Cetak etiket');
    }

    public function test_asterisk_field_wajib_tersembunyi_sampai_validasi(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)->get(route('admin.akun-staf.index'))
            ->assertOk()
            ->assertSee('required-star text-danger" hidden', false)
            ->assertDontSee('<span class="text-danger">*</span>', false);
    }

    public function test_flash_informasi_tampil_sebagai_toast(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)
            ->withSession(['sukses' => 'Akun Admin Klinik diperbarui.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-toast', false)
            ->assertSee('Akun Admin Klinik diperbarui.')
            ->assertSee('data-tutup-toast', false);
    }
}
