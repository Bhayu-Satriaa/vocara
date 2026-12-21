<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Smoke test: semua halaman GET utama tiap role harus bisa dirender tanpa error
 * (mis. ParseError Blade) walau datanya kosong.
 */
class SemuaHalamanRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_admin_bisa_dirender(): void
    {
        $admin = User::factory()->role('admin')->create();

        foreach ([
            'dashboard',
            'admin.pasien.index',
            'admin.cari',
            'admin.akun-staf.index',
            'admin.akun-staf.create',
            'admin.jadwal-dokter.index',
            'admin.pengetahuan-chatbot.index',
            'admin.pengetahuan-chatbot.create',
            'admin.laporan.index',
            'admin.laporan.ekspor',
        ] as $rute) {
            $this->actingAs($admin)->get(route($rute))->assertOk();
        }
    }

    public function test_semua_halaman_petugas_bisa_dirender(): void
    {
        $petugas = User::factory()->role('petugas')->create();

        foreach ([
            'dashboard',
            'petugas.antrean.index',
            'petugas.booking.index',
            'petugas.booking.index' => ['tampilan' => 'daftar'],
            'petugas.panggil.index',
            'petugas.verifikasi.index',
            'petugas.scan',
            'petugas.pasien.create',
        ] as $kunci => $rute) {
            $nama = is_int($kunci) ? $rute : $kunci;
            $param = is_int($kunci) ? [] : $rute;
            $this->actingAs($petugas)->get(route($nama, $param))->assertOk();
        }
    }

    public function test_semua_halaman_dokter_bisa_dirender(): void
    {
        $poli = \App\Models\Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['is_active' => true]);
        $dokter = User::factory()->role('dokter')->create();
        \App\Models\Doctor::query()->create([
            'user_id' => $dokter->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-0001',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);

        foreach (['dashboard', 'dokter.antrean.index', 'dokter.riwayat', 'dokter.scan'] as $rute) {
            $this->actingAs($dokter)->get(route($rute))->assertOk();
        }
    }

    public function test_semua_halaman_apoteker_bisa_dirender(): void
    {
        $apoteker = User::factory()->role('apoteker')->create();

        foreach ([
            'dashboard',
            'apoteker.resep.index',
            'apoteker.etiket.index',
            'apoteker.stok.index',
            'apoteker.scan',
        ] as $rute) {
            $this->actingAs($apoteker)->get(route($rute))->assertOk();
        }
    }

    public function test_semua_halaman_pasien_bisa_dirender(): void
    {
        $pasien = User::factory()->pasien()->create();
        Patient::query()->create([
            'user_id' => $pasien->id,
            'no_rm' => 'RM-000001',
            'qr_token' => (string) Str::uuid(),
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'hubungan_keluarga' => 'diri sendiri',
            'is_utama' => true,
            'verification_status' => 'terverifikasi',
        ]);

        foreach ([
            'dashboard',
            'pasien.profil',
            'pasien.profil.tambah',
            'pasien.janji.index',
            'pasien.janji.saya',
            'pasien.chat',
            'pasien.qr',
            'pasien.antrean',
            'pasien.resep',
            'pasien.riwayat',
            'pasien.tagihan',
        ] as $rute) {
            $this->actingAs($pasien)->get(route($rute))->assertOk();
        }
    }
}
