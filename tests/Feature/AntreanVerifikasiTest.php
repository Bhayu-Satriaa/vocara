<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Antrean data diri belum terverifikasi di sisi petugas: tampil di sini, bukan di data master. */
class AntreanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function pasien(string $nama, string $status): Patient
    {
        return Patient::create([
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'hubungan_keluarga' => 'anak',
            'verification_status' => $status,
        ]);
    }

    public function test_petugas_melihat_hanya_data_diri_belum_terverifikasi(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $belum = $this->pasien('Sari Aminah', 'belum');
        $this->pasien('Budi Santoso', 'terverifikasi');

        $this->actingAs($petugas)
            ->get(route('petugas.verifikasi.index'))
            ->assertOk()
            ->assertSee('Antrean verifikasi')
            ->assertSee('Sari Aminah')
            ->assertSee('anak')
            ->assertDontSee('Budi Santoso')
            ->assertSee(route('petugas.scan.hasil', $belum), false);
    }

    public function test_antrean_verifikasi_bisa_dicari_dan_tertutup_tanpa_akses_petugas(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $this->pasien('Sari Aminah', 'belum');
        $this->pasien('Rudi Hartono', 'belum');

        $this->actingAs($petugas)
            ->get(route('petugas.verifikasi.index', ['cari' => 'Sari']))
            ->assertOk()
            ->assertSee('Sari Aminah')
            ->assertDontSee('Rudi Hartono');

        $pasien = User::factory()->pasien()->create();
        $this->actingAs($pasien)
            ->get(route('petugas.verifikasi.index'))
            ->assertForbidden();
    }
}
