<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * AI Speech chatbot (STT/TTS) + batas pertanyaan anti-spam.
 * Gateway model dipalsukan lewat Http::fake supaya test tidak butuh 9Router hidup.
 */
class ChatbotSuaraTest extends TestCase
{
    use RefreshDatabase;

    private function pasien(bool $terverifikasi = true): User
    {
        /** @var User $user */
        $user = User::factory()->pasien()->create(['email' => 'pasien@klinik.test']);

        Patient::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => $terverifikasi ? 'terverifikasi' : 'belum',
        ]);

        return $user->refresh();
    }

    /** Model balas teks biasa (tanpa tool). */
    private function balasan(string $teks = 'Bawa KTP saat datang.'): void
    {
        Http::fake(['*' => fn () => Http::response([
            'choices' => [['message' => ['role' => 'assistant', 'content' => $teks], 'finish_reason' => 'stop']],
        ], 200)]);
    }

    public function test_pasien_belum_verifikasi_dapat_pesan_gerbang_bukan_asisten_sibuk(): void
    {
        Http::fake();

        $this->actingAs($this->pasien(false))
            ->postJson(route('pasien.chat.kirim'), ['pesan' => 'saya mau buat janji temu'])
            ->assertOk()
            ->assertJsonPath('intent', 'belum_verifikasi')
            ->assertJsonPath('jawaban', \App\Services\ChatbotService::JAWABAN_BELUM_VERIFIKASI);

        // Model AI tidak dipanggil untuk pasien belum terverifikasi.
        Http::assertNothingSent();
    }

    public function test_input_suara_tersimpan_dengan_tipe_suara(): void
    {
        $this->balasan();

        $this->actingAs($this->pasien())
            ->postJson(route('pasien.chat.kirim'), ['pesan' => 'syarat daftar apa?', 'tipe_input' => 'suara'])
            ->assertOk()
            ->assertJsonPath('jawaban', 'Bawa KTP saat datang.');

        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'pengguna',
            'tipe_input' => 'suara',
            'isi' => 'syarat daftar apa?',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'tipe_input' => 'teks',
        ]);
    }

    public function test_tipe_input_selain_teks_dan_suara_ditolak(): void
    {
        $this->actingAs($this->pasien())
            ->postJson(route('pasien.chat.kirim'), ['pesan' => 'halo', 'tipe_input' => 'radio'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tipe_input');
    }

    public function test_batas_pertanyaan_per_menit_membalas_429(): void
    {
        config(['services.llm.batas_per_menit' => 2, 'services.llm.batas_per_hari' => 100]);
        $this->balasan('Baik.');
        $pasien = $this->pasien();

        $this->actingAs($pasien)->postJson(route('pasien.chat.kirim'), ['pesan' => 'satu'])->assertOk();
        $this->actingAs($pasien)->postJson(route('pasien.chat.kirim'), ['pesan' => 'dua'])->assertOk();

        $this->actingAs($pasien)
            ->postJson(route('pasien.chat.kirim'), ['pesan' => 'tiga'])
            ->assertStatus(429)
            ->assertJsonStructure(['pesan']);
    }

    public function test_batas_pertanyaan_harian_membalas_429(): void
    {
        config(['services.llm.batas_per_menit' => 100, 'services.llm.batas_per_hari' => 1]);
        $this->balasan('Baik.');
        $pasien = $this->pasien();

        $this->actingAs($pasien)->postJson(route('pasien.chat.kirim'), ['pesan' => 'satu'])->assertOk();

        $this->actingAs($pasien)
            ->postJson(route('pasien.chat.kirim'), ['pesan' => 'dua'])
            ->assertStatus(429)
            ->assertJsonStructure(['pesan']);
    }

    public function test_pemakaian_suara_tercatat_di_speech_logs(): void
    {
        $pasien = $this->pasien();

        $this->actingAs($pasien)
            ->postJson(route('pasien.chat.suara'), ['tipe' => 'stt', 'teks' => 'syarat daftar apa?'])
            ->assertCreated();

        $this->actingAs($pasien)
            ->postJson(route('pasien.chat.suara'), ['tipe' => 'tts', 'teks' => 'Bawa KTP.', 'durasi_detik' => 2])
            ->assertCreated();

        $this->assertDatabaseHas('speech_logs', [
            'user_id' => $pasien->id,
            'konteks' => 'chatbot',
            'tipe' => 'stt',
            'teks' => 'syarat daftar apa?',
            'durasi_detik' => null,
        ]);
        $this->assertDatabaseHas('speech_logs', [
            'user_id' => $pasien->id,
            'konteks' => 'chatbot',
            'tipe' => 'tts',
            'teks' => 'Bawa KTP.',
            'durasi_detik' => 2,
        ]);
    }
}
