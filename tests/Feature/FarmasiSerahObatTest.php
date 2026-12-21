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

    public function test_dashboard_apoteker_menampilkan_resep_yang_perlu_disiapkan(): void
    {
        [, $resep, $pasien] = $this->dataResep();

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard apoteker')
            ->assertSee('Total Resep')
            ->assertSee('Resep Perlu Disiapkan')
            ->assertSee($pasien->nama_lengkap)
            ->assertSee($pasien->no_rm)
            ->assertSee(route('apoteker.resep.show', $resep), false);
    }

    public function test_dashboard_apoteker_tanpa_resep_menampilkan_kondisi_kosong(): void
    {
        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard apoteker')
            ->assertSee('Belum ada resep yang menunggu disiapkan.');
    }

    public function test_dashboard_apoteker_hanya_menghitung_resep_dalam_tujuh_hari(): void
    {
        [$visit] = $this->dataResep();

        // Resep lain untuk pasien yang sama, tapi kunjungannya 10 hari lalu.
        $visitLama = Visit::query()->create([
            'patient_id' => $visit->patient_id,
            'doctor_id' => $visit->doctor_id,
            'poli_id' => $visit->poli_id,
            'tgl_kunjungan' => today()->subDays(10)->toDateString(),
            'jam' => '09:00',
            'no_antrian' => 1,
            'status' => 'farmasi',
            'sumber' => 'online',
        ]);

        Prescription::query()->create([
            'visit_id' => $visitLama->id,
            'doctor_id' => $visit->doctor_id,
            'status' => 'menunggu',
        ]);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('apotekerData', fn (array $data) => $data['stats'] === [
                'total' => 1,
                'menunggu' => 1,
                'disiapkan' => 0,
                'selesai_hari_ini' => 0,
            ] && $data['resep']->count() === 1);
    }

    public function test_filter_status_tidak_dikenal_kembali_ke_filter_aktif(): void
    {
        [, $resep, $pasien] = $this->dataResep();
        $resep->update(['status' => 'selesai']);
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index', ['status' => 'entah-apa']))
            ->assertOk()
            ->assertViewHas('filterStatus', 'aktif')
            ->assertDontSee($pasien->nama_lengkap);

        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index', ['status' => '']))
            ->assertOk()
            ->assertViewHas('filterStatus', 'aktif')
            ->assertDontSee($pasien->nama_lengkap);

        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee($pasien->nama_lengkap);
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

        $this->actingAs($apoteker)->post(route('apoteker.resep.siapkan', $resep));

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

    public function test_serahkan_menolak_resep_yang_belum_disiapkan(): void
    {
        [$visit, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)
            ->post(route('apoteker.resep.serahkan', $resep))
            ->assertSessionHas('peringatan');

        $this->assertSame('menunggu', $resep->fresh()->status);
        $this->assertSame('farmasi', $visit->fresh()->status);
        $this->assertDatabaseMissing('activity_logs', ['aksi' => 'serah_obat']);
    }

    public function test_tombol_serahkan_baru_muncul_setelah_resep_disiapkan(): void
    {
        [, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();

        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.show', $resep))
            ->assertOk()
            ->assertSee('Tandai sedang disiapkan')
            ->assertDontSee(route('apoteker.resep.serahkan', $resep), false);

        $resep->update(['status' => 'disiapkan']);

        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.show', $resep))
            ->assertOk()
            ->assertSee(route('apoteker.resep.serahkan', $resep), false)
            ->assertDontSee('Tandai sedang disiapkan');
    }

    public function test_resep_selesai_tidak_bisa_diserahkan_dua_kali(): void
    {
        [$visit, $resep] = $this->dataResep();
        $apoteker = User::factory()->role('apoteker')->create();
        $resep->update(['status' => 'disiapkan']);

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

    public function test_scan_qr_mengabaikan_resep_yang_kunjungannya_sudah_bukan_farmasi(): void
    {
        [$visit, $resep, $pasien] = $this->dataResep();
        $visit->update(['status' => 'pembayaran']);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->post(route('apoteker.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('apoteker.resep.index'))
            ->assertSessionHas('peringatan');

        // Scan tetap tercatat di qr_scan_logs walau tidak ada resep yang dibuka.
        $this->assertDatabaseHas('qr_scan_logs', [
            'patient_id' => $pasien->id,
            'konteks' => 'farmasi',
        ]);
    }

    public function test_scan_qr_mengabaikan_resep_di_luar_tujuh_hari(): void
    {
        [$visit, $resep, $pasien] = $this->dataResep();
        $visit->update(['tgl_kunjungan' => today()->subDays(10)->toDateString()]);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->post(route('apoteker.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('apoteker.resep.index'))
            ->assertSessionHas('peringatan');

        $this->assertDatabaseHas('qr_scan_logs', [
            'patient_id' => $pasien->id,
            'konteks' => 'farmasi',
        ]);
    }

    public function test_scan_qr_memilih_resep_dari_kunjungan_aktif_terbaru(): void
    {
        [$visitLama, $resepLama, $pasien] = $this->dataResep();

        // Satu pasien bisa punya lebih dari satu kunjungan di tahap farmasi
        // (mis. kontrol kemarin dan hari ini); resep kunjungan terbaru yang dibuka.
        $visitBaru = Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $visitLama->doctor_id,
            'poli_id' => $visitLama->poli_id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00',
            'no_antrian' => 2,
            'status' => 'farmasi',
            'sumber' => 'online',
        ]);

        $resepBaru = Prescription::query()->create([
            'visit_id' => $visitBaru->id,
            'doctor_id' => $resepLama->doctor_id,
            'status' => 'menunggu',
        ]);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->post(route('apoteker.scan.cari'), ['token' => $pasien->qr_token])
            ->assertRedirect(route('apoteker.resep.show', $resepBaru));
    }

    public function test_kartu_dashboard_apoteker_menautkan_ke_daftar_terfilter(): void
    {
        [$visit, $resep] = $this->dataResep();
        $resep->update(['status' => 'selesai', 'diserahkan_at' => now()]);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(e(route('apoteker.resep.index', ['status' => 'semua'])), false)
            ->assertSee(e(route('apoteker.resep.index', ['status' => 'menunggu'])), false)
            ->assertSee(e(route('apoteker.resep.index', ['status' => 'disiapkan'])), false)
            ->assertSee(e(route('apoteker.resep.index', ['status' => 'selesai', 'hari' => 'ini'])), false);

        // Kartu "Diserahkan Hari Ini" hanya menampilkan yang diserahkan hari ini.
        $visitKemarin = Visit::query()->create([
            'patient_id' => $visit->patient_id,
            'doctor_id' => $visit->doctor_id,
            'poli_id' => $visit->poli_id,
            'tgl_kunjungan' => today()->subDay()->toDateString(),
            'jam' => '09:00',
            'no_antrian' => 1,
            'status' => 'farmasi',
            'sumber' => 'online',
        ]);
        $resepKemarin = Prescription::query()->create([
            'visit_id' => $visitKemarin->id,
            'doctor_id' => $visitKemarin->doctor_id,
            'status' => 'selesai',
            'diserahkan_at' => today()->subDay()->setTime(10, 0),
        ]);

        $this->actingAs(User::factory()->role('apoteker')->create())
            ->get(route('apoteker.resep.index', ['status' => 'selesai', 'hari' => 'ini']))
            ->assertOk()
            ->assertViewHas('resep', fn ($daftar) => $daftar->pluck('id')->all() === [$resep->id]
                && ! $daftar->pluck('id')->contains($resepKemarin->id));
    }

    public function test_daftar_resep_bisa_difilter_per_dokter(): void
    {
        [$visit, $resep] = $this->dataResep();
        $poliLain = Poli::query()->firstOrCreate(['nama' => 'Poli Gigi'], ['deskripsi' => 'Pemeriksaan gigi']);
        $userDokterLain = User::factory()->role('dokter')->create(['name' => 'dr. Beni']);
        $dokterLain = Doctor::query()->create([
            'user_id' => $userDokterLain->id,
            'poli_id' => $poliLain->id,
            'no_str' => 'STR-UJI-2',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);

        $visitLain = Visit::query()->create([
            'patient_id' => $visit->patient_id,
            'doctor_id' => $dokterLain->id,
            'poli_id' => $dokterLain->poli_id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '10:00',
            'no_antrian' => 2,
            'status' => 'farmasi',
            'sumber' => 'online',
        ]);
        $resepLain = Prescription::query()->create([
            'visit_id' => $visitLain->id,
            'doctor_id' => $dokterLain->id,
            'status' => 'menunggu',
        ]);

        $apoteker = User::factory()->role('apoteker')->create();

        // Tanpa filter dokter: kedua resep tampil.
        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index'))
            ->assertOk()
            ->assertSee('dr. Ayu')
            ->assertSee('dr. Beni');

        // Filter dokter: hanya resep dokter tsb.
        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index', ['dokter' => $dokterLain->id]))
            ->assertOk()
            ->assertViewHas('resep', fn ($daftar) => $daftar->pluck('id')->all() === [$resepLain->id])
            ->assertSee('dr. Beni');

        // dokter=ngawur -> kembali ke semua dokter (tidak 500 / kosong).
        $this->actingAs($apoteker)
            ->get(route('apoteker.resep.index', ['dokter' => 99999]))
            ->assertOk()
            ->assertViewHas('resep', fn ($daftar) => $daftar->count() === 2);
    }
}
