<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\ChatbotKnowledge;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\MedicalRecordDiagnosis;
use App\Models\Medicine;
use App\Models\MedicineStockMovement;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\PembatalanJanji;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\QrScanLog;
use App\Models\Service;
use App\Models\SpeechLog;
use App\Models\TriageResult;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data dummy agar semua halaman semua role terlihat hidup:
 * admin, petugas, dokter, apoteker, dan pasien.
 * Jalankan: php artisan db:seed --class=DemoHidupSeeder
 */
class DemoHidupSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@klinik.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@klinik.test')->firstOrFail();
        $apoteker = User::where('email', 'apoteker@klinik.test')->firstOrFail();
        $dokterAyu = User::where('email', 'dokter.ayu@klinik.test')->firstOrFail();
        $dokterBeni = User::where('email', 'dokter.beni@klinik.test')->firstOrFail();
        $dokterCitra = User::where('email', 'dokter.citra@klinik.test')->firstOrFail();

        $doctorAyu = Doctor::where('user_id', $dokterAyu->id)->firstOrFail();
        $doctorBeni = Doctor::where('user_id', $dokterBeni->id)->firstOrFail();
        $doctorCitra = Doctor::where('user_id', $dokterCitra->id)->firstOrFail();

        $poliUmum = Poli::where('nama', 'Poli Umum')->firstOrFail();
        $poliGigi = Poli::where('nama', 'Poli Gigi')->firstOrFail();
        $poliAnak = Poli::where('nama', 'Poli Anak')->firstOrFail();
        $konsultasi = Service::where('nama', 'Konsultasi Dokter')->first();

        // ---------- 1. Obat & stok ----------
        $obat = [
            ['kode' => 'OBT-001', 'nama' => 'Paracetamol 500 mg', 'kategori' => 'Analgesik', 'satuan' => 'tablet', 'harga' => 500, 'stok' => 320, 'stok_minimum' => 100, 'tgl' => '+420 days'],
            ['kode' => 'OBT-002', 'nama' => 'Amoksisilin 500 mg', 'kategori' => 'Antibiotik', 'satuan' => 'tablet', 'harga' => 1200, 'stok' => 240, 'stok_minimum' => 100, 'tgl' => '+600 days'],
            ['kode' => 'OBT-003', 'nama' => 'Antasida DOEN', 'kategori' => 'Antasida', 'satuan' => 'tablet', 'harga' => 600, 'stok' => 60, 'stok_minimum' => 80, 'tgl' => '+30 days'],
            ['kode' => 'OBT-004', 'nama' => 'Oralit', 'kategori' => 'Cairan & Elektrolit', 'satuan' => 'sachet', 'harga' => 3000, 'stok' => 80, 'stok_minimum' => 20, 'tgl' => '+300 days'],
            ['kode' => 'OBT-005', 'nama' => 'Vitamin C 500 mg', 'kategori' => 'Vitamin', 'satuan' => 'tablet', 'harga' => 800, 'stok' => 18, 'stok_minimum' => 50, 'tgl' => '+45 days'],
            ['kode' => 'OBT-006', 'nama' => 'CTM 4 mg', 'kategori' => 'Antihistamin', 'satuan' => 'tablet', 'harga' => 400, 'stok' => 0, 'stok_minimum' => 50, 'tgl' => '+280 days'],
            ['kode' => 'OBT-007', 'nama' => 'Asam Mefenamat 500 mg', 'kategori' => 'Analgesik', 'satuan' => 'tablet', 'harga' => 900, 'stok' => 180, 'stok_minimum' => 60, 'tgl' => '+500 days'],
            ['kode' => 'OBT-008', 'nama' => 'Ibuprofen 400 mg', 'kategori' => 'Analgesik', 'satuan' => 'tablet', 'harga' => 700, 'stok' => 140, 'stok_minimum' => 60, 'tgl' => '+380 days'],
            ['kode' => 'OBT-009', 'nama' => 'Ambroxol 30 mg', 'kategori' => 'Obat Batuk', 'satuan' => 'tablet', 'harga' => 650, 'stok' => 38, 'stok_minimum' => 40, 'tgl' => '+320 days'],
            ['kode' => 'OBT-010', 'nama' => 'Omeprazole 20 mg', 'kategori' => 'Antasida', 'satuan' => 'kapsul', 'harga' => 1500, 'stok' => 120, 'stok_minimum' => 50, 'tgl' => '+400 days'],
            ['kode' => 'OBT-011', 'nama' => 'Metformin 500 mg', 'kategori' => 'Antidiabetik', 'satuan' => 'tablet', 'harga' => 1000, 'stok' => 200, 'stok_minimum' => 60, 'tgl' => '+70 days'],
            ['kode' => 'OBT-012', 'nama' => 'Amlodipine 5 mg', 'kategori' => 'Antihipertensi', 'satuan' => 'tablet', 'harga' => 1100, 'stok' => 150, 'stok_minimum' => 60, 'tgl' => '+450 days'],
            ['kode' => 'OBT-013', 'nama' => 'Captopril 25 mg', 'kategori' => 'Antihipertensi', 'satuan' => 'tablet', 'harga' => 800, 'stok' => 0, 'stok_minimum' => 40, 'tgl' => '+260 days'],
            ['kode' => 'OBT-014', 'nama' => 'Ibuprofen Sirup 100 mg/5 ml', 'kategori' => 'Analgesik', 'satuan' => 'botol', 'harga' => 12000, 'stok' => 45, 'stok_minimum' => 15, 'tgl' => '+150 days'],
            ['kode' => 'OBT-015', 'nama' => 'Loratadine 10 mg', 'kategori' => 'Antihistamin', 'satuan' => 'tablet', 'harga' => 1200, 'stok' => 95, 'stok_minimum' => 30, 'tgl' => '+60 days'],
            ['kode' => 'OBT-016', 'nama' => 'Povidone Iodine 60 ml', 'kategori' => 'Antiseptik', 'satuan' => 'botol', 'harga' => 9000, 'stok' => 25, 'stok_minimum' => 10, 'tgl' => '+500 days'],
        ];
        $medicines = [];
        foreach ($obat as $data) {
            $tgl = $data['tgl'];
            unset($data['tgl']);
            $med = Medicine::updateOrCreate(['kode' => $data['kode']], $data + [
                'is_active' => true,
                'tgl_kedaluwarsa' => now()->modify($tgl)->toDateString(),
            ]);
            $medicines[$med->kode] = $med;

            MedicineStockMovement::firstOrCreate(
                ['medicine_id' => $med->id, 'tipe' => 'masuk', 'keterangan' => 'Stok awal gudang farmasi'],
                ['jumlah' => $med->stok ?: 50, 'created_by' => $apoteker->id, 'created_at' => now()->subDays(3)]
            );
        }
        $this->command?->info('Obat & stok: '.count($medicines).' item');

        // ---------- 2. Kode ICD-10 tambahan ----------
        $penyakit = [
            ['kode_icd10' => 'J00', 'nama' => 'Nasofaringitis akut (common cold)'],
            ['kode_icd10' => 'J20.9', 'nama' => 'Bronkitis akut, tidak spesifik'],
            ['kode_icd10' => 'K29.7', 'nama' => 'Gastritis, tidak spesifik'],
            ['kode_icd10' => 'K01.1', 'nama' => 'Gigi impaksi'],
            ['kode_icd10' => 'R51', 'nama' => 'Nyeri kepala'],
        ];
        foreach ($penyakit as $p) {
            Disease::updateOrCreate(['kode_icd10' => $p['kode_icd10']], $p);
        }

        // ---------- 3. Rapikan data Pasien Demo lama (hasil AnalitikDemoSeeder) ----------
        $urut = 1000;
        Patient::whereNull('no_rm')->where('nama_lengkap', 'like', 'Pasien Demo %')->orderBy('id')->each(function (Patient $p) use (&$urut, $admin) {
            $p->update([
                'no_rm' => 'RM-00'.($urut++),
                'verification_status' => 'terverifikasi',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'alamat' => $p->alamat ?: 'Jl. Melati No. '.rand(1, 40).', Bandung',
            ]);
        });

        // ---------- 4. Akun pasien demo & data diri ----------
        $userSiti = User::updateOrCreate(
            ['email' => 'pasien.demo@klinik.test'],
            ['name' => 'Siti Aminah', 'password' => 'password', 'role' => 'pasien', 'is_active' => true]
        );
        $userRizky = User::find(7);

        $dataPasien = [
            ['key' => 'siti', 'nama' => 'Siti Aminah', 'wa' => '081234567890', 'lahir' => '1992-04-12', 'jk' => 'P', 'darah' => 'O', 'alamat' => 'Jl. Merdeka No. 10, Bandung', 'alergi' => 'Amoksisilin — ruam kulit.', 'rm' => 'RM-000201', 'user_id' => $userSiti->id, 'utama' => true, 'hubungan' => 'diri sendiri'],
            ['key' => 'aisyah', 'nama' => 'Aisyah Putri', 'wa' => '081234567890', 'lahir' => '2019-08-14', 'jk' => 'P', 'darah' => 'A', 'alamat' => 'Jl. Merdeka No. 10, Bandung', 'alergi' => null, 'rm' => 'RM-000202', 'user_id' => $userSiti->id, 'utama' => false, 'hubungan' => 'anak'],
            ['key' => 'budi', 'nama' => 'Budi Santoso', 'wa' => '081345678901', 'lahir' => '1985-05-20', 'jk' => 'L', 'darah' => 'O', 'alamat' => 'Jl. Kenanga No. 5, Bandung', 'alergi' => null, 'rm' => 'RM-000203', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'dewi', 'nama' => 'Dewi Sartika', 'wa' => '081456789012', 'lahir' => '1998-08-03', 'jk' => 'P', 'darah' => 'B', 'alamat' => 'Jl. Dahlia No. 21, Bandung', 'alergi' => null, 'rm' => 'RM-000204', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'rudi', 'nama' => 'Rudi Hartono', 'wa' => '081567890123', 'lahir' => '1979-11-30', 'jk' => 'L', 'darah' => 'AB', 'alamat' => 'Jl. Anggrek No. 7, Bandung', 'alergi' => 'Seafood — gatal dan bengkak.', 'rm' => 'RM-000205', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'agus', 'nama' => 'Agus Salim', 'wa' => '081678901234', 'lahir' => '1990-02-15', 'jk' => 'L', 'darah' => 'O', 'alamat' => 'Jl. Mawar No. 3, Bandung', 'alergi' => null, 'rm' => 'RM-000206', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'ani', 'nama' => 'Ani Lestari', 'wa' => '085711223344', 'lahir' => '1996-06-21', 'jk' => 'P', 'darah' => 'A', 'alamat' => 'Jl. Flamboyan No. 12, Bandung', 'alergi' => null, 'rm' => 'RM-000207', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'hendra', 'nama' => 'Hendra Wijaya', 'wa' => '081789012345', 'lahir' => '1987-03-11', 'jk' => 'L', 'darah' => '-', 'alamat' => 'Jl. Cempaka No. 9, Bandung', 'alergi' => 'Debu — bersin berulang.', 'rm' => 'RM-000208', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'maya', 'nama' => 'Maya Sari', 'wa' => '081890123456', 'lahir' => '1994-12-01', 'jk' => 'P', 'darah' => 'B', 'alamat' => 'Jl. Tulip No. 2, Bandung', 'alergi' => null, 'rm' => 'RM-000209', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'dian', 'nama' => 'Dian Permata', 'wa' => '081901234567', 'lahir' => '1991-07-17', 'jk' => 'P', 'darah' => 'O', 'alamat' => 'Jl. Sakura No. 6, Bandung', 'alergi' => null, 'rm' => 'RM-000210', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'eko', 'nama' => 'Eko Prasetyo', 'wa' => '082012345678', 'lahir' => '1983-09-25', 'jk' => 'L', 'darah' => 'A', 'alamat' => 'Jl. Kamboja No. 14, Bandung', 'alergi' => null, 'rm' => 'RM-000211', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'putri', 'nama' => 'Putri Ayu', 'wa' => '082123456789', 'lahir' => '1999-01-30', 'jk' => 'P', 'darah' => 'AB', 'alamat' => 'Jl. Teratai No. 8, Bandung', 'alergi' => null, 'rm' => 'RM-000212', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'bayu', 'nama' => 'Bayu Adi', 'wa' => '082234567890', 'lahir' => '1993-04-05', 'jk' => 'L', 'darah' => 'O', 'alamat' => 'Jl. Kemuning No. 11, Bandung', 'alergi' => null, 'rm' => 'RM-000213', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'lina', 'nama' => 'Lina Marlina', 'wa' => '082345678901', 'lahir' => '1988-10-22', 'jk' => 'P', 'darah' => 'A', 'alamat' => 'Jl. Bougenville No. 4, Bandung', 'alergi' => null, 'rm' => 'RM-000214', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'tono', 'nama' => 'Tono Supriyono', 'wa' => '082456789012', 'lahir' => '1975-06-18', 'jk' => 'L', 'darah' => 'B', 'alamat' => 'Jl. Pahlawan No. 30, Bandung', 'alergi' => null, 'rm' => 'RM-000215', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'rina', 'nama' => 'Rina Kartika', 'wa' => '082567890123', 'lahir' => '1997-03-09', 'jk' => 'P', 'darah' => 'O', 'alamat' => 'Jl. Dipatiukur No. 18, Bandung', 'alergi' => null, 'rm' => 'RM-000216', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'yusuf', 'nama' => 'Yusuf Hidayat', 'wa' => '082678901234', 'lahir' => '1995-05-12', 'jk' => 'L', 'darah' => 'A', 'alamat' => 'Jl. Sukajadi No. 22, Bandung', 'alergi' => null, 'rm' => 'RM-000217', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'kartika', 'nama' => 'Kartika Sari', 'wa' => '082789012345', 'lahir' => '1993-09-02', 'jk' => 'P', 'darah' => 'B', 'alamat' => 'Jl. Setiabudi No. 15, Bandung', 'alergi' => null, 'rm' => 'RM-000218', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'fikri', 'nama' => 'Fikri Maulana', 'wa' => '082890123456', 'lahir' => '1990-12-12', 'jk' => 'L', 'darah' => 'O', 'alamat' => 'Jl. Pasteur No. 7, Bandung', 'alergi' => null, 'rm' => 'RM-000219', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'raka', 'nama' => 'Raka Pratama', 'wa' => '082901234567', 'lahir' => '2020-02-20', 'jk' => 'L', 'darah' => 'O', 'alamat' => 'Jl. Sukasenang No. 6, Bandung', 'alergi' => null, 'rm' => 'RM-000220', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'nadia', 'nama' => 'Nadia Salsabila', 'wa' => '083012345678', 'lahir' => '2018-11-11', 'jk' => 'P', 'darah' => 'A', 'alamat' => 'Jl. Buahbatu No. 19, Bandung', 'alergi' => null, 'rm' => 'RM-000221', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            ['key' => 'joko', 'nama' => 'Joko Santoso', 'wa' => '083123456789', 'lahir' => '1982-08-08', 'jk' => 'L', 'darah' => 'B', 'alamat' => 'Jl. Kiaracondong No. 25, Bandung', 'alergi' => null, 'rm' => 'RM-000222', 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri'],
            // Dua data diri baru (belum verifikasi) untuk antrean verifikasi admin/petugas
            ['key' => 'nabila', 'nama' => 'Nabila Rahma', 'wa' => '083234567890', 'lahir' => '2000-01-10', 'jk' => 'P', 'darah' => 'O', 'alamat' => 'Jl. Margacinta No. 12, Bandung', 'alergi' => null, 'rm' => null, 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri', 'belum' => true],
            ['key' => 'fajar', 'nama' => 'Fajar Nugraha', 'wa' => '083345678901', 'lahir' => '1988-09-09', 'jk' => 'L', 'darah' => '-', 'alamat' => 'Jl. Antapani No. 3, Bandung', 'alergi' => null, 'rm' => null, 'user_id' => null, 'utama' => false, 'hubungan' => 'diri sendiri', 'belum' => true],
        ];

        $pasien = [];
        foreach ($dataPasien as $d) {
            $p = Patient::updateOrCreate(
                ['nama_lengkap' => $d['nama'], 'no_wa' => $d['wa']],
                [
                    'user_id' => $d['user_id'],
                    'no_rm' => $d['rm'],
                    'hubungan_keluarga' => $d['hubungan'],
                    'tgl_lahir' => $d['lahir'],
                    'jenis_kelamin' => $d['jk'],
                    'alamat' => $d['alamat'],
                    'golongan_darah' => $d['darah'],
                    'alergi' => $d['alergi'],
                    'verification_status' => empty($d['belum']) ? 'terverifikasi' : 'belum',
                    'verified_by' => empty($d['belum']) ? $petugas->id : null,
                    'verified_at' => empty($d['belum']) ? now() : null,
                ]
            );
            $p->is_utama = ! empty($d['utama']);
            $p->save();
            if (! empty($d['belum'])) {
                $p->verification_status = 'belum';
                $p->no_rm = null;
                $p->verified_by = null;
                $p->verified_at = null;
                $p->save();
            }
            $pasien[$d['key']] = $p;
        }
        // Pastikan Rizky (akun pasien asli) juga tampil utuh & punya data
        $rizky = $userRizky ? Patient::where('user_id', $userRizky->id)->first() : null;

        // ---------- 5. Helper pembuat kunjungan ----------
        $nomorAntrian = [
            $doctorAyu->id => ['08:00' => 1, '08:10' => 2, '08:20' => 3, '08:30' => 4, '08:40' => 5, '08:50' => 6, '09:00' => 7, '09:15' => 8, '09:25' => 9, '09:30' => 10, '09:35' => 11, '09:40' => 12, '09:50' => 13, '10:00' => 14, '11:30' => 15, '13:00' => 16, '13:30' => 17],
            $doctorBeni->id => ['08:30' => 1, '09:10' => 2, '09:40' => 3, '13:00' => 4],
            $doctorCitra->id => ['08:35' => 1, '09:05' => 2, '09:20' => 3, '09:30' => 4],
        ];

        $buatKunjungan = function (Doctor $dokter, Poli $poli, Patient $p, string $tanggal, string $jam, string $status, array $extra = []) use ($nomorAntrian, $petugas) {
            $key = $dokter->id.'|'.$tanggal.'|'.$jam;
            $no = $extra['no_antrian'] ?? ($nomorAntrian[$dokter->id][$jam] ?? null);
            unset($extra['no_antrian']);

            return Visit::updateOrCreate(
                ['doctor_id' => $dokter->id, 'tgl_kunjungan' => $tanggal, 'jam' => $jam],
                array_merge([
                    'patient_id' => $p->id,
                    'poli_id' => $poli->id,
                    'no_antrian' => $status === 'booking' || $status === 'batal' ? $no : $no,
                    'status' => $status,
                    'sumber' => 'online',
                    'checkin_metode' => in_array($status, ['menunggu', 'diperiksa', 'farmasi', 'pembayaran', 'selesai'], true) ? 'manual' : null,
                    'checkin_at' => in_array($status, ['menunggu', 'diperiksa', 'farmasi', 'pembayaran', 'selesai'], true) ? now()->setTime((int) substr($jam, 0, 2), max(0, (int) substr($jam, 3, 2) - 5)) : null,
                    'checkin_by' => in_array($status, ['menunggu', 'diperiksa', 'farmasi', 'pembayaran', 'selesai'], true) ? $petugas->id : null,
                ], $extra)
            );
        };

        $buatRekam = function (Visit $visit, array $data, array $diagnosis = []) {
            $mr = MedicalRecord::updateOrCreate(['visit_id' => $visit->id], $data);
            foreach ($diagnosis as $d) {
                $disease = Disease::where('kode_icd10', $d['kode'])->first();
                if ($disease) {
                    MedicalRecordDiagnosis::firstOrCreate(
                        ['medical_record_id' => $mr->id, 'disease_id' => $disease->id],
                        ['tipe' => $d['tipe'] ?? 'primer']
                    );
                }
            }

            return $mr;
        };

        $buatResep = function (Visit $visit, Doctor $dokter, string $status, array $items, array $extra = []) {
            $resep = Prescription::updateOrCreate(
                ['visit_id' => $visit->id],
                array_merge([
                    'doctor_id' => $dokter->id,
                    'apoteker_id' => in_array($status, ['disiapkan', 'selesai'], true) ? 3 : null,
                    'status' => $status,
                    'catatan' => 'Habiskan antibiotik sesuai dosis.',
                ], $extra)
            );
            PrescriptionItem::where('prescription_id', $resep->id)->delete();
            foreach ($items as $it) {
                $med = Medicine::where('kode', $it['kode'])->first();
                PrescriptionItem::create([
                    'prescription_id' => $resep->id,
                    'medicine_id' => $med?->id ?? $medicines['OBT-001']->id,
                    'nama_obat' => $med?->nama ?? $it['nama'] ?? 'Obat',
                    'jumlah' => $it['jumlah'] ?? 10,
                    'dosis' => $it['dosis'] ?? '500 mg',
                    'aturan_pakai' => $it['aturan'] ?? '3×1 sesudah makan',
                    'harga' => ($med?->harga ?? 500) * ($it['jumlah'] ?? 10),
                ]);
            }

            return $resep;
        };

        $buatBayar = function (Visit $visit, float $jasa, float $obat, string $status, ?string $metode = null) use ($petugas) {
            $total = $jasa + $obat;

            return Payment::updateOrCreate(
                ['visit_id' => $visit->id],
                [
                    'kasir_id' => $status === 'lunas' ? $petugas->id : null,
                    'nomor_kwitansi' => 'KW-'.str_pad((string) $visit->id, 6, '0', STR_PAD_LEFT),
                    'total_jasa' => $jasa,
                    'total_obat' => $obat,
                    'total_bayar' => $total,
                    'metode' => $metode,
                    'status' => $status,
                    'dibayar_at' => $status === 'lunas' ? now()->subMinutes(5) : null,
                ]
            );
        };

        $tambahLayanan = function (Visit $visit, float $tarif) use ($konsultasi) {
            if ($konsultasi) {
                VisitService::updateOrCreate(
                    ['visit_id' => $visit->id, 'service_id' => $konsultasi->id],
                    ['qty' => 1, 'harga' => $tarif]
                );
            }
        };

        $hariIni = today()->toDateString();

        // ================= POLI UMUM (dr. Ayu) =================
        // Menunggu
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['siti'], $hariIni, '09:00', 'menunggu', ['keluhan_awal' => 'Demam 3 hari, batuk berdahak, nafsu makan menurun.']);
        $tambahLayanan($v, 25000);
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['budi'], $hariIni, '09:25', 'menunggu', ['keluhan_awal' => 'Nyeri kepala sejak kemarin, kadang pusing.']);
        $tambahLayanan($v, 25000);
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['dewi'], $hariIni, '09:40', 'menunggu', ['keluhan_awal' => 'Nyeri ulu hati, mual setelah makan.']);
        $tambahLayanan($v, 25000);
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['rudi'], $hariIni, '09:50', 'menunggu', ['keluhan_awal' => 'Batuk pilek 2 hari, tenggorokan gatal.']);
        $tambahLayanan($v, 25000);
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['agus'], $hariIni, '10:00', 'menunggu', ['keluhan_awal' => 'Kontrol rutin hipertensi, tidak ada keluhan.']);
        $tambahLayanan($v, 25000);

        // Sedang diperiksa
        $visitDiperiksaAni = $buatKunjungan($doctorAyu, $poliUmum, $pasien['ani'], $hariIni, '09:15', 'diperiksa', ['keluhan_awal' => 'Demam 2 hari, batuk berdahak, nyeri menelan.']);
        $tambahLayanan($visitDiperiksaAni, 25000);
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['hendra'], $hariIni, '09:30', 'diperiksa', ['keluhan_awal' => 'Nyeri perut kanan bawah sejak semalam.']);
        $tambahLayanan($v, 25000);

        // Farmasi (resep aktif untuk apoteker)
        $visitFarmasiMaya = $buatKunjungan($doctorAyu, $poliUmum, $pasien['maya'], $hariIni, '08:50', 'farmasi', ['keluhan_awal' => 'Demam, batuk berdahak, pilek.']);
        $buatRekam($visitFarmasiMaya, [
            'subjective' => 'Demam 3 hari, batuk berdahak, pilek. Tidak ada sesak napas.',
            'objective' => 'Faring hiperemis, tonsil T1-T1, paru vesikuler, abdomen supel.',
            'assessment' => 'ISPA non-pneumonia.',
            'plan' => 'Edukasi istirahat cukup, hidrasi, kontrol bila demam lebih dari 3 hari.',
            'tekanan_darah' => '120/80', 'suhu' => 37.8, 'nadi' => 86, 'napas' => 18, 'berat_badan' => 58, 'tinggi_badan' => 160,
        ], [['kode' => 'J06.9']]);
        $resepMaya = $buatResep($visitFarmasiMaya, $doctorAyu, 'disiapkan', [
            ['kode' => 'OBT-002', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 sesudah makan'],
            ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 bila demam'],
        ]);
        $tambahLayanan($visitFarmasiMaya, 25000);

        $visitFarmasiEko = $buatKunjungan($doctorAyu, $poliUmum, $pasien['eko'], $hariIni, '08:30', 'farmasi', ['keluhan_awal' => 'Nyeri lambung, mual, perut terasa penuh.']);
        $buatRekam($visitFarmasiEko, [
            'subjective' => 'Nyeri ulu hati sejak 2 hari, mual, nyeri bertambah saat lapar.',
            'objective' => 'Abdomen supel, nyeri tekan epigastrium (+), bising usus normal.',
            'assessment' => 'Dispepsia fungsional.',
            'plan' => 'Obat maag sebelum makan, hindari makanan pedas dan kopi.',
            'tekanan_darah' => '118/78', 'suhu' => 36.6, 'nadi' => 80, 'napas' => 18, 'berat_badan' => 70, 'tinggi_badan' => 170,
        ], [['kode' => 'K30']]);
        $buatResep($visitFarmasiEko, $doctorAyu, 'disiapkan', [
            ['kode' => 'OBT-003', 'jumlah' => 12, 'dosis' => '1 tablet', 'aturan' => '3×1 sebelum makan'],
            ['kode' => 'OBT-010', 'jumlah' => 10, 'dosis' => '20 mg', 'aturan' => '1×1 sebelum makan'],
        ]);
        $tambahLayanan($visitFarmasiEko, 25000);

        $visitFarmasiDian = $buatKunjungan($doctorAyu, $poliUmum, $pasien['dian'], $hariIni, '08:40', 'farmasi', ['keluhan_awal' => 'Nyeri kepala berdenyut, demam ringan.']);
        $buatRekam($visitFarmasiDian, [
            'subjective' => 'Nyeri kepala berdenyut sejak semalam, demam ringan.',
            'objective' => 'TD 125/80, suhu 37.4°C, tidak ada tanda neurologis fokal.',
            'assessment' => 'Nyeri kepala tegang, suspek ISPA ringan.',
            'plan' => 'Analgesik sesuai keluhan, hidrasi, istirahat.',
            'tekanan_darah' => '125/80', 'suhu' => 37.4, 'nadi' => 82, 'napas' => 16, 'berat_badan' => 54, 'tinggi_badan' => 158,
        ], [['kode' => 'R51'], ['kode' => 'J06.9', 'tipe' => 'sekunder']]);
        $buatResep($visitFarmasiDian, $doctorAyu, 'menunggu', [
            ['kode' => 'OBT-007', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 sesudah makan'],
        ]);
        $tambahLayanan($visitFarmasiDian, 25000);

        // Pembayaran (resep selesai, menunggu bayar)
        $visitBayarPutri = $buatKunjungan($doctorAyu, $poliUmum, $pasien['putri'], $hariIni, '08:20', 'pembayaran', ['keluhan_awal' => 'Perut kembung, mual, nyeri ulu hati.']);
        $buatRekam($visitBayarPutri, [
            'subjective' => 'Perut kembung dan mual sejak kemarin, nyeri ulu hati.',
            'objective' => 'Abdomen supel, nyeri tekan epigastrium (+).',
            'assessment' => 'Dispepsia.',
            'plan' => 'Antasida 3×1 sebelum makan, edukasi diet.',
            'tekanan_darah' => '110/70', 'suhu' => 36.5, 'nadi' => 78, 'napas' => 16, 'berat_badan' => 50, 'tinggi_badan' => 155,
        ], [['kode' => 'K30']]);
        $resepPutri = $buatResep($visitBayarPutri, $doctorAyu, 'selesai', [
            ['kode' => 'OBT-003', 'jumlah' => 10, 'dosis' => '1 tablet', 'aturan' => '3×1 sebelum makan'],
            ['kode' => 'OBT-005', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '1×1 sesudah makan'],
        ], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subMinutes(20)]);
        $tambahLayanan($visitBayarPutri, 25000);
        $buatBayar($visitBayarPutri, 25000, 10000, 'belum_bayar');

        $visitBayarBayu = $buatKunjungan($doctorAyu, $poliUmum, $pasien['bayu'], $hariIni, '08:10', 'pembayaran', ['keluhan_awal' => 'Batuk kering 4 hari, tenggorokan gatal.']);
        $buatRekam($visitBayarBayu, [
            'subjective' => 'Batuk kering 4 hari, tenggorokan gatal.',
            'objective' => 'Faring hiperemis ringan, paru vesikuler.',
            'assessment' => 'ISPA ringan.',
            'plan' => 'Ambroxol dan vitamin, kontrol bila batuk menetap.',
            'tekanan_darah' => '120/80', 'suhu' => 36.9, 'nadi' => 80, 'napas' => 18, 'berat_badan' => 68, 'tinggi_badan' => 172,
        ], [['kode' => 'J06.9']]);
        $buatResep($visitBayarBayu, $doctorAyu, 'selesai', [
            ['kode' => 'OBT-009', 'jumlah' => 10, 'dosis' => '30 mg', 'aturan' => '3×1 sesudah makan'],
        ], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subMinutes(35)]);
        $tambahLayanan($visitBayarBayu, 25000);
        $buatBayar($visitBayarBayu, 25000, 6500, 'belum_bayar');

        // Selesai (lengkap dengan pembayaran lunas)
        $selesaiHariIni = [
            ['pasien' => 'lina', 'jam' => '08:00', 'keluhan' => 'Demam, batuk, pilek.', 'dx' => 'J06.9', 'soap' => ['Demam dan batuk pilek sejak 2 hari.', 'Faring hiperemis, paru vesikuler.', 'ISPA non-pneumonia.', 'Istirahat, hidrasi, terapi simtomatik.'], 'obat' => [['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 bila demam'], ['kode' => 'OBT-009', 'jumlah' => 10, 'dosis' => '30 mg', 'aturan' => '3×1 sesudah makan']], 'metode' => 'tunai'],
            ['pasien' => 'tono', 'jam' => '08:05', 'keluhan' => 'Kontrol hipertensi.', 'dx' => 'I10', 'soap' => ['Kontrol rutin hipertensi, tidak ada keluhan.', 'TD 150/95, tidak ada edema.', 'Hipertensi esensial.', 'Lanjut Amlodipine, diet rendah garam.'], 'obat' => [['kode' => 'OBT-012', 'jumlah' => 30, 'dosis' => '5 mg', 'aturan' => '1×1 pagi']], 'metode' => 'qris'],
            ['pasien' => 'rina', 'jam' => '08:15', 'keluhan' => 'Diare 2 hari.', 'dx' => 'A09', 'soap' => ['Diare cair 5 kali sejak 2 hari, mual.', 'Turgor baik, abdomen supel.', 'Diare akut tanpa dehidrasi.', 'Oralit, zinc, hidrasi adekuat.'], 'obat' => [['kode' => 'OBT-004', 'jumlah' => 6, 'dosis' => '1 sachet', 'aturan' => 'tiap diare'], ['kode' => 'OBT-005', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '1×1 sesudah makan']], 'metode' => 'tunai'],
        ];
        foreach ($selesaiHariIni as $row) {
            $visit = $buatKunjungan($doctorAyu, $poliUmum, $pasien[$row['pasien']], $hariIni, $row['jam'], 'selesai', ['keluhan_awal' => $row['keluhan']]);
            $mr = $buatRekam($visit, [
                'subjective' => $row['soap'][0], 'objective' => $row['soap'][1], 'assessment' => $row['soap'][2], 'plan' => $row['soap'][3],
                'tekanan_darah' => '120/80', 'suhu' => 37.2, 'nadi' => 84, 'napas' => 18, 'berat_badan' => 62, 'tinggi_badan' => 165, 'diinput_via_suara' => $row['pasien'] === 'lina',
            ], [['kode' => $row['dx']]]);
            $resep = $buatResep($visit, $doctorAyu, 'selesai', $row['obat'], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subHours(2)]);
            $totalObat = $resep->items()->sum('harga');
            $tambahLayanan($visit, 25000);
            $buatBayar($visit, 25000, (float) $totalObat, 'lunas', $row['metode']);
        }

        // Batal
        $v = $buatKunjungan($doctorAyu, $poliUmum, $pasien['joko'], $hariIni, '09:35', 'batal', ['keluhan_awal' => 'Kontrol gula darah.', 'sumber' => 'walk_in']);
        // no batal karena dibatalkan setelah antre; antrean history tetap

        // ================= POLI GIGI (drg. Beni) =================
        $v = $buatKunjungan($doctorBeni, $poliGigi, $pasien['yusuf'], $hariIni, '09:10', 'menunggu', ['keluhan_awal' => 'Gigi geraham belakang nyeri berdenyut.']);
        $tambahLayanan($v, 35000);
        $v = $buatKunjungan($doctorBeni, $poliGigi, $pasien['kartika'], $hariIni, '09:40', 'menunggu', ['keluhan_awal' => 'Gusi bengkak dan berdarah saat menyikat gigi.']);
        $tambahLayanan($v, 35000);
        $v = $buatKunjungan($doctorBeni, $poliGigi, $pasien['fikri'], $hariIni, '08:30', 'selesai', ['keluhan_awal' => 'Gigi berlubang, ngilu saat minum dingin.']);
        $buatRekam($v, [
            'subjective' => 'Gigi geraham bawah ngilu saat minum dingin, berlubang.',
            'objective' => 'Karies profunda pada gigi 36, tidak ada abses.',
            'assessment' => 'Karies gigi.',
            'plan' => 'Penambalan gigi, kontrol 1 minggu.',
            'tekanan_darah' => '120/80', 'suhu' => 36.7, 'nadi' => 76, 'napas' => 16, 'berat_badan' => 74, 'tinggi_badan' => 175,
        ], [['kode' => 'K02.9']]);
        $resep = $buatResep($v, $doctorBeni, 'selesai', [['kode' => 'OBT-007', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 sesudah makan']], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subHours(2)]);
        $tambahLayanan($v, 35000);
        $buatBayar($v, 35000, (float) $resep->items()->sum('harga'), 'lunas', 'tunai');

        // ================= POLI ANAK (dr. Citra) =================
        $v = $buatKunjungan($doctorCitra, $poliAnak, $pasien['aisyah'], $hariIni, '09:20', 'menunggu', ['keluhan_awal' => 'Demam dan batuk pilek 2 hari.']);
        $tambahLayanan($v, 40000);
        $v = $buatKunjungan($doctorCitra, $poliAnak, $pasien['raka'], $hariIni, '09:05', 'diperiksa', ['keluhan_awal' => 'Diare cair 1 hari, mual.']);
        $tambahLayanan($v, 40000);
        $v = $buatKunjungan($doctorCitra, $poliAnak, $pasien['nadia'], $hariIni, '08:35', 'selesai', ['keluhan_awal' => 'Batuk pilek dan demam ringan.']);
        $buatRekam($v, [
            'subjective' => 'Batuk pilek dan demam ringan sejak kemarin.',
            'objective' => 'Faring hiperemis ringan, paru vesikuler.',
            'assessment' => 'ISPA ringan.',
            'plan' => 'Ibuprofen sirup sesuai dosis, oralit, kontrol bila demam menetap.',
            'tekanan_darah' => '100/65', 'suhu' => 37.6, 'nadi' => 92, 'napas' => 20, 'berat_badan' => 24, 'tinggi_badan' => 128,
        ], [['kode' => 'J06.9']]);
        $resep = $buatResep($v, $doctorCitra, 'selesai', [['kode' => 'OBT-014', 'jumlah' => 1, 'dosis' => '5 ml', 'aturan' => '3×1 sesudah makan']], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subHours(2)]);
        $tambahLayanan($v, 40000);
        $buatBayar($v, 40000, (float) $resep->items()->sum('harga'), 'lunas', 'transfer');

        // ================= BOOKING online (hari ini & mendatang) =================
        $besok = today()->addDay()->toDateString();
        $lusa = today()->addDays(2)->toDateString();
        $buatKunjungan($doctorAyu, $poliUmum, $pasien['siti'], $hariIni, '13:00', 'booking', ['keluhan_awal' => 'Kontrol demam setelah obat habis.']);
        $buatKunjungan($doctorAyu, $poliUmum, $pasien['budi'], $hariIni, '13:30', 'booking', ['keluhan_awal' => 'Konsultasi nyeri kepala berulang.']);
        $buatKunjungan($doctorBeni, $poliGigi, $pasien['dewi'], $besok, '10:00', 'booking', ['keluhan_awal' => 'Pembersihan karang gigi.']);
        $buatKunjungan($doctorAyu, $poliUmum, $pasien['agus'], $besok, '10:30', 'booking', ['keluhan_awal' => 'Kontrol tekanan darah.']);
        $buatKunjungan($doctorCitra, $poliAnak, $pasien['aisyah'], $lusa, '09:30', 'booking', ['keluhan_awal' => 'Kontrol batuk pilek.']);

        // Data untuk akun pasien asli (Rizky): booking + pembatalan pending + riwayat + resep + tagihan
        if ($rizky) {
            $bookingRizky = $buatKunjungan($doctorAyu, $poliUmum, $rizky, $hariIni, '11:30', 'booking', ['keluhan_awal' => 'Konsultasi keluhan ringan.']);
            $bookingBatal = $buatKunjungan($doctorAyu, $poliUmum, $rizky, $besok, '09:00', 'booking', ['keluhan_awal' => 'Kontrol hasil pemeriksaan.']);
            PembatalanJanji::updateOrCreate(
                ['visit_id' => $bookingBatal->id],
                [
                    'patient_id' => $rizky->id,
                    'user_id' => $userRizky->id,
                    'alasan' => 'Ada kegiatan keluarga mendadak.',
                    'status' => 'menunggu',
                ]
            );
            // Riwayat selesai kemarin
            $visitLama = $buatKunjungan($doctorAyu, $poliUmum, $rizky, today()->subDay()->toDateString(), '09:00', 'selesai', ['keluhan_awal' => 'Demam dan batuk ringan.']);
            $buatRekam($visitLama, [
                'subjective' => 'Demam ringan dan batuk sejak 2 hari.', 'objective' => 'Faring hiperemis ringan, paru vesikuler.',
                'assessment' => 'ISPA ringan.', 'plan' => 'Istirahat, hidrasi, vitamin C.',
                'tekanan_darah' => '120/78', 'suhu' => 37.2, 'nadi' => 80, 'napas' => 16, 'berat_badan' => 60, 'tinggi_badan' => 170,
            ], [['kode' => 'J06.9']]);
            $resepLama = $buatResep($visitLama, $doctorAyu, 'selesai', [
                ['kode' => 'OBT-001', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '3×1 bila demam'],
                ['kode' => 'OBT-005', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '1×1 sesudah makan'],
            ], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subDay()->setTime(10, 0)]);
            $tambahLayanan($visitLama, 25000);
            $buatBayar($visitLama, 25000, (float) $resepLama->items()->sum('harga'), 'lunas', 'qris');

            // Booking hari ini bisa muncul di banner dashboard pasien
            $this->command?->info('Booking Rizky: #'.$bookingRizky->id.' hari ini 11:30');
        }

        // ================= Riwayat rekam medis beberapa hari terakhir (dr. Ayu) =================
        $lalu = [
            ['pasien' => 'budi', 'hari' => 2, 'jam' => '09:00', 'dx' => 'J06.9', 'soap' => ['Batuk pilek 3 hari.', 'Faring hiperemis, paru vesikuler.', 'ISPA.', 'Vitamin C dan istirahat.'], 'obat' => [['kode' => 'OBT-005', 'jumlah' => 10, 'dosis' => '500 mg', 'aturan' => '1×1']]],
            ['pasien' => 'dewi', 'hari' => 3, 'jam' => '10:00', 'dx' => 'K30', 'soap' => ['Nyeri ulu hati.', 'Nyeri tekan epigastrium.', 'Dispepsia.', 'Antasida dan diet.'], 'obat' => [['kode' => 'OBT-003', 'jumlah' => 10, 'dosis' => '1 tablet', 'aturan' => '3×1 sebelum makan']]],
            ['pasien' => 'rudi', 'hari' => 4, 'jam' => '09:30', 'dx' => 'M54.5', 'soap' => ['Nyeri punggung bawah.', 'Spasme otot paraservikal.', 'Low back pain mekanik.', 'Analgesik dan fisioterapi ringan.'], 'obat' => [['kode' => 'OBT-008', 'jumlah' => 10, 'dosis' => '400 mg', 'aturan' => '3×1 sesudah makan']]],
            ['pasien' => 'agus', 'hari' => 5, 'jam' => '08:30', 'dx' => 'I10', 'soap' => ['Kontrol rutin.', 'TD 145/90.', 'Hipertensi esensial.', 'Lanjut Amlodipine.'], 'obat' => [['kode' => 'OBT-012', 'jumlah' => 30, 'dosis' => '5 mg', 'aturan' => '1×1 pagi']]],
            ['pasien' => 'ani', 'hari' => 6, 'jam' => '09:15', 'dx' => 'E11', 'soap' => ['Kontrol gula darah.', 'GDS 180 mg/dL.', 'Diabetes melitus tipe 2.', 'Lanjut Metformin dan diit.'], 'obat' => [['kode' => 'OBT-011', 'jumlah' => 30, 'dosis' => '500 mg', 'aturan' => '2×1 sesudah makan']]],
        ];
        foreach ($lalu as $row) {
            $tanggal = today()->subDays($row['hari'])->toDateString();
            $visit = $buatKunjungan($doctorAyu, $poliUmum, $pasien[$row['pasien']], $tanggal, $row['jam'], 'selesai', ['keluhan_awal' => $row['soap'][0], 'no_antrian' => 1]);
            $mr = $buatRekam($visit, [
                'subjective' => $row['soap'][0], 'objective' => $row['soap'][1], 'assessment' => $row['soap'][2], 'plan' => $row['soap'][3],
                'tekanan_darah' => '125/80', 'suhu' => 36.8, 'nadi' => 80, 'napas' => 18, 'berat_badan' => 63, 'tinggi_badan' => 167,
            ], [['kode' => $row['dx']]]);
            $resep = $buatResep($visit, $doctorAyu, 'selesai', $row['obat'], ['apoteker_id' => $apoteker->id, 'diserahkan_at' => now()->subDays($row['hari'])->setTime(10, 30)]);
            $tambahLayanan($visit, 25000);
            $buatBayar($visit, 25000, (float) $resep->items()->sum('harga'), 'lunas', 'tunai');
        }

        // ================= Scan QR log, triase, chat, speech, pembatalan =================
        $logScan = function (Patient $p, User $u, string $konteks, $waktu) {
            $log = QrScanLog::firstOrCreate(
                ['patient_id' => $p->id, 'konteks' => $konteks, 'scanned_by' => $u->id],
                []
            );
            $log->created_at = $waktu;
            $log->save();

            return $log;
        };

        foreach (['siti', 'budi', 'dewi', 'ani', 'maya', 'putri', 'lina'] as $i => $key) {
            $logScan($pasien[$key], $petugas, 'checkin', now()->subMinutes(20 + $i * 12));
        }
        $logScan($pasien['ani'], $dokterAyu, 'pemeriksaan', now()->subMinutes(10));
        $logScan($pasien['eko'], $apoteker, 'farmasi', now()->setTime(8, 55));
        $logScan($pasien['dian'], $apoteker, 'farmasi', now()->setTime(9, 5));
        $logScan($pasien['maya'], $apoteker, 'farmasi', now()->setTime(9, 20));

        // Triase chatbot untuk kunjungan Ani + chat pasien demo
        if ($visitDiperiksaAni) {
            $conv = ChatConversation::firstOrCreate(
                ['user_id' => null, 'patient_id' => $pasien['ani']->id, 'mode' => 'teks'],
                ['started_at' => now()->subMinutes(30)]
            );
            if ($conv->messages()->count() === 0) {
                ChatMessage::create(['conversation_id' => $conv->id, 'pengirim' => 'pengguna', 'isi' => 'Halo, saya demam 2 hari dan batuk berdahak, nyeri saat menelan.', 'tipe_input' => 'teks', 'intent' => 'triase', 'created_at' => now()->subMinutes(30)]);
                ChatMessage::create(['conversation_id' => $conv->id, 'pengirim' => 'bot', 'isi' => 'Terima kasih. Gejala Anda mengarah ke infeksi saluran napas atas. Silakan periksa ke Poli Umum. Ini bukan pengganti pemeriksaan dokter.', 'tipe_input' => 'teks', 'intent' => 'triase', 'created_at' => now()->subMinutes(29)]);
            }
            TriageResult::updateOrCreate(
                ['visit_id' => $visitDiperiksaAni->id],
                ['conversation_id' => $conv->id, 'ringkasan_keluhan' => 'Demam 2 hari, batuk berdahak, nyeri menelan. Mengarah ke ISPA tanpa tanda bahaya.', 'poli_disarankan' => $poliUmum->id, 'tingkat_urgensi' => 'rendah']
            );
        }

        if ($userSiti) {
            $convSiti = ChatConversation::firstOrCreate(
                ['user_id' => $userSiti->id, 'patient_id' => $pasien['siti']->id, 'mode' => 'teks'],
                ['started_at' => now()->subHour()]
            );
            if ($convSiti->messages()->count() === 0) {
                ChatMessage::create(['conversation_id' => $convSiti->id, 'pengirim' => 'pengguna', 'isi' => 'Kak, klinik buka jam berapa saja?', 'tipe_input' => 'teks', 'intent' => 'faq', 'created_at' => now()->subHour()]);
                ChatMessage::create(['conversation_id' => $convSiti->id, 'pengirim' => 'bot', 'isi' => 'Klinik buka Senin–Jumat pukul 08.00–16.00 dan Sabtu pukul 08.00–12.00. Pendaftaran online bisa dilakukan kapan saja.', 'tipe_input' => 'teks', 'intent' => 'faq', 'created_at' => now()->subHour()->addMinute()]);
            }
        }
        if ($userRizky) {
            $convRizky = ChatConversation::firstOrCreate(
                ['user_id' => $userRizky->id, 'patient_id' => $rizky?->id, 'mode' => 'suara'],
                ['started_at' => now()->subHours(2)]
            );
            if ($convRizky->messages()->count() === 0) {
                ChatMessage::create(['conversation_id' => $convRizky->id, 'pengirim' => 'pengguna', 'isi' => 'Saya merasa pusing dan demam ringan sejak kemarin.', 'tipe_input' => 'suara', 'intent' => 'triase', 'created_at' => now()->subHours(2)]);
                ChatMessage::create(['conversation_id' => $convRizky->id, 'pengirim' => 'bot', 'isi' => 'Keluhan Anda bisa ditangani di Poli Umum. Silakan daftar janji temu atau datang langsung. Informasi ini bukan diagnosis dan bukan pengganti dokter.', 'tipe_input' => 'teks', 'intent' => 'triase', 'dibacakan_tts' => true, 'created_at' => now()->subHours(2)->addMinute()]);
            }
        }

        // Speech logs (fitur AI Speech)
        $mrSiti = MedicalRecord::where('visit_id', $visitFarmasiMaya->id)->first();
        if ($mrSiti) {
            SpeechLog::firstOrCreate(
                ['user_id' => $dokterAyu->id, 'konteks' => 'soap', 'tipe' => 'stt', 'medical_record_id' => $mrSiti->id],
                ['teks' => 'Demam 3 hari, batuk berdahak, pilek. Faring hiperemis, paru vesikuler.', 'durasi_detik' => 14, 'created_at' => now()->subMinutes(40)]
            );
        }
        SpeechLog::firstOrCreate(
            ['user_id' => $dokterAyu->id, 'konteks' => 'antrean', 'tipe' => 'tts', 'teks' => 'Nomor antrean A-013, atas nama Ani Lestari, silakan menuju Poli Umum.'],
            ['durasi_detik' => 8, 'created_at' => now()->subMinutes(12)]
        );

        // Pembatalan janji disetujui untuk Siti (riwayat pembatalan pasien demo)
        $visitSitiBatal = $buatKunjungan($doctorAyu, $poliUmum, $pasien['siti'], $lusa, '11:00', 'booking', ['keluhan_awal' => 'Kontrol ulang.', 'no_antrian' => 18]);
        PembatalanJanji::updateOrCreate(
            ['visit_id' => $visitSitiBatal->id],
            [
                'patient_id' => $pasien['siti']->id,
                'user_id' => $userSiti->id,
                'alasan' => 'Sudah membaik, tidak jadi kontrol.',
                'status' => 'disetujui',
                'catatan_petugas' => 'Disetujui, jadwal dibatalkan.',
                'diproses_oleh' => $petugas->id,
                'diproses_at' => now()->subMinutes(20),
            ]
        );

        // Pengetahuan chatbot tambahan
        $kb = [
            ['kategori' => 'Umum', 'pertanyaan' => 'Jam berapa klinik buka?', 'jawaban' => 'Klinik buka Senin–Jumat pukul 08.00–16.00 dan Sabtu pukul 08.00–12.00.'],
            ['kategori' => 'Pendaftaran', 'pertanyaan' => 'Bagaimana cara daftar pasien baru?', 'jawaban' => 'Pasien baru wajib datang ke klinik untuk verifikasi KTP. Setelah data diri terverifikasi, Anda bisa booking online melalui akun pasien.'],
            ['kategori' => 'Farmasi', 'pertanyaan' => 'Kapan obat bisa diambil?', 'jawaban' => 'Obat bisa diambil di farmasi setelah resep selesai disiapkan. Tunjukkan kartu QR pasien saat pengambilan.'],
            ['kategori' => 'Umum', 'pertanyaan' => 'Apakah chatbot ini menggantikan dokter?', 'jawaban' => 'Tidak. Chatbot hanya membantu informasi dan triase awal. Keputusan medis tetap di tangan dokter.'],
        ];
        foreach ($kb as $row) {
            ChatbotKnowledge::updateOrCreate(
                ['pertanyaan' => $row['pertanyaan']],
                $row + ['is_active' => true, 'updated_by' => $admin->id]
            );
        }

        // Aktivitas tambahan
        if (class_exists(ActivityLog::class)) {
            $catat = ActivityLog::class;
            if (method_exists($catat, 'catat')) {
                $catat::catat('seeder_demo', 'Data demo semua role diisi (kunjungan, rekam medis, resep, pembayaran, stok obat).', $admin);
            }
        }

        $this->command?->info('Selesai: data demo semua role siap.');
    }
}
