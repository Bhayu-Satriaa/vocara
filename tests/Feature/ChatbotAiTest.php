<?php

namespace Tests\Feature;

use App\Models\ChatbotKnowledge;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use App\Services\ChatbotService;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Chatbot dengan otak model (tool calling) — Fase 3 docs/SPEC-BOOKING-CHATBOT.md.
 *
 * Gateway model dipalsukan lewat Http::fake supaya test tidak butuh 9Router hidup.
 *
 * PENTING: `Http::fake()` MENGGABUNG stub, bukan menimpa — panggilan kedua menambah
 * stub baru di belakang yang lama. Kalau satu test mendaftarkan fake dua kali (mis. satu
 * per putaran percakapan), stub LAMA yang menang dan test jadi menguji hal yang salah.
 * Karena itu satu test di sini hanya mendaftarkan SATU fake: helper `fakeSkrip()` memilih
 * tool berdasarkan kata pemicu pada pesan pengguna terakhir, bukan urutan panggilan.
 */
class ChatbotAiTest extends TestCase
{
    use RefreshDatabase;

    private function pasien(bool $terverifikasi = true, string $email = 'pasien@klinik.test'): User
    {
        /** @var User $user */
        $user = User::factory()->pasien()->create(['email' => $email]);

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

    private function dokter(string $nama = 'drg. Beni Saputra', string $namaPoli = 'Poli Gigi'): Doctor
    {
        $poli = Poli::query()->firstOrCreate(['nama' => $namaPoli], ['deskripsi' => 'Layanan '.$namaPoli]);
        $user = User::factory()->role('dokter')->create(['name' => $nama]);

        $dokter = Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-'.Str::random(4),
            'spesialisasi' => 'Dokter Gigi',
            'tarif_konsultasi' => 35000,
        ]);

        DoctorSchedule::query()->create([
            'doctor_id' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'durasi_slot' => 30,
            'kuota' => 10,
            'is_active' => true,
        ]);

        return $dokter;
    }

    private function seninDepan(): string
    {
        return Carbon::parse('next monday')->toDateString();
    }

    /** @return \Illuminate\Http\Client\Response|\GuzzleHttp\Promise\PromiseInterface */
    private function responTeks(string $teks)
    {
        return Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => $teks], 'finish_reason' => 'stop']]], 200);
    }

    /** @return \Illuminate\Http\Client\Response|\GuzzleHttp\Promise\PromiseInterface */
    private function responTool(string $nama, array $argumen, string $id = 'call_1')
    {
        return Http::response(['choices' => [['message' => [
            'role' => 'assistant',
            'content' => null,
            'tool_calls' => [['id' => $id, 'type' => 'function', 'function' => ['name' => $nama, 'arguments' => json_encode($argumen)]]],
        ], 'finish_reason' => 'tool_calls']]], 200);
    }

    /** Model balas teks biasa (tanpa tool) untuk seluruh test. */
    private function fakeTeksSaja(string $teks): void
    {
        Http::fake(['*' => fn () => $this->responTeks($teks)]);
    }

    /**
     * Satu fake untuk seluruh percakapan dalam test.
     *
     * @param  array<int, array{kata: string, tool: string, argumen: array}>  $skenario
     *         'kata' = pemicu pada pesan pengguna terakhir; 'tool'/'argumen' yang dipanggil.
     */
    private function fakeSkrip(array $skenario, string $teksAkhir = 'Baik, ada lagi yang bisa dibantu?'): void
    {
        Http::fake(function ($request) use ($skenario, $teksAkhir) {
            $pesan = $request->data()['messages'] ?? [];

            // Sudah ada hasil tool di riwayat → model menjawab dengan teks.
            if (collect($pesan)->contains(fn ($m) => ($m['role'] ?? '') === 'tool')) {
                return $this->responTeks($teksAkhir);
            }

            $terakhirPengguna = '';
            foreach ($pesan as $m) {
                if (($m['role'] ?? '') === 'user') {
                    $terakhirPengguna = (string) ($m['content'] ?? '');
                }
            }

            foreach ($skenario as $bagian) {
                if (str_contains(Str::lower($terakhirPengguna), $bagian['kata'])) {
                    return $this->responTool($bagian['tool'], $bagian['argumen']);
                }
            }

            return $this->responTeks($teksAkhir);
        });
    }

    public function test_jawaban_model_disimpan_sebagai_pesan_bot(): void
    {
        $this->fakeTeksSaja('Halo, silakan tanya soal jadwal atau pendaftaran.');

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'halo'])
            ->assertRedirect(route('pasien.chat'));

        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'isi' => 'Halo, silakan tanya soal jadwal atau pendaftaran.',
            // 'ai' = jawaban model tanpa tool; 'faq' khusus jalur basis pengetahuan.
            'intent' => 'ai',
        ]);
    }

    public function test_tool_daftar_dokter_dijalankan_dan_intent_dicatat(): void
    {
        $this->dokter();

        $this->fakeSkrip([
            ['kata' => 'buka hari apa', 'tool' => 'daftar_dokter', 'argumen' => ['tanggal' => $this->seninDepan()]],
        ], 'drg. Beni praktik Senin.');

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'dokter gigi buka hari apa?']);

        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'tanya_jadwal',
        ]);
    }

    public function test_pasien_belum_terverifikasi_hanya_dapat_faq_tanpa_ai(): void
    {
        $dokter = $this->dokter();

        ChatbotKnowledge::query()->create([
            'kategori' => 'Pendaftaran',
            'pertanyaan' => 'syarat daftar berobat apa saja',
            'jawaban' => 'Bawa kartu identitas dan nomor WhatsApp aktif.',
            'is_active' => true,
        ]);

        $this->fakeSkrip([
            ['kata' => 'buat', 'tool' => 'buat_janji', 'argumen' => [
                'dokter_id' => $dokter->id,
                'tanggal' => $this->seninDepan(),
                'jam' => '08:00',
                'keluhan' => 'sakit gigi',
            ]],
        ], 'Kartu QR kamu belum diverifikasi petugas, jadi janji belum bisa dibuat.');

        $this->actingAs($this->pasien(terverifikasi: false))
            ->post(route('pasien.chat.kirim'), ['pesan' => 'buatkan janji dokter gigi senin jam 8']);

        $this->assertDatabaseCount('visits', 0);
        Http::assertNothingSent();
        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'belum_verifikasi',
        ]);

        $this->actingAs($this->pasien(terverifikasi: false, email: 'faq@klinik.test'))
            ->post(route('pasien.chat.kirim'), ['pesan' => 'syarat daftar berobat apa']);

        Http::assertNothingSent();
        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'faq',
            'isi' => 'Bawa kartu identitas dan nomor WhatsApp aktif.',
        ]);
    }

    public function test_buat_janji_tersimpan_kalau_sudah_diverifikasi_dan_slot_sesuai_tawaran(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        // Satu fake untuk dua putaran: putaran 1 menawarkan slot, putaran 2 mengonfirmasi.
        $this->fakeSkrip([
            ['kata' => 'kosong', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => [
                'dokter_id' => $dokter->id,
                'tanggal' => $tanggal,
                'jam' => '08:30',
                'keluhan' => 'sakit gigi sejak kemarin',
            ]],
        ], 'Baik, janji kamu sudah tersimpan.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'dokter gigi senin jam berapa yang kosong?']);

        $this->assertDatabaseCount('visits', 0);

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'iya saya setuju, buatkan janjinya']);

        $visit = Visit::query()->first();

        $this->assertNotNull($visit, 'janji dibuat dari percakapan');
        $this->assertSame('chatbot', $visit->sumber);
        $this->assertSame('booking', $visit->status);
        $this->assertSame('08:30', substr((string) $visit->jam, 0, 5));
        $this->assertSame('sakit gigi sejak kemarin', $visit->keluhan_awal);
    }

    public function test_keluhan_panjang_dipotong_120_karakter(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        $panjang = str_repeat('kepala pusing dan mual ', 12); // 276 karakter

        $this->fakeSkrip([
            ['kata' => 'kosong', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => [
                'dokter_id' => $dokter->id,
                'tanggal' => $tanggal,
                'jam' => '08:30',
                'keluhan' => $panjang,
            ]],
        ], 'Baik, janji kamu sudah tersimpan.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'dokter gigi senin jam berapa yang kosong?']);
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'iya setuju']);

        $keluhan = Visit::query()->first()?->keluhan_awal;

        $this->assertNotNull($keluhan);
        $this->assertSame(120, mb_strlen($keluhan), 'keluhan dipotong 120 karakter');
    }

    public function test_janji_tetap_dibuat_kalau_pasien_melewati_keluhan(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        $this->fakeSkrip([
            ['kata' => 'kosong', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            // Pasien menjawab "lewat" -> model tidak mengirim parameter keluhan.
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => [
                'dokter_id' => $dokter->id,
                'tanggal' => $tanggal,
                'jam' => '08:30',
            ]],
        ], 'Baik, janji kamu sudah tersimpan.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'dokter gigi senin jam berapa yang kosong?']);
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'setuju, keluhan lewat saja']);

        $visit = Visit::query()->first();

        $this->assertNotNull($visit, 'janji tetap dibuat walau keluhan dilewati');
        $this->assertNull($visit->keluhan_awal);
    }

    public function test_buat_janji_ditolak_kalau_slot_belum_pernah_ditawarkan(): void
    {
        $dokter = $this->dokter();

        // Model langsung memanggil buat_janji tanpa cek_jadwal lebih dulu.
        $this->fakeSkrip([
            ['kata' => 'langsung', 'tool' => 'buat_janji', 'argumen' => [
                'dokter_id' => $dokter->id,
                'tanggal' => $this->seninDepan(),
                'jam' => '08:30',
            ]],
        ], 'Maaf, saya perlu cek jadwal dulu sebelum membuat janji.');

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'langsung buatkan janji senin jam 8 pagi']);

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_buat_janji_ditolak_kalau_dokter_berbeda_dari_tawaran(): void
    {
        $ditawarkan = $this->dokter();
        $lain = $this->dokter('dr. Ayu Lestari', 'Poli Umum');
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        $this->fakeSkrip([
            ['kata' => 'jadwal', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $ditawarkan->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => ['dokter_id' => $lain->id, 'tanggal' => $tanggal, 'jam' => '08:30']],
        ], 'Maaf, saya ulangi cek jadwalnya dulu ya.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'jadwal dokter gigi senin?']);

        // Pasien setuju, tapi model membuat janji ke dokter lain.
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'ya setuju']);

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_tawaran_slot_tidak_bisa_dipakai_dua_kali(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        $this->fakeSkrip([
            ['kata' => 'jadwal', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal, 'jam' => '08:30']],
            ['kata' => 'lagi', 'tool' => 'buat_janji', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal, 'jam' => '08:30']],
        ], 'Janji tersimpan.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'jadwal senin?']);
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'ya setuju']);

        $this->assertDatabaseCount('visits', 1);

        // Kirim ulang janji yang sama tanpa tawaran baru → ditolak.
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'buat lagi jam yang sama']);

        $this->assertDatabaseCount('visits', 1);
    }

    public function test_buat_janji_lewat_chatbot_ditolak_kalau_masih_ada_janji_aktif(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        Visit::query()->create([
            'patient_id' => $pasien->profilAktif()->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $tanggal,
            'jam' => '09:00',
            'status' => 'booking',
            'sumber' => 'online',
        ]);

        $this->fakeSkrip([
            ['kata' => 'kosong', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal, 'jam' => '08:30']],
        ], 'Kamu masih punya janji aktif.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'jadwal senin jam berapa yang kosong?']);
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'ya setuju']);

        $this->assertSame(1, Visit::query()->where('patient_id', $pasien->profilAktif()->id)->count());
    }

    public function test_putaran_terakhir_melarang_tool_agar_model_wajib_menjawab(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();
        $pilihan = [];
        $no = 0;

        // Model selalu minta tool. Putaran terakhir harus dikirim TANPA parameter `tools`
        // supaya percakapan tidak berhenti tanpa jawaban.
        Http::fake(function ($request) use (&$pilihan, &$no, $dokter, $tanggal) {
            $data = $request->data();
            $pilihan[] = array_key_exists('tools', $data) ? 'ada tools' : 'tanpa tools';

            if (! array_key_exists('tools', $data)) {
                return $this->responTeks('Baik, jadwalnya sudah saya cek.');
            }

            $no++;

            return $this->responTool('cek_jadwal', ['dokter_id' => $dokter->id, 'tanggal' => $tanggal], 'call_'.$no);
        });

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'jadwal dokter gigi?']);

        $this->assertSame('tanpa tools', end($pilihan), 'putaran terakhir tanpa tools');
        $this->assertContains('ada tools', $pilihan, 'putaran awal tetap boleh memakai tool');
        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'isi' => 'Baik, jadwalnya sudah saya cek.',
        ]);
    }

    public function test_gateway_tidak_bisa_dihubungi_jawabannya_jujur_sibuk(): void
    {
        // Gateway dikonfigurasi (jadi AI memang aktif) tetapi koneksinya ditolak.
        Http::fake(function () {
            throw new ConnectionException('koneksi ke gateway ditolak');
        });

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'ada dokter spesialis jantung?'])
            ->assertRedirect(route('pasien.chat'));

        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'tidak_dikenal',
            'isi' => ChatbotService::JAWABAN_SIBUK,
        ]);

        $this->assertStringContainsString('Gateway model tidak bisa dihubungi', file_get_contents(storage_path('logs/laravel.log')));
    }

    public function test_gateway_model_mati_jatuh_ke_jawaban_faq(): void
    {
        ChatbotKnowledge::query()->create([
            'kategori' => 'Pendaftaran',
            'pertanyaan' => 'syarat daftar berobat apa saja',
            'jawaban' => 'Bawa kartu identitas dan nomor WhatsApp aktif.',
            'is_active' => true,
        ]);

        Http::fake(['*' => Http::response('gateway mati', 500)]);

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'syarat daftar berobat apa']);

        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'faq',
            'isi' => 'Bawa kartu identitas dan nomor WhatsApp aktif.',
        ]);
    }

    public function test_basis_pengetahuan_aktif_ikut_dikirim_ke_model(): void
    {
        ChatbotKnowledge::query()->create([
            'kategori' => 'Layanan',
            'pertanyaan' => 'jam buka layanan klinik',
            'jawaban' => 'Pendaftaran dibuka Senin-Jumat 08.00-16.00.',
            'is_active' => true,
        ]);

        ChatbotKnowledge::query()->create([
            'kategori' => 'Layanan',
            'pertanyaan' => 'catatan internal',
            'jawaban' => 'JANGAN DIKIRIM KE PASIEN',
            'is_active' => false,
        ]);

        $sistem = '';
        Http::fake(function ($request) use (&$sistem) {
            $pesan = collect($request->data()['messages'] ?? [])->firstWhere('role', 'system');
            $sistem = $pesan['content'] ?? '';

            return $this->responTeks('Baik.');
        });

        $this->actingAs($this->pasien())
            ->post(route('pasien.chat.kirim'), ['pesan' => 'jam buka klinik?']);

        $this->assertStringContainsString('Pendaftaran dibuka Senin-Jumat 08.00-16.00.', $sistem);
        $this->assertStringNotContainsString('JANGAN DIKIRIM KE PASIEN', $sistem);
        $this->assertStringContainsString('tetap WAJIB dari hasil tool', $sistem);
        $this->assertStringContainsString('Keluhan awal ditanya PALING AKHIR', $sistem);
        $this->assertStringContainsString('maksimal 120 karakter', $sistem);
        $this->assertStringContainsString('DILARANG KERAS membantu pasien memilihkan poli', $sistem);
    }

    public function test_batal_janji_lewat_chatbot_hanya_mengajukan_menunggu_persetujuan(): void
    {
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = Visit::query()->create([
            'patient_id' => $pasien->profilAktif()->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $this->seninDepan(),
            'jam' => '08:00',
            'status' => 'booking',
            'sumber' => 'online',
        ]);

        $this->fakeSkrip([
            ['kata' => 'batal', 'tool' => 'batal_janji', 'argumen' => [
                'visit_id' => $visit->id,
                'alasan' => 'berhalangan hadir',
            ]],
        ], 'Pengajuan pembatalan sudah dikirim dan menunggu persetujuan petugas.');

        $this->actingAs($pasien)
            ->post(route('pasien.chat.kirim'), ['pesan' => 'batalkan janji saya, alasan berhalangan hadir']);

        $this->assertSame('booking', $visit->refresh()->status);
        $this->assertDatabaseHas('pembatalan_janji', [
            'visit_id' => $visit->id,
            'patient_id' => $pasien->profilAktif()->id,
            'user_id' => $pasien->id,
            'alasan' => 'berhalangan hadir',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'pengirim' => 'bot',
            'intent' => 'batal_janji',
        ]);
    }

    public function test_panel_janji_tampil_di_halaman_chat(): void
    {
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();
        $pasien = $this->pasien();

        $this->fakeSkrip([
            ['kata' => 'jadwal', 'tool' => 'cek_jadwal', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]],
            ['kata' => 'setuju', 'tool' => 'buat_janji', 'argumen' => ['dokter_id' => $dokter->id, 'tanggal' => $tanggal, 'jam' => '09:00']],
        ], 'Janji tersimpan.');

        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'jadwal senin?']);
        $this->actingAs($pasien)->post(route('pasien.chat.kirim'), ['pesan' => 'ya setuju']);

        $this->assertDatabaseCount('visits', 1);

        $this->actingAs($pasien)
            ->get(route('pasien.chat'))
            ->assertOk()
            ->assertSee('Janji temu aktif')
            ->assertSee('drg. Beni Saputra');
    }
}
