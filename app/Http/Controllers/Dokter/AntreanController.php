<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AntreanController extends Controller
{
    /**
     * Daftar pasien / antrean dokter pada tanggal terpilih (default hari ini).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $doctor = $user->doctor()->with('poli')->first();

        $tanggalInput = (string) $request->input('tanggal', today()->toDateString());
        $tanggal = today()->toDateString();

        // checkdate menolak tanggal yang tidak ada di kalender (mis. 2026-02-30)
        // tanpa melempar exception seperti Carbon::parse pada input ngawur.
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggalInput, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $tanggal = $tanggalInput;
        }

        $status = (string) $request->input('status', 'aktif');
        $q = trim((string) $request->input('q', ''));

        if (! $doctor) {
            return view('dokter.antrean', [
                'doctor' => null,
                'kunjungan' => null,
                'stats' => ['total' => 0, 'menunggu' => 0, 'diperiksa' => 0, 'selesai' => 0],
                'filterTanggal' => $tanggal,
                'filterStatus' => $status,
                'searchQuery' => $q,
            ]);
        }

        $query = $this->bangunQueryAntrean($doctor, $tanggal, $status, $q);

        $kunjungan = $query
            ->orderByRaw("CASE status
                WHEN 'diperiksa' THEN 1
                WHEN 'menunggu' THEN 2
                WHEN 'farmasi' THEN 3
                WHEN 'pembayaran' THEN 4
                WHEN 'selesai' THEN 5
                ELSE 6
            END")
            ->orderBy('no_antrian')
            ->orderBy('jam')
            ->paginate(20)
            ->withQueryString();

        $baseStat = Visit::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('tgl_kunjungan', $tanggal)
            ->whereNotIn('status', ['booking', 'batal']);

        $stats = [
            'total' => (clone $baseStat)->count(),
            'menunggu' => (clone $baseStat)->where('status', 'menunggu')->count(),
            'diperiksa' => (clone $baseStat)->where('status', 'diperiksa')->count(),
            'selesai' => (clone $baseStat)->whereIn('status', ['farmasi', 'pembayaran', 'selesai'])->count(),
        ];

        return view('dokter.antrean', [
            'doctor' => $doctor,
            'kunjungan' => $kunjungan,
            'stats' => $stats,
            'filterTanggal' => $tanggal,
            'filterStatus' => $status,
            'searchQuery' => $q,
        ]);
    }

    /**
     * Mulai memeriksa pasien: ubah status kunjungan dari `menunggu` menjadi `diperiksa`.
     */
    public function mulai(Request $request, Visit $visit): RedirectResponse
    {
        $doctor = $request->user()->doctor;
        abort_if(! $doctor, 403, 'Profil dokter belum tertaut pada akun ini.');
        abort_unless((int) $visit->doctor_id === (int) $doctor->id, 403, 'Anda tidak berwenang memeriksa pasien dokter lain.');

        if ($visit->status === 'diperiksa') {
            return redirect()
                ->route('dokter.kunjungan.periksa', $visit)
                ->with('peringatan', 'Pasien ini sudah berstatus sedang diperiksa.');
        }

        if ($visit->status !== 'menunggu') {
            return back()->with('peringatan', 'Hanya pasien dengan status menunggu yang dapat dimulai pemeriksaannya.');
        }

        DB::transaction(function () use ($visit) {
            $visit->update(['status' => 'diperiksa']);

            ActivityLog::catat(
                'mulai_pemeriksaan',
                "Dokter memulai pemeriksaan kunjungan #{$visit->no_antrian} ({$visit->patient->nama_lengkap})",
                $visit,
            );
        });

        return redirect()
            ->route('dokter.kunjungan.periksa', $visit)
            ->with('sukses', "Pemeriksaan untuk {$visit->patient->nama_lengkap} (#{$visit->no_antrian}) dimulai.");
    }

    private function bangunQueryAntrean(Doctor $doctor, string $tanggal, string $status, string $q)
    {
        $query = Visit::query()
            ->with(['patient', 'poli', 'medicalRecord', 'prescription'])
            ->where('doctor_id', $doctor->id)
            ->whereDate('tgl_kunjungan', $tanggal);

        if ($status === 'aktif') {
            $query->whereIn('status', ['menunggu', 'diperiksa']);
        } elseif ($status === 'selesai_periksa') {
            $query->whereIn('status', ['farmasi', 'pembayaran', 'selesai']);
        } elseif ($status === 'semua') {
            $query->whereNotIn('status', ['booking', 'batal']);
        } elseif (in_array($status, ['menunggu', 'diperiksa'], true)) {
            $query->where('status', $status);
        } else {
            $query->whereIn('status', ['menunggu', 'diperiksa']);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                if (is_numeric($q)) {
                    $sub->where('no_antrian', (int) $q);
                }

                $sub->orWhereHas('patient', function ($pQuery) use ($q) {
                    $pQuery->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            });
        }

        return $query;
    }
}
