<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin bisa melihat riwayat percakapan chatbot pasien (daftar + detail, baca saja). */
class AdminRiwayatChatbotTest extends TestCase
{
    use RefreshDatabase;

    private function percakapan(string $nama = 'Budi Santoso'): ChatConversation
    {
        $user = User::factory()->pasien()->create(['name' => 'Budi Akun', 'email' => 'budi@klinik.test']);
        $pasien = Patient::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);
        $percakapan = ChatConversation::query()->create([
            'user_id' => $user->id,
            'patient_id' => $pasien->id,
            'mode' => 'teks',
            'started_at' => now(),
        ]);
        ChatMessage::query()->create([
            'conversation_id' => $percakapan->id,
            'pengirim' => 'pengguna',
            'isi' => 'syarat daftar apa?',
            'tipe_input' => 'teks',
        ]);
        ChatMessage::query()->create([
            'conversation_id' => $percakapan->id,
            'pengirim' => 'bot',
            'isi' => 'Bawa kartu identitas.',
            'tipe_input' => 'teks',
            'intent' => 'faq',
        ]);

        return $percakapan;
    }

    public function test_admin_melihat_daftar_dan_detail_percakapan_chatbot(): void
    {
        $admin = User::factory()->role('admin')->create();
        $percakapan = $this->percakapan();

        $this->actingAs($admin)
            ->get(route('admin.riwayat-chatbot.index'))
            ->assertOk()
            ->assertSee('Riwayat percakapan chatbot')
            ->assertSee('Budi Akun')
            ->assertSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.riwayat-chatbot.index', ['cari' => 'Tidak Ada']))
            ->assertOk()
            ->assertSee('Tidak ada percakapan cocok');

        $this->actingAs($admin)
            ->get(route('admin.riwayat-chatbot.show', $percakapan))
            ->assertOk()
            ->assertSee('syarat daftar apa?')
            ->assertSee('Bawa kartu identitas.')
            ->assertSee('faq');
    }

    public function test_selain_admin_tidak_bisa_membuka_riwayat_chatbot(): void
    {
        $percakapan = $this->percakapan();

        foreach (['petugas', 'dokter', 'apoteker'] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->get(route('admin.riwayat-chatbot.index'))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->pasien()->create())
            ->get(route('admin.riwayat-chatbot.show', $percakapan))
            ->assertForbidden();
    }
}
