<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanPembayaranAdminTest extends TestCase
{
    use RefreshDatabase;

    private function pembayaran(string $nama, string $status, string $nomor, float $total): void
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum']);
        $dokter = Doctor::query()->firstOrCreate(
            ['user_id' => User::factory()->role('dokter')->create()->id],
            ['poli_id' => $poli->id, 'tarif_konsultasi' => 25000],
        );
        $pasien = Patient::query()->create([
            'nama_lengkap' => $nama,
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
            'status' => $status === 'lunas' ? 'selesai' : 'pembayaran',
        ]);
        Payment::query()->create([
            'visit_id' => $visit->id,
            'nomor_kwitansi' => $nomor,
            'total_jasa' => $total,
            'total_bayar' => $total,
            'status' => $status,
            'metode' => $status === 'lunas' ? 'tunai' : null,
            'dibayar_at' => $status === 'lunas' ? now() : null,
        ]);
    }

    public function test_admin_melihat_ringkasan_dan_daftar_pembayaran(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->pembayaran('Budi Santoso', 'lunas', 'KW-001', 35000);
        $this->pembayaran('Siti Aminah', 'belum_bayar', 'KW-002', 25000);

        $respons = $this->actingAs($admin)->get(route('admin.laporan-pembayaran.index'));
        $respons->assertOk()
            ->assertSee('Laporan pembayaran')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah')
            ->assertSee('KW-001')
            ->assertSee('data-buka-modal="modal-laporan-bayar-', false)
            ->assertSee('Detail pembayaran');

        $this->assertSame(2, $respons->viewData('ringkasan')['transaksi']);
        $this->assertSame(35000.0, $respons->viewData('ringkasan')['total_lunas']);
        $this->assertSame(25000.0, $respons->viewData('ringkasan')['total_belum']);
    }

    public function test_filter_status_dan_cari(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->pembayaran('Budi Santoso', 'lunas', 'KW-001', 35000);
        $this->pembayaran('Siti Aminah', 'belum_bayar', 'KW-002', 25000);

        $this->actingAs($admin)->get(route('admin.laporan-pembayaran.index', ['status' => 'lunas']))
            ->assertOk()->assertSee('Budi Santoso')->assertDontSee('Siti Aminah');

        $this->actingAs($admin)->get(route('admin.laporan-pembayaran.index', ['cari' => 'KW-002']))
            ->assertOk()->assertSee('Siti Aminah')->assertDontSee('Budi Santoso');
    }

    public function test_ekspor_pdf_dan_excel_mengikuti_filter(): void
    {
        $admin = User::factory()->role('admin')->create();
        $this->pembayaran('Budi Santoso', 'lunas', 'KW-001', 35000);
        $this->pembayaran('Siti Aminah', 'belum_bayar', 'KW-002', 25000);

        $filter = ['status' => 'lunas', 'cari' => 'Budi'];

        $pdf = $this->actingAs($admin)->get(route('admin.laporan-pembayaran.pdf', $filter));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($admin)->get(route('admin.laporan-pembayaran.excel', $filter));
        $excel->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $excel->streamedContent());

        $petugas = User::factory()->role('petugas')->create();
        $this->actingAs($petugas)->get(route('admin.laporan-pembayaran.pdf'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan-pembayaran.excel'))->assertForbidden();
    }

    public function test_selain_admin_tidak_boleh_membuka(): void
    {
        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('admin.laporan-pembayaran.index'))
            ->assertForbidden();
    }
}
