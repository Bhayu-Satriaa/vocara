<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Form janji temu mandiri di halaman pasien. Aturan slot tetap di BookingService;
 * test ini memastikan gerbang verifikasi, kepemilikan data diri, dan pembatalan jalan.
 */
class JanjiTemuPasienTest extends TestCase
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

    private function pasien(array $ubah = [], string $email = 'pasien@klinik.test'): array
    {
        $user = User::factory()->pasien()->create(['email' => $email]);

        $pasien = Patient::query()->create(array_merge([
            'user_id' => $user->id,
            'no_rm' => 'RM-'.str_pad((string) (Patient::query()->count() + 1), 6, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'tgl_lahir' => '1995-05-20',
            'jenis_kelamin' => 'L',
            'verification_status' => 'terverifikasi',
        ], $ubah));

        return [$user, $pasien];
    }

    private function seninDepan(): string
    {
        return Carbon::parse('next monday')->toDateString();
    }

    public function test_halaman_janji_temu_terbuka_untuk_data_diri_terverifikasi(): void
    {
        [$user] = $this->pasien();
        $this->dokter();

        $this->actingAs($user)
            ->get(route('pasien.janji.index'))
            ->assertOk()
            ->assertSee('Buat janji temu')
            ->assertSee('dr. Ayu')
            ->assertSee('Poli Umum')
            ->assertSee('Buat janji temu dengan chatbot')
            ->assertSee(route('pasien.chat'), false);
    }

    /** Nama field form simpan harus sama dengan kunci validasi di JanjiTemuController::simpan(). */
    public function test_form_jam_kosong_mengirim_patient_id_sesuai_validasi(): void
    {
        [$user] = $this->pasien();
        $dokter = $this->dokter();

        $this->actingAs($user)
            ->get(route('pasien.janji.index', ['dokter_id' => $dokter->id, 'tanggal' => $this->seninDepan()]))
            ->assertOk()
            ->assertSee('name="patient_id"', false)
            ->assertSee('name="jam"', false);
    }

    public function test_data_diri_belum_terverifikasi_melihat_instruksi_dan_tidak_bisa_booking(): void
    {
        [$user, $pasien] = $this->pasien(['verification_status' => 'belum']);
        $dokter = $this->dokter();

        $this->actingAs($user)
            ->get(route('pasien.janji.index'))
            ->assertOk()
            ->assertSee('Belum ada data diri yang terverifikasi');

        $this->actingAs($user)
            ->post(route('pasien.janji.simpan'), [
                'patient_id' => $pasien->id,
                'dokter_id' => $dokter->id,
                'tanggal' => $this->seninDepan(),
                'jam' => '08:00',
            ])
            ->assertSessionHasErrors('jam');

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_slot_tampil_dan_janji_tersimpan_lewat_form(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();

        $this->actingAs($user)
            ->get(route('pasien.janji.index', ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee('08:00')
            ->assertSee('09:30');

        $this->actingAs($user)
            ->post(route('pasien.janji.simpan'), [
                'patient_id' => $pasien->id,
                'dokter_id' => $dokter->id,
                'tanggal' => $tanggal,
                'jam' => '08:00',
                'keluhan_awal' => 'demam 3 hari',
            ])
            ->assertRedirect(route('pasien.janji.saya'))
            ->assertSessionHas('sukses');

        $visit = Visit::query()->firstOrFail();

        $this->assertSame($pasien->id, $visit->patient_id);
        $this->assertSame('booking', $visit->status);
        $this->assertSame('online', $visit->sumber);
        $this->assertSame('demam 3 hari', $visit->keluhan_awal);
    }

    public function test_jam_di_luar_jadwal_dokter_ditolak(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();

        $this->actingAs($user)
            ->post(route('pasien.janji.simpan'), [
                'patient_id' => $pasien->id,
                'dokter_id' => $dokter->id,
                'tanggal' => $this->seninDepan(),
                'jam' => '13:00',
            ])
            ->assertSessionHasErrors('jam');

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_pasien_tidak_bisa_booking_atas_data_diri_akun_lain(): void
    {
        [$user] = $this->pasien();
        [, $punyaOrangLain] = $this->pasien([], 'lain@klinik.test');
        $dokter = $this->dokter();

        $this->actingAs($user)
            ->post(route('pasien.janji.simpan'), [
                'patient_id' => $punyaOrangLain->id,
                'dokter_id' => $dokter->id,
                'tanggal' => $this->seninDepan(),
                'jam' => '08:00',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_janji_saya_menampilkan_dan_pengajuan_batal_menunggu_persetujuan(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();

        $this->actingAs($user)->post(route('pasien.janji.simpan'), [
            'patient_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'tanggal' => $tanggal,
            'jam' => '08:00',
        ]);

        $visit = Visit::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('pasien.janji.saya'))
            ->assertOk()
            ->assertSee('dr. Ayu')
            ->assertSee('Ajukan pembatalan');

        $this->actingAs($user)
            ->post(route('pasien.janji.batal', $visit), ['alasan' => 'berhalangan hadir'])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pembatalan_janji', [
            'visit_id' => $visit->id,
            'patient_id' => $pasien->id,
            'user_id' => $user->id,
            'alasan' => 'berhalangan hadir',
            'status' => 'menunggu',
        ]);
        $this->assertSame('booking', $visit->refresh()->status);

        $this->actingAs($user)
            ->get(route('pasien.janji.saya'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan petugas')
            ->assertSee('berhalangan hadir')
            ->assertDontSee('Ajukan pembatalan');

        // Slot belum bebas sebelum petugas menyetujui pengajuan.
        $this->actingAs($user)
            ->get(route('pasien.janji.index', ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]))
            ->assertOk()
            ->assertDontSee('name="jam"', false);
    }

    public function test_alasan_pembatalan_wajib_diisi(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();

        $this->actingAs($user)->post(route('pasien.janji.simpan'), [
            'patient_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'tanggal' => $this->seninDepan(),
            'jam' => '08:00',
        ]);

        $visit = Visit::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('pasien.janji.batal', $visit), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('pembatalan_janji', 0);
        $this->assertSame('booking', $visit->refresh()->status);
    }

    public function test_pengajuan_pembatalan_ganda_ditolak(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();

        $this->actingAs($user)->post(route('pasien.janji.simpan'), [
            'patient_id' => $pasien->id,
            'dokter_id' => $dokter->id,
            'tanggal' => $this->seninDepan(),
            'jam' => '08:00',
        ]);

        $visit = Visit::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('pasien.janji.batal', $visit), ['alasan' => 'berhalangan hadir']);

        $this->actingAs($user)
            ->post(route('pasien.janji.batal', $visit), ['alasan' => 'berhalangan hadir'])
            ->assertSessionHas('peringatan');

        $this->assertDatabaseCount('pembatalan_janji', 1);
    }

    public function test_janji_milik_akun_lain_tidak_bisa_dibatalkan(): void
    {
        [$user] = $this->pasien();
        [, $pasienLain] = $this->pasien([], 'lain@klinik.test');
        $dokter = $this->dokter();

        $visit = Visit::query()->create([
            'patient_id' => $pasienLain->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $this->seninDepan(),
            'jam' => '08:00',
            'status' => 'booking',
            'sumber' => 'online',
        ]);

        $this->actingAs($user)
            ->post(route('pasien.janji.batal', $visit))
            ->assertForbidden();

        $this->assertSame('booking', $visit->refresh()->status);
    }

    public function test_data_diri_dengan_janji_aktif_tidak_bisa_booking_lagi_lewat_form(): void
    {
        [$user, $pasien] = $this->pasien();
        $dokter = $this->dokter();
        $tanggal = $this->seninDepan();

        Visit::query()->create([
            'patient_id' => $pasien->id,
            'doctor_id' => $dokter->id,
            'poli_id' => $dokter->poli_id,
            'tgl_kunjungan' => $tanggal,
            'jam' => '08:00',
            'status' => 'booking',
            'sumber' => 'online',
        ]);

        $this->actingAs($user)
            ->get(route('pasien.janji.index'))
            ->assertOk()
            ->assertSee('Masih ada janji aktif')
            ->assertSee('Selesaikan atau batalkan dulu');

        // Form jam kosong tidak ditampilkan untuk data diri yang masih punya janji aktif.
        $this->actingAs($user)
            ->get(route('pasien.janji.index', ['dokter_id' => $dokter->id, 'tanggal' => $tanggal]))
            ->assertOk()
            ->assertDontSee('name="jam"', false);

        $this->actingAs($user)
            ->post(route('pasien.janji.simpan'), [
                'patient_id' => $pasien->id,
                'dokter_id' => $dokter->id,
                'tanggal' => $tanggal,
                'jam' => '08:30',
            ])
            ->assertSessionHasErrors('janji');

        $this->assertSame(1, Visit::query()->where('patient_id', $pasien->id)->count());
    }
}
