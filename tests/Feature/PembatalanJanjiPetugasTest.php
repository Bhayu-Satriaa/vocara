<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\PembatalanJanji;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Daftar pengajuan pembatalan janji pasien dan pemrosesannya di sisi petugas. */
class PembatalanJanjiPetugasTest extends TestCase
{
    use RefreshDatabase;

    private function dokter(): Doctor
    {
        $poli = Poli::query()->firstOrCreate(['nama' => 'Poli Umum'], ['deskripsi' => 'Pemeriksaan umum']);
        $user = User::factory()->role('dokter')->create(['name' => 'dr. Ayu']);

        $dokter = Doctor::query()->create([
            'user_id' => $user->id,
            'poli_id' => $poli->id,
            'no_str' => 'STR-UJI',
            'spesialisasi' => 'Dokter Umum',
            'tarif_konsultasi' => 25000,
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

    private function pasien(string $nama = 'Budi Santoso'): Patient
    {
        $user = User::factory()->pasien()->create(['email' => strtolower(str_replace(' ', '.', $nama)).'@klinik.test']);

        return Patient::query()->create([
            'user_id' => $user->id,
            'nama_lengkap' => $nama,
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ]);
    }

    private function janji(Patient $pasien, Doctor $dokter, string $jam = '08:00'): Visit
    {
        return Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => Carbon::parse('next monday')->toDateString(),
            'jam' => $jam,
            'status' => 'booking',
            'sumber' => 'online',
        ]);
    }

    private function pengajuan(Visit $visit, string $alasan = 'berhalangan hadir'): PembatalanJanji
    {
        return PembatalanJanji::query()->create([
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'user_id' => $visit->patient->user_id,
            'alasan' => $alasan,
            'status' => 'menunggu',
        ]);
    }

    public function test_petugas_melihat_daftar_pengajuan_pembatalan(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->janji($pasien, $dokter);
        $this->pengajuan($visit, 'ada acara keluarga');

        $this->actingAs($petugas)
            ->get(route('petugas.pembatalan.index'))
            ->assertOk()
            ->assertSee('Pembatalan janji')
            ->assertSee('Budi Santoso')
            ->assertSee('ada acara keluarga')
            ->assertSee('Setujui pembatalan');
    }

    public function test_petugas_menyetujui_pembatalan_membebaskan_janji_dan_pasien_bisa_booking_lagi(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->janji($pasien, $dokter);
        $pengajuan = $this->pengajuan($visit);

        $this->actingAs($petugas)
            ->post(route('petugas.pembatalan.setujui', $pengajuan), ['catatan_petugas' => 'dikonfirmasi via telepon'])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame('batal', $visit->refresh()->status);
        $pengajuan->refresh();
        $this->assertSame('disetujui', $pengajuan->status);
        $this->assertSame('dikonfirmasi via telepon', $pengajuan->catatan_petugas);
        $this->assertSame($petugas->id, $pengajuan->diproses_oleh);
        $this->assertNotNull($pengajuan->diproses_at);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'setujui_pembatalan', 'subjek_id' => $pengajuan->id]);

        // Janji lama sudah batal, jadi data diri ini boleh membuat janji baru.
        $baru = app(BookingService::class)->buat($pasien, $dokter, Carbon::parse('next monday')->toDateString(), '08:30');
        $this->assertSame('booking', $baru->status);
    }

    public function test_petugas_menolak_pembatalan_janji_tetap_aktif_dan_pasien_tetap_terblokir(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->janji($pasien, $dokter);
        $pengajuan = $this->pengajuan($visit);

        $this->actingAs($petugas)
            ->post(route('petugas.pembatalan.tolak', $pengajuan), ['catatan_petugas' => 'jadwal masih tersedia'])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $pengajuan->refresh();
        $this->assertSame('ditolak', $pengajuan->status);
        $this->assertSame('jadwal masih tersedia', $pengajuan->catatan_petugas);
        $this->assertSame($petugas->id, $pengajuan->diproses_oleh);
        $this->assertNotNull($pengajuan->diproses_at);
        $this->assertSame('booking', $visit->refresh()->status);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tolak_pembatalan', 'subjek_id' => $pengajuan->id]);

        try {
            app(BookingService::class)->buat($pasien, $dokter, Carbon::parse('next monday')->toDateString(), '08:30');
            $this->fail('pasien seharusnya masih terblokir karena janjinya tetap aktif');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('janji', $e->errors());
        }
    }

    public function test_pengajuan_yang_sudah_diproses_tidak_bisa_diproses_ulang(): void
    {
        $petugas = User::factory()->role('petugas')->create();
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->janji($pasien, $dokter);
        $pengajuan = $this->pengajuan($visit);

        $this->actingAs($petugas)->post(route('petugas.pembatalan.setujui', $pengajuan));

        $this->actingAs($petugas)
            ->post(route('petugas.pembatalan.tolak', $pengajuan))
            ->assertSessionHas('peringatan');

        $this->assertSame('disetujui', $pengajuan->refresh()->status);
        $this->assertSame('batal', $visit->refresh()->status);
    }

    public function test_akses_pembatalan_janji_hanya_untuk_petugas_dan_admin(): void
    {
        $dokter = $this->dokter();
        $pasien = $this->pasien();
        $visit = $this->janji($pasien, $dokter);
        $pengajuan = $this->pengajuan($visit);

        $this->actingAs(User::factory()->pasien()->create())
            ->get(route('petugas.pembatalan.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->role('dokter')->create())
            ->post(route('petugas.pembatalan.setujui', $pengajuan))
            ->assertForbidden();

        $this->assertSame('menunggu', $pengajuan->refresh()->status);
    }
}
