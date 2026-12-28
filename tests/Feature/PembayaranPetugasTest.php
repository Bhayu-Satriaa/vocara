<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pembayaran kunjungan dijalankan petugas (admin hanya laporan pembayaran). */
class PembayaranPetugasTest extends TestCase
{
    use RefreshDatabase;

    private function kunjunganSiapBayar(string $status = 'pembayaran'): Visit
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum']);
        $dokterUser = User::factory()->role('dokter')->create(['name' => 'dr. Ayu']);
        $dokter = Doctor::query()->create([
            'user_id' => $dokterUser->id,
            'poli_id' => $poli->id,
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
            'status' => $status,
        ]);
        $resep = Prescription::query()->create([
            'visit_id' => $visit->id,
            'doctor_id' => $dokter->id,
            'status' => 'selesai',
        ]);
        $resep->items()->create([
            'nama_obat' => 'Amoksisilin 500 mg',
            'jumlah' => 2,
            'harga' => 5000,
        ]);

        return $visit;
    }

    public function test_petugas_melihat_daftar_dan_tagihan_dibuat_dari_tarif_dan_obat(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.index'))
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.show', $visit))
            ->assertOk()
            ->assertSee('Konsultasi dokter')
            ->assertSee('Amoksisilin 500 mg')
            ->assertSee('Rp35.000')
            ->assertSee('Jumlah pembayaran');

        $payment = $visit->payment()->first();
        $this->assertNotNull($payment);
        $this->assertSame('belum_bayar', $payment->status);
        $this->assertSame(25000.0, (float) $payment->total_jasa);
        $this->assertSame(10000.0, (float) $payment->total_obat);
        $this->assertSame(35000.0, (float) $payment->total_bayar);
    }

    public function test_petugas_menandai_lunas_mengubah_kunjungan_selesai_dan_mencatat_log(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), [
                'metode' => 'kredit', 'jumlah_bayar' => 50000, 'lunas' => '1',
            ])
            ->assertRedirect(route('petugas.pembayaran.show', $visit));

        $payment = $visit->payment()->first();
        $this->assertSame('lunas', $payment->status);
        $this->assertSame('kredit', $payment->metode);
        $this->assertSame(50000.0, (float) $payment->jumlah_bayar);
        $this->assertSame($petugas->id, $payment->kasir_id);
        $this->assertNotNull($payment->dibayar_at);
        $this->assertSame('selesai', $visit->refresh()->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'bayar_kunjungan', 'subjek_id' => $visit->id]);

        // Centang lunas dilepas: pembayaran kembali belum bayar dan kunjungan ke tahap pembayaran.
        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), [
                'metode' => 'tunai', 'jumlah_bayar' => 0,
            ])
            ->assertRedirect(route('petugas.pembayaran.show', $visit));

        $payment->refresh();
        $this->assertSame('belum_bayar', $payment->status);
        $this->assertNull($payment->kasir_id);
        $this->assertNull($payment->dibayar_at);
        $this->assertSame('pembayaran', $visit->refresh()->status);
        $this->assertSame(1, ActivityLog::where('aksi', 'bayar_kunjungan')->count());
        $this->assertSame(1, ActivityLog::where('aksi', 'ubah_pembayaran')->count());
    }

    public function test_metode_tidak_valid_ditolak(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), ['metode' => 'qris', 'jumlah_bayar' => 1000, 'lunas' => '1'])
            ->assertSessionHasErrors('metode');

        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), ['metode' => 'tunai', 'lunas' => '1'])
            ->assertSessionHasErrors('jumlah_bayar');

        $this->assertNull($visit->payment()->first());
    }

    public function test_kwitansi_tampil_dan_admin_tidak_boleh_melakukan_pembayaran(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.kwitansi', $visit))
            ->assertOk()
            ->assertSee('Kwitansi pembayaran kunjungan')
            ->assertSee('Budi Santoso');

        $admin = User::factory()->role('admin')->create();
        $this->actingAs($admin)
            ->get(route('petugas.pembayaran.index'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('petugas.pembayaran.bayar', $visit), ['metode' => 'tunai', 'jumlah_bayar' => 1000, 'lunas' => '1'])
            ->assertForbidden();

        $dokter = User::factory()->role('dokter')->create();
        $this->actingAs($dokter)
            ->get(route('petugas.pembayaran.index'))
            ->assertForbidden();
    }

    public function test_kunjungan_belum_tahap_pembayaran_tidak_bisa_ditagih(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar('diperiksa');

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.show', $visit))
            ->assertNotFound();

        $this->assertSame(0, Payment::query()->count());
    }

    public function test_daftar_pembayaran_memakai_baris_modal_tanpa_kolom_aksi(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $respons = $this->actingAs($petugas)->get(route('petugas.pembayaran.index'));

        $respons->assertOk()
            ->assertSee('data-buka-modal="modal-tagihan-'.$visit->id.'"', false)
            ->assertSee('id="modal-tagihan-'.$visit->id.'"', false)
            ->assertSee('Simpan pembayaran')
            ->assertDontSee('>Aksi</th>', false)
            ->assertDontSee('Buka tagihan');
    }

    public function test_bayar_dari_modal_daftar_kembali_ke_daftar_pembayaran(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), [
                'metode' => 'tunai', 'jumlah_bayar' => 35000, 'lunas' => '1', 'asal' => 'index',
            ])
            ->assertRedirect(route('petugas.pembayaran.index'));

        $this->assertSame('lunas', $visit->payment()->first()->status);
    }

    public function test_kwitansi_kembali_ke_modal_tagihan_di_daftar(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $visit = $this->kunjunganSiapBayar();

        $this->actingAs($petugas)
            ->post(route('petugas.pembayaran.bayar', $visit), [
                'metode' => 'tunai', 'jumlah_bayar' => 35000, 'lunas' => '1',
            ]);

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.kwitansi', $visit))
            ->assertOk()
            ->assertSee(route('petugas.pembayaran.index', ['status' => 'lunas', 'buka' => $visit->id]));

        $this->actingAs($petugas)
            ->get(route('petugas.pembayaran.index', ['status' => 'lunas', 'buka' => $visit->id]))
            ->assertOk()
            ->assertSee("get('buka')", false)
            ->assertSee('id="modal-tagihan-'.$visit->id.'"', false);
    }
}
