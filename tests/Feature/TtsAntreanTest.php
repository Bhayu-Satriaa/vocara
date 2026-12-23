<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** TTS native panggilan antrean: audio dari gateway 9Router, fallback 503 → Web Speech browser. */
class TtsAntreanTest extends TestCase
{
    use RefreshDatabase;

    private function kunjungan(): Visit
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Layanan umum']);
        $userDokter = User::factory()->role('dokter')->create(['name' => 'dr. Ayu Lestari']);
        $dokter = Doctor::query()->create([
            'user_id' => $userDokter->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-001',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
        ]);
        $pasien = Patient::query()->create([
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);

        return Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $poli->id,
            'tgl_kunjungan' => today()->toDateString(),
            'jam' => '08:00',
            'no_antrian' => 1,
            'status' => 'menunggu',
            'sumber' => 'walk_in',
        ]);
    }

    public function test_audio_panggilan_dikembalikan_dari_tts_native_dan_dicache(): void
    {
        Http::fake(['*' => Http::response('RIFF-audio-uji', 200, ['Content-Type' => 'audio/wav'])]);
        $visit = $this->kunjungan();
        $petugas = User::factory()->role('petugas')->create();

        $jawab = $this->actingAs($petugas)->get(route('petugas.antrean.suara', $visit));

        $jawab->assertOk();
        $jawab->assertHeader('Content-Type', 'audio/wav');
        $this->assertSame('RIFF-audio-uji', $jawab->getContent());

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/audio/speech')
            && $req['model'] === 'gemini/gemini-2.5-flash-preview-tts'
            && $req['voice'] === 'Kore'
            && $req['input'] === 'Nomor antrean 1, atas nama Budi Santoso, silakan menuju Poli Umum.');

        // Panggilan kedua memakai cache: gateway tidak dipanggil lagi.
        $this->actingAs($petugas)->get(route('petugas.antrean.suara', $visit))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_jenis_laki_memakai_suara_pria(): void
    {
        Http::fake(['*' => Http::response('RIFF', 200, ['Content-Type' => 'audio/wav'])]);
        $visit = $this->kunjungan();
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->get(route('petugas.antrean.suara', ['visit' => $visit, 'jenis' => 'laki']))
            ->assertOk();

        Http::assertSent(fn ($req) => $req['voice'] === 'Puck');
    }

    public function test_gateway_tts_gagal_membalas_503_agar_halaman_pakai_web_speech(): void
    {
        Http::fake(['*' => Http::response('gateway mati', 500)]);
        $visit = $this->kunjungan();
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->getJson(route('petugas.antrean.suara', $visit))
            ->assertStatus(503)
            ->assertJsonStructure(['pesan']);
    }

    public function test_panggil_menyertakan_teks_dan_url_suara_native(): void
    {
        $visit = $this->kunjungan();
        $petugas = User::factory()->role('petugas')->create();

        $this->actingAs($petugas)
            ->postJson(route('petugas.antrean.panggil', $visit))
            ->assertOk()
            ->assertJsonPath('teks_suara', 'Nomor antrean 1, atas nama Budi Santoso, silakan menuju Poli Umum.')
            ->assertJsonPath('suara_url', route('petugas.antrean.suara', $visit));

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'panggil_antrean', 'subjek_id' => $visit->id]);
    }

    public function test_pasien_tidak_boleh_minta_audio_panggilan(): void
    {
        $visit = $this->kunjungan();

        $this->actingAs(User::factory()->pasien()->create())
            ->get(route('petugas.antrean.suara', $visit))
            ->assertForbidden();
    }
}
