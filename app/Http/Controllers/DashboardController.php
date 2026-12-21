<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Halaman utama setelah login; isinya menyesuaikan role. */
    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $pasien = $user->punyaRole('pasien') ? $user->profilAktif() : null;

        return view("dashboard.{$user->role}", [
            'user' => $user,
            'statistik' => $user->punyaRole('admin') ? $this->statistikAdmin() : [],
            'analitik' => $user->punyaRole('admin') ? $this->analitikAdmin(request()->query('bulan', '')) : null,
            // Multi-profile: dashboard menampilkan data diri yang sedang dipakai akun ini.
            'pasien' => $pasien,
            'peringatan' => $user->punyaRole('pasien') ? $this->peringatanPasien($pasien) : null,
            'dokterData' => $user->punyaRole('dokter') ? $this->ringkasanDokter($user) : null,
            'petugasData' => $user->punyaRole('petugas') ? $this->ringkasanPetugas() : null,
            'apotekerData' => $user->punyaRole('apoteker') ? $this->ringkasanApoteker() : null,
            'ringkasan' => $user->punyaRole('pasien') ? $this->ringkasanPasien($user) : null,
        ]);
    }

    /**
     * Peringatan janji temu terdekat untuk dashboard pasien: data diri aktif, status masih
     * booking/menunggu, dan waktunya hari ini atau tinggal ≤ 24 jam.
     *
     * @return array{visit: Visit, lewat: bool, sisa_teks: string, tanggal_teks: string, tombol: string, tautan: string}|null
     */
    private function peringatanPasien(?Patient $pasien): ?array
    {
        if (! $pasien) {
            return null;
        }

        $batas = now()->addHours(24);

        $daftar = Visit::query()
            ->where('patient_id', $pasien->id)
            ->whereIn('status', ['booking', 'menunggu'])
            ->whereDate('tgl_kunjungan', '>=', today())
            ->whereDate('tgl_kunjungan', '<=', today()->addDay())
            ->with(['doctor.user', 'poli'])
            ->orderBy('tgl_kunjungan')
            ->orderBy('jam')
            ->get();

        foreach ($daftar as $visit) {
            $waktu = Carbon::parse($visit->tgl_kunjungan->toDateString().' '.$visit->jam);

            if (! $waktu->isToday() && $waktu->gt($batas)) {
                continue;
            }

            $detik = $waktu->getTimestamp() - now()->getTimestamp();
            $lewat = $detik < 0;
            $menit = max(0, (int) floor($detik / 60));

            return [
                'visit' => $visit,
                'lewat' => $lewat,
                'sisa_teks' => $lewat
                    ? 'sudah lewat'
                    : ($menit < 60 ? "dalam ± {$menit} menit" : 'dalam ± '.(int) ceil($menit / 60).' jam'),
                'tanggal_teks' => $waktu->isToday()
                    ? 'Hari ini'
                    : ($waktu->isTomorrow() ? 'Besok' : $waktu->locale('id')->translatedFormat('l, j F Y')),
                'tombol' => $waktu->isToday() && ! $lewat ? 'Lihat antrean' : 'Lihat janji saya',
                'tautan' => $waktu->isToday() && ! $lewat ? route('pasien.antrean') : route('pasien.janji.saya'),
            ];
        }

        return null;
    }

    /** Ringkasan dashboard pasien: hanya data diri milik akun ini. */
    private function ringkasanPasien(User $user): array
    {
        $kunjungan = Visit::query()->whereIn('patient_id', $user->patients()->pluck('id'));

        return [
            'janji' => (clone $kunjungan)
                ->whereIn('status', ['booking', 'menunggu'])
                ->whereDate('tgl_kunjungan', '>=', today())
                ->with(['doctor.user', 'poli', 'patient'])
                ->orderBy('tgl_kunjungan')
                ->orderBy('jam')
                ->limit(3)
                ->get(),
            'jumlahDataDiri' => $user->patients()->count(),
            'terverifikasi' => $user->patients()->where('verification_status', 'terverifikasi')->count(),
            'kunjungan' => (clone $kunjungan)->count(),
            'kunjunganBulanIni' => (clone $kunjungan)
                ->whereBetween('tgl_kunjungan', [today()->startOfMonth(), today()->endOfMonth()])
                ->count(),
            'terakhir' => (clone $kunjungan)->with(['poli', 'doctor.user', 'medicalRecord.diagnoses.disease'])->where('status', '!=', 'batal')
                ->latest('tgl_kunjungan')->first(),
        ];
    }

    /** Angka diambil langsung dari database, bukan dikira-kira. */
    private function statistikAdmin(): array
    {
        return [
            'Akun staf aktif' => User::query()->where('role', '!=', 'pasien')->where('is_active', true)->count(),
            'Dokter' => Doctor::query()->count(),
            'Poli' => Poli::query()->count(),
            'Pasien terdaftar' => Patient::query()->count(),
            'Kunjungan hari ini' => Visit::query()->whereDate('tgl_kunjungan', today())->count(),
        ];
    }

    /** Data grafik + rekap dashboard admin: kunjungan bulan yang dipilih + poli tersibuk. */
    private function analitikAdmin(string $bulan = ''): array
    {
        $periode = preg_match('/^\d{4}-\d{2}$/', $bulan)
            ? Carbon::createFromFormat('Y-m', $bulan)->startOfMonth()
            : today()->startOfMonth();

        $mulai = $periode->copy()->startOfMonth();
        $selesai = $periode->copy()->endOfMonth();
        $jumlahHari = (int) $selesai->format('j');

        $perHari = Visit::query()
            ->selectRaw('tgl_kunjungan, count(*) as total')
            ->whereDate('tgl_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('tgl_kunjungan', '<=', $selesai->toDateString())
            ->groupBy('tgl_kunjungan')
            ->pluck('total', 'tgl_kunjungan');

        $label = [];
        $nilai = [];
        for ($i = 1; $i <= $jumlahHari; $i++) {
            $tanggal = $mulai->copy()->day($i)->toDateString();
            $label[] = (string) $i;
            $nilai[] = (int) ($perHari[$tanggal] ?? 0);
        }

        $perPoli = Visit::query()
            ->selectRaw('poli_id, count(*) as total')
            ->whereDate('tgl_kunjungan', '>=', $mulai->toDateString())
            ->whereDate('tgl_kunjungan', '<=', $selesai->toDateString())
            ->groupBy('poli_id')
            ->orderByDesc('total')
            ->limit(5)
            ->with('poli')
            ->get();

        $total = array_sum($nilai);
        $maksHarian = max($nilai ?: [0]);
        $hariTersibuk = $maksHarian > 0 ? array_search($maksHarian, $nilai, true) + 1 : null;

        $opsiBulan = [];
        for ($i = 0; $i < 12; $i++) {
            $b = today()->startOfMonth()->subMonths($i);
            $opsiBulan[] = [
                'nilai' => $b->format('Y-m'),
                'label' => $b->locale('id')->translatedFormat('F Y'),
            ];
        }

        return [
            'bulanNilai' => $mulai->format('Y-m'),
            'bulanLabel' => $mulai->locale('id')->translatedFormat('F Y'),
            'opsiBulan' => $opsiBulan,
            'labelHari' => $label,
            'nilaiHari' => $nilai,
            'labelPoli' => $perPoli->map(fn ($v) => $v->poli?->nama ?? 'Tanpa poli')->all(),
            'nilaiPoli' => $perPoli->map(fn ($v) => (int) $v->total)->all(),
            'rekap' => [
                'total' => $total,
                'rata' => $jumlahHari > 0 ? round($total / $jumlahHari, 1) : 0,
                'tersibuk' => $hariTersibuk ? $mulai->copy()->day($hariTersibuk)->locale('id')->translatedFormat('d F Y') : null,
                'kunjunganTersibuk' => $maksHarian,
                'poliTersibuk' => $perPoli->first()?->poli?->nama,
                'kunjunganPoliTersibuk' => (int) ($perPoli->first()?->total ?? 0),
            ],
        ];
    }

    /** Ringkasan antrean hari ini khusus untuk dokter yang sedang login. */
    private function ringkasanDokter(User $user): ?array
    {
        $doctor = $user->doctor()->with('poli')->first();
        if (! $doctor) {
            return null;
        }

        $baseQuery = Visit::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('tgl_kunjungan', today())
            ->whereNotIn('status', ['booking', 'batal']);

        $berikutnya = Visit::query()
            ->with(['patient', 'poli'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('tgl_kunjungan', today())
            ->whereIn('status', ['diperiksa', 'menunggu'])
            ->orderByRaw("CASE status WHEN 'diperiksa' THEN 1 ELSE 2 END")
            ->orderBy('no_antrian')
            ->orderBy('jam')
            ->limit(5)
            ->get();

        return [
            'doctor' => $doctor,
            'stats' => [
                'total' => (clone $baseQuery)->count(),
                'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
                'diperiksa' => (clone $baseQuery)->where('status', 'diperiksa')->count(),
                'selesai' => (clone $baseQuery)->whereIn('status', ['farmasi', 'pembayaran', 'selesai'])->count(),
            ],
            'berikutnya' => $berikutnya,
        ];
    }

    /** Ringkasan operasional loket pendaftaran / kasir untuk hari ini. */
    private function ringkasanPetugas(): array
    {
        $antreanHariIni = Visit::query()->whereDate('tgl_kunjungan', today());

        return [
            'stats' => [
                'menunggu' => (clone $antreanHariIni)->where('status', 'menunggu')->count(),
                'diperiksa' => (clone $antreanHariIni)->where('status', 'diperiksa')->count(),
                'booking_pending' => Visit::query()
                    ->where('status', 'booking')
                    ->whereDate('tgl_kunjungan', '>=', today())
                    ->count(),
                'belum_verifikasi' => Patient::query()->where('verification_status', 'belum')->count(),
                'scan_hari_ini' => \App\Models\QrScanLog::query()->whereDate('created_at', today())->count(),
            ],
            'antrean' => Visit::query()
                ->with(['patient', 'poli', 'doctor.user'])
                ->whereDate('tgl_kunjungan', today())
                ->whereIn('status', ['menunggu', 'diperiksa', 'farmasi', 'pembayaran'])
                ->orderByRaw("CASE status WHEN 'menunggu' THEN 1 WHEN 'diperiksa' THEN 2 ELSE 3 END")
                ->orderBy('no_antrian')
                ->limit(7)
                ->get(),
            'perluVerifikasi' => Patient::query()
                ->where('verification_status', 'belum')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'booking' => Visit::query()
                ->with(['patient', 'poli', 'doctor.user'])
                ->where('status', 'booking')
                ->whereDate('tgl_kunjungan', '>=', today())
                ->orderBy('tgl_kunjungan')
                ->orderBy('jam')
                ->limit(5)
                ->get(),
        ];
    }

    /** Ringkasan dashboard apoteker: resep masuk dan resep yang masih aktif. */
    private function ringkasanApoteker(): array
    {
        $resepAktif = Prescription::query()
            ->with(['visit.patient', 'visit.poli', 'visit.doctor.user', 'items'])
            ->whereIn('status', Prescription::STATUS_AKTIF)
            ->dalamJendela()
            ->orderByRaw("case status when 'menunggu' then 0 else 1 end")
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $stats = Prescription::statistik();
        $stats['stok_menipis'] = \App\Models\Medicine::query()
            ->where('is_active', true)
            ->where('stok', '>', 0)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->count();

        return [
            'stats' => $stats,
            'resep' => $resepAktif,
        ];
    }
}
