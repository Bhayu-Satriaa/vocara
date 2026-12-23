<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Laporan rekap kunjungan per poli + log aktivitas admin, termasuk ekspor CSV. */
class LaporanAdminTest extends TestCase
{
    use RefreshDatabase;

    private function poli(string $nama): Poli
    {
        return Poli::query()->firstOrCreate(['nama' => $nama], ['deskripsi' => $nama]);
    }

    private function dokter(Poli $poli, string $nama): Doctor
    {
        $user = User::factory()->role('dokter')->create(['name' => $nama]);

        return Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-'.uniqid(),
            'spesialisasi' => 'Umum',
            'tarif_konsultasi' => 25000,
        ]);
    }

    private function kunjungan(Doctor $dokter, string $tanggal, string $status, string $jam = '08:00'): Visit
    {
        $pasien = Patient::query()->create([
            'nama_lengkap' => 'Pasien '.uniqid(),
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);

        return Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $tanggal,
            'jam' => $jam,
            'status' => $status,
        ]);
    }

    public function test_rekap_menghitung_kunjungan_per_poli_dan_status_pembayaran(): void
    {
        $admin = User::factory()->role('admin')->create();
        $umum = $this->poli('Poli Umum');
        $gigi = $this->poli('Poli Gigi');
        $dokterUmum = $this->dokter($umum, 'dr. Umum');
        $dokterGigi = $this->dokter($gigi, 'dr. Gigi');

        $lunas = $this->kunjungan($dokterUmum, today()->toDateString(), 'selesai', '08:00');
        Payment::query()->create(['visit_id' => $lunas->id, 'nomor_kwitansi' => 'KW-1', 'status' => 'lunas']);
        $this->kunjungan($dokterUmum, today()->toDateString(), 'menunggu', '09:00');
        $this->kunjungan($dokterUmum, today()->toDateString(), 'batal', '10:00');
        $this->kunjungan($dokterGigi, today()->toDateString(), 'menunggu', '08:00');

        $respons = $this->actingAs($admin)->get(route('admin.laporan.index'));
        $respons->assertOk()
            ->assertSee('Rekap kunjungan per poli')
            ->assertSee('Log aktivitas')
            ->assertSee('Poli Umum')
            ->assertSee('Poli Gigi');

        $rekap = collect($respons->viewData('rekap'))->keyBy('poli');
        $this->assertSame(2, $rekap['Poli Umum']['total']); // batal tidak dihitung
        $this->assertSame(1, $rekap['Poli Umum']['lunas']);
        $this->assertSame(1, $rekap['Poli Umum']['belum']);
        $this->assertSame(1, $rekap['Poli Gigi']['total']);
    }

    public function test_log_aktivitas_bisa_difilter_aksi_dan_cari(): void
    {
        $admin = User::factory()->role('admin')->create(['name' => 'Admin Satu']);
        ActivityLog::query()->create(['user_id' => $admin->id, 'aksi' => 'scan_qr', 'deskripsi' => 'Scan kartu Budi']);
        ActivityLog::query()->create(['user_id' => $admin->id, 'aksi' => 'login', 'deskripsi' => 'Login staf']);

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['aksi' => 'scan_qr']))
            ->assertOk()
            ->assertSee('Scan kartu Budi')
            ->assertDontSee('Login staf');

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['cari' => 'Login']))
            ->assertOk()
            ->assertSee('Login staf')
            ->assertDontSee('Scan kartu Budi');
    }

    public function test_ekspor_csv_rekap_mengikuti_rentang_tanggal(): void
    {
        $admin = User::factory()->role('admin')->create();
        $poli = $this->poli('Poli Umum');
        $dokter = $this->dokter($poli, 'dr. Umum');
        $this->kunjungan($dokter, today()->toDateString(), 'menunggu');

        $respons = $this->actingAs($admin)->get(route('admin.laporan.ekspor', [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]));

        $respons->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $respons->streamedContent();
        $this->assertStringContainsString('Poli,"Total kunjungan",Lunas,"Belum bayar"', $csv);
        $this->assertStringContainsString('"Poli Umum",1,0,1', $csv);
    }

    public function test_cetak_laporan_menampilkan_rekap_siap_print(): void
    {
        $admin = User::factory()->role('admin')->create();
        $poli = $this->poli('Poli Umum');
        $dokter = $this->dokter($poli, 'dr. Umum');
        $this->kunjungan($dokter, today()->toDateString(), 'menunggu');

        $this->actingAs($admin)->get(route('admin.laporan.cetak', [
            'dari' => today()->toDateString(),
            'sampai' => today()->toDateString(),
        ]))->assertOk()
            ->assertSee('Laporan rekap kunjungan per poli')
            ->assertSee('Poli Umum');

        $this->actingAs(User::factory()->role('petugas')->create())
            ->get(route('admin.laporan.cetak'))
            ->assertForbidden();
    }

    public function test_ekspor_pdf_dan_excel_laporan_kunjungan(): void
    {
        $admin = User::factory()->role('admin')->create();
        $poli = $this->poli('Poli Umum');
        $dokter = $this->dokter($poli, 'dr. Umum');
        $this->kunjungan($dokter, today()->toDateString(), 'menunggu');

        $filter = ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()];

        $pdf = $this->actingAs($admin)->get(route('admin.laporan.pdf', $filter));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->actingAs($admin)->get(route('admin.laporan.excel', $filter));
        $excel->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $excel->streamedContent());

        $petugas = User::factory()->role('petugas')->create();
        $this->actingAs($petugas)->get(route('admin.laporan.pdf'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.excel'))->assertForbidden();
    }

    public function test_halaman_laporan_tertutup_untuk_selain_admin(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.ekspor'))->assertForbidden();
    }

    public function test_kartu_modul_menyusul_sudah_tidak_ada_di_dashboard_admin(): void
    {
        $admin = User::factory()->role('admin')->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Yang bisa dikerjakan sekarang')
            ->assertDontSee('Menyusul');
    }
}
