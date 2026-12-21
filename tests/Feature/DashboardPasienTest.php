<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Peringatan janji temu mendekat di dashboard pasien (data diri aktif, ≤ 24 jam).
 */
class DashboardPasienTest extends TestCase
{
    use RefreshDatabase;

    private function dokter(): Doctor
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Pemeriksaan umum']);
        $user = User::factory()->role('dokter')->create(['name' => 'dr. Ayu']);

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

    private function kunjungan(Patient $pasien, Doctor $dokter, Carbon $tanggal, string $jam = '10:00', string $status = 'booking'): Visit
    {
        return Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $tanggal->toDateString(),
            'jam' => $jam,
            'status' => $status,
            'sumber' => 'online',
        ]);
    }

    public function test_peringatan_tampil_kalau_janji_dalam_24_jam(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 08:00:00'));

        $dokter = $this->dokter();
        [$user, $pasien] = $this->pasien();
        $this->kunjungan($pasien, $dokter, today(), '10:00');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Janji temu sudah dekat')
            ->assertSee('dr. Ayu')
            ->assertSee('Hari ini, pukul 10:00')
            ->assertSee('dalam ± 2 jam')
            ->assertSee('Lihat antrean');
    }

    public function test_peringatan_tidak_tampil_kalau_janji_lebih_dari_24_jam(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 08:00:00'));

        $dokter = $this->dokter();
        [$user, $pasien] = $this->pasien();
        $this->kunjungan($pasien, $dokter, today()->addDay(), '09:00');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Janji temu sudah dekat');
    }

    public function test_peringatan_tidak_tampil_untuk_janji_batal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 08:00:00'));

        $dokter = $this->dokter();
        [$user, $pasien] = $this->pasien();
        $this->kunjungan($pasien, $dokter, today(), '10:00', 'batal');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Janji temu sudah dekat');
    }

    public function test_peringatan_janji_hari_ini_yang_sudah_lewat_dan_hanya_profil_aktif(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));

        $dokter = $this->dokter();
        [$user, $pasien] = $this->pasien();
        [, $keluarga] = $this->pasien('Anak Budi', 'keluarga@klinik.test');
        $keluarga->update(['user_id' => $user->id]);

        $this->kunjungan($pasien, $dokter, today(), '08:00');
        $this->kunjungan($keluarga, $dokter, today(), '11:00');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Janji temu hari ini sudah lewat')
            ->assertSee('pukul 08:00')
            ->assertSee('Segera hubungi petugas pendaftaran')
            ->assertDontSee('pukul 11:00');
    }
}
