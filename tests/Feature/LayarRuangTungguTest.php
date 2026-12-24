<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Layar ruang tunggu TV mengikuti desain Figma (01 / 01b / 01c). */
class LayarRuangTungguTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::factory()->role('petugas')->create();
    }

    private function kunjungan(Poli $poli, string $status = 'menunggu', int $no = 2): Visit
    {
        $user = User::factory()->role('dokter')->create();
        $dokter = Doctor::create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
        ]);
        $pasien = Patient::create([
            'nama_lengkap' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1992-03-12',
            'jenis_kelamin' => 'P',
            'qr_token' => (string) Str::uuid(),
            'verification_status' => 'terverifikasi',
        ]);

        return Visit::create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00',
            'status' => $status,
            'no_antrian' => $no,
        ]);
    }

    public function test_layar_ruang_tunggu_tampil_sesuai_desain_figma_dan_empty_state(): void
    {
        $this->actingAs($this->petugas())
            ->get(route('petugas.layar.index'))
            ->assertOk()
            ->assertSee('Layar Antrean Ruang Tunggu')
            ->assertSee('Antrean Berikutnya')
            ->assertSee('Belum ada antrean menunggu.')
            ->assertSee('Menunggu panggilan berikutnya')
            ->assertSee('Pembaruan otomatis setiap 4 detik')
            ->assertSee('lg:grid-cols-[minmax(0,877fr)_minmax(0,619fr)]', false);
    }

    public function test_data_layar_menampilkan_antrean_menunggu(): void
    {
        $petugas = $this->petugas();
        $poli = Poli::create(['nama' => 'Poli Umum']);
        $this->kunjungan($poli, 'menunggu', 2);

        $this->actingAs($petugas)
            ->getJson(route('petugas.layar.data'))
            ->assertOk()
            ->assertJsonPath('berikutnya.0.nomor', '02')
            ->assertJsonPath('berikutnya.0.poli', 'Poli Umum')
            ->assertJsonPath('ringkasan.menunggu', 1);

        $this->actingAs($petugas)
            ->get(route('petugas.layar.index'))
            ->assertOk()
            ->assertSee('#02')
            ->assertSee('Poli Umum');
    }
}
