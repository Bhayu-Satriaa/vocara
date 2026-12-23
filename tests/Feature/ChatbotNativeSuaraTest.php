<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** TTS & STT native chatbot (9Router); gagal → 503 agar halaman fallback ke browser. */
class ChatbotNativeSuaraTest extends TestCase
{
    use RefreshDatabase;

    private function pasien(): User
    {
        /** @var User $user */
        $user = User::factory()->pasien()->create(['email' => 'pasien@klinik.test']);

        Patient::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);

        return $user->refresh();
    }

    public function test_tts_native_mengembalikan_audio_dan_dicache(): void
    {
        Http::fake(['*' => Http::response('RIFF-audio-chat', 200, ['Content-Type' => 'audio/wav'])]);
        $pasien = $this->pasien();

        $jawab = $this->actingAs($pasien)
            ->postJson(route('pasien.chat.tts'), ['teks' => 'Silakan datang membawa KTP.']);

        $jawab->assertOk();
        $jawab->assertHeader('Content-Type', 'audio/wav');
        $this->assertSame('RIFF-audio-chat', $jawab->getContent());

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/audio/speech')
            && $req['model'] === 'gemini/gemini-2.5-flash-preview-tts'
            && $req['input'] === 'Silakan datang membawa KTP.');

        // Panggilan kedua memakai cache.
        $this->actingAs($pasien)
            ->postJson(route('pasien.chat.tts'), ['teks' => 'Silakan datang membawa KTP.'])
            ->assertOk();
        Http::assertSentCount(1);
    }

    public function test_tts_native_gagal_membalas_503(): void
    {
        Http::fake(['*' => Http::response('gateway mati', 500)]);

        $this->actingAs($this->pasien())
            ->postJson(route('pasien.chat.tts'), ['teks' => 'Halo'])
            ->assertStatus(503)
            ->assertJsonStructure(['pesan']);
    }

    public function test_tts_native_menolak_teks_kosong(): void
    {
        $this->actingAs($this->pasien())
            ->postJson(route('pasien.chat.tts'), ['teks' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('teks');
    }

    public function test_stt_native_mengembalikan_teks_dari_gateway(): void
    {
        Http::fake(['*' => Http::response(['text' => 'syarat daftar apa'], 200)]);

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.dengar'), [
                'audio' => UploadedFile::fake()->createWithContent('suara.webm', 'data-audio-uji'),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('teks', 'syarat daftar apa');

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/audio/transcriptions')
            && str_contains($req->body(), 'gemini/gemini-3.5-flash-lite'));
    }

    public function test_stt_native_gagal_membalas_503(): void
    {
        Http::fake(['*' => Http::response('gateway mati', 500)]);

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.dengar'), [
                'audio' => UploadedFile::fake()->createWithContent('suara.webm', 'data-audio-uji'),
            ], ['Accept' => 'application/json'])
            ->assertStatus(503)
            ->assertJsonStructure(['pesan']);
    }

    public function test_stt_native_wajib_file_audio(): void
    {
        $this->actingAs($this->pasien())
            ->postJson(route('pasien.chat.dengar'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('audio');
    }
}
