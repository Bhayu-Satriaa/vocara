<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Modul farmasi: daftar resep, status resep (menunggu → disiapkan → selesai),
 * serah obat lewat QR, dan cetak etiket.
 */
class FarmasiSerahObatTest extends TestCase
{
    use RefreshDatabase;

    private function dataResep(): array
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Pemeriksaan umum']);
        $dokterUser = User::factory()->role('dokter')->create(['name' => 'dr. Ayu']);
        $dokter = Doctor::query()->create([
            'user_id' => $dokterUser->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-UJI',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);

        $pasien = Patient::query()->create([
            'user_id' => User::factory()->pasien()->create()->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
        ]);

        $visit = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '09:00',
            'no_antrian' => 1,
            'status' => 'farmasi',
            'sumber' => 'online',
        ]);

        $resep = Prescription::query()->create([
            'visit_id' => $visit->id,
            'doctor_id' => $dokter->id,
            'status' => 'menunggu',
            'catatan' => 'Habiskan antibiotik.',
        ]);

        $resep->items()->create([
            'nama_obat' => 'Amoksisilin 500 mg',
            'jumlah' => 10,
            'dosis' => '500 mg',
            'aturan_pakai' => '3x1 sesudah makan',
            'harga' => 0,
        ]);

        return [$visit, $resep, $pasien];
    }

    public function test_apoteker_bisa_membuka_daftar_resep(): void
    {
        [, $resep] = $this->dataResep();

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('apoteker.resep.index'))
            ->assertOk()
            ->assertSee('Resep Masuk')
            ->assertSee('Budi Santoso')
            ->assertSee($resep->visit->patient->no_rm);
    }

    public function test_role_lain_tidak_bisa_membuka_modul_farmasi(): void
    {
        $this->actingAs(User::factory()->role('dokter')->create())
            ->get(route('apoteker.resep.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('apoteker.scan'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('apoteker.resep.index'))->assertRedirect(route('login'));
    }

    public function test_resep_ditandai_disiapkan_dan_mencatat_apoteker(): void
    {
        [, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)
            ->post(route('apoteker.resep.siapkan', $resep))
            ->assertSessionHas('sukses');

        $resep->refresh();
        $this->assertSame('disiapkan', $resep->status);
        $this->assertSame($apoteker->id, $resep->apoteker_id);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'resep_disiapkan']);
    }

    public function test_serah_obat_menyelesaikan_resep_dan_mengirim_kunjungan_ke_pembayaran(): void
    {
        [$visit, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)
            ->post(route('apoteker.resep.serahkan', $resep))
            ->assertRedirect(route('apoteker.resep.index'))
            ->assertSessionHas('sukses');

        $resep->refresh();
        $this->assertSame('selesai', $resep->status);
        $this->assertNotNull($resep->diserahkan_at);
        $this->assertSame($apoteker->id, $resep->apoteker_id);
        $this->assertSame('pembayaran', $visit->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'serah_obat']);
    }

    public function test_resep_selesai_tidak_bisa_diserahkan_dua_kali(): void
    {
        [$visit, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)->post(route('apoteker.resep.serahkan', $resep));
        $this->actingAs($apoteker)
            ->post(route('apoteker.resep.serahkan', $resep))
            ->assertSessionHas('peringatan');

        $this->assertSame(1, ActivityLog::query()->where('aksi', 'serah_obat')->count());
        $this->assertSame('pembayaran', $visit->fresh()->status);
    }

    public function test_etiket_menampilkan_nama_obat_dan_aturan_pakai(): void
    {
        [, $resep] = $this->dataResep();

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('apoteker.resep.etiket', $resep))
            ->assertOk()
            ->assertSee('Amoksisilin 500 mg')
            ->assertSee('3x1 sesudah makan')
            ->assertSee('Budi Santoso')
            ->assertSee('Cetak etiket');
    }

    public function test_scan_qr_pasien_membuka_resep_yang_menunggu(): void
    {
        [, $resep, $pasien] = $this->dataResep();

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->post(route('apoteker.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('apoteker.resep.show', $resep));

        $this->assertDatabaseHas('qr_scan_logs', [
            'patient_id' => $pasien->id,
            'konteks' => 'farmasi',
        ]);
    }

    public function test_scan_qr_pasien_tanpa_resep_memberi_peringatan(): void
    {
        [, $resep, $pasien] = $this->dataResep();
        $resep->update(['status' => 'selesai']);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->post(route('apoteker.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('apoteker.resep.index'))
            ->assertSessionHas('peringatan');
    }
}
