<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Poli;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AntreanController extends Controller
{
    /**
     * Tampilkan daftar antrean hari ini dan daftar booking online (Tugas 4).
     */
    public function index(Request $request): View
    {
        if ($request->user()->punyaRole('admin')) {
            return $this->indexAdmin($request);
        }

        $tanggal = $request->input('tanggal', today()->toDateString());
        $poliId = $request->input('poli_id');
        $status = $request->input('status', 'aktif');
        $q = trim($request->input('q', ''));

        // Query antrean
        $antreanQuery = Visit::with(['patient', 'poli', 'doctor.user'])
            ->whereDate('tgl_kunjungan', $tanggal);

        if ($poliId) {
            $antreanQuery->where('poli_id', $poliId);
        }

        if ($status === 'aktif') {
            $antreanQuery->whereIn('status', ['menunggu', 'diperiksa', 'farmasi', 'pembayaran']);
        } elseif ($status !== 'semua' && in_array($status, Visit::STATUS)) {
            $antreanQuery->where('status', $status);
        }

        if ($q !== '') {
            $antreanQuery->where(function ($query) use ($q) {
                if (is_numeric($q)) {
                    $query->where('no_antrian', (int) $q);
                }
                $query->orWhereHas('patient', function ($pQuery) use ($q) {
                    $pQuery->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            });
        }

        // Urutkan status aktif terlebih dahulu, baru nomor antrean
        $antreans = $antreanQuery
            ->orderByRaw("CASE status WHEN 'diperiksa' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'farmasi' THEN 3 WHEN 'pembayaran' THEN 4 WHEN 'selesai' THEN 5 WHEN 'batal' THEN 6 WHEN 'booking' THEN 7 ELSE 8 END")
            ->orderBy('no_antrian', 'asc')
            ->paginate(20)
            ->withQueryString();

        // Statistik ringkas hari ini
        $baseStatQuery = Visit::whereDate('tgl_kunjungan', $tanggal);
        if ($poliId) {
            $baseStatQuery->where('poli_id', $poliId);
        }

        $stats = [
            'total' => (clone $baseStatQuery)->where('status', '!=', 'booking')->count(),
            'menunggu' => (clone $baseStatQuery)->where('status', 'menunggu')->count(),
            'diperiksa' => (clone $baseStatQuery)->where('status', 'diperiksa')->count(),
            'selesai' => (clone $baseStatQuery)->where('status', 'selesai')->count(),
            'batal' => (clone $baseStatQuery)->where('status', 'batal')->count(),
            'booking_pending' => Visit::where('status', 'booking')->whereDate('tgl_kunjungan', '>=', today())->count(),
        ];

        // Daftar booking online yang menunggu konfirmasi (status booking)
        $bookingQuery = Visit::with(['patient', 'poli', 'doctor.user'])
            ->where('status', 'booking')
            ->whereDate('tgl_kunjungan', '>=', today())
            ->orderBy('tgl_kunjungan', 'asc')
            ->orderBy('jam', 'asc');

        if ($poliId) {
            $bookingQuery->where('poli_id', $poliId);
        }

        $bookingList = $bookingQuery->limit(20)->get();

        $polis = Poli::where('is_active', true)->orderBy('nama')->get();

        return view('petugas.antrean.index', [
            'antreans' => $antreans,
            'stats' => $stats,
            'bookingList' => $bookingList,
            'polis' => $polis,
            'filterTanggal' => $tanggal,
            'filterPoliId' => $poliId,
            'filterStatus' => $status,
            'searchQuery' => $q,
        ]);
    }

    /**
     * Halaman Antrean untuk admin (desain Figma 04 · Antrean): 5 kartu statistik,
     * tab Semua / Perlu verifikasi / Booking online, filter, dan modal verifikasi/tolak.
     */
    private function indexAdmin(Request $request): View
    {
        $tab = (string) $request->input('tab', 'semua');
        if (! in_array($tab, ['semua', 'perlu_verifikasi', 'booking'], true)) {
            $tab = 'semua';
        }

        $poliId = $request->input('poli_id');
        $status = (string) $request->input('status', 'semua');
        if ($status !== 'semua' && ! in_array($status, Visit::STATUS, true)) {
            $status = 'semua';
        }
        $q = trim((string) $request->input('q', ''));
        $hariIni = today()->toDateString();

        $base = Visit::query()->whereDate('tgl_kunjungan', $hariIni);
        $kunjungan = (clone $base)->whereNotIn('status', ['booking', 'batal']);
        $perluVerifikasi = (clone $kunjungan)->whereHas('patient', fn ($p) => $p->where('verification_status', 'belum'));

        $stats = [
            'total' => (clone $kunjungan)->count(),
            'perlu_verifikasi' => (clone $perluVerifikasi)->count(),
            'menunggu' => (clone $kunjungan)->where('status', 'menunggu')
                ->whereHas('patient', fn ($p) => $p->where('verification_status', 'terverifikasi'))->count(),
            'diperiksa' => (clone $kunjungan)->where('status', 'diperiksa')->count(),
            'selesai' => (clone $kunjungan)->where('status', 'selesai')->count(),
            'booking' => (clone $base)->where('status', 'booking')->count(),
        ];

        $query = Visit::with(['patient', 'poli', 'doctor.user'])->whereDate('tgl_kunjungan', $hariIni);

        if ($tab === 'booking') {
            $query->where('status', 'booking');
        } elseif ($tab === 'perlu_verifikasi') {
            $query->whereNotIn('status', ['booking', 'batal'])
                ->whereHas('patient', fn ($p) => $p->where('verification_status', 'belum'));
        } else {
            $query->where('status', '!=', 'batal');
        }

        if ($poliId) {
            $query->where('poli_id', $poliId);
        }

        if ($status !== 'semua') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                if (is_numeric($q)) {
                    $sub->where('no_antrian', (int) $q);
                }
                $sub->orWhereHas('patient', function ($p) use ($q) {
                    $p->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_wa', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            });
        }

        $antreans = $query
            ->orderByRaw("CASE status WHEN 'diperiksa' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'farmasi' THEN 3 WHEN 'pembayaran' THEN 4 WHEN 'selesai' THEN 5 WHEN 'booking' THEN 6 ELSE 7 END")
            ->orderBy('no_antrian')
            ->paginate(6)
            ->withQueryString();

        return view('admin.antrean', [
            'tab' => $tab,
            'stats' => $stats,
            'antreans' => $antreans,
            'polis' => Poli::where('is_active', true)->orderBy('nama')->get(),
            'filterPoliId' => $poliId,
            'filterStatus' => $status,
            'searchQuery' => $q,
        ]);
    }

    /** Konfirmasi booking online: kalender mingguan + daftar booking yang menunggu konfirmasi. */
    public function booking(Request $request): View
    {
        $mingguInput = (string) $request->input('minggu', '');
        $senin = today()->startOfWeek(Carbon::MONDAY);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $mingguInput, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $senin = Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfWeek(Carbon::MONDAY);
        }

        $sampai = $senin->copy()->addDays(6);

        $polis = Poli::query()->where('is_active', true)->orderBy('nama')->get();
        $poliId = (int) $request->input('poli_id');
        if (! $polis->contains('id', $poliId)) {
            $poliId = null;
        }

        $booking = Visit::query()
            ->with(['patient', 'poli', 'doctor.user'])
            ->where('status', 'booking')
            ->whereDate('tgl_kunjungan', '>=', $senin->toDateString())
            ->whereDate('tgl_kunjungan', '<=', $sampai->toDateString())
            ->when($poliId, fn ($query) => $query->where('poli_id', $poliId))
            ->orderBy('tgl_kunjungan')
            ->orderBy('jam')
            ->get();

        $hari = collect(range(0, 6))->map(fn ($i) => $senin->copy()->addDays($i));

        return view('petugas.booking', [
            'senin' => $senin,
            'hari' => $hari,
            'booking' => $booking,
            'polis' => $polis,
            'poliId' => $poliId,
            'tampilan' => $request->input('tampilan') === 'daftar' ? 'daftar' : 'kalender',
        ]);
    }

    /** Halaman panggil antrean dengan suara (TTS): sedang dipanggil + antrean siap dipanggil. */
    public function panggilForm(): View
    {
        $log = ActivityLog::query()
            ->where('aksi', 'panggil_antrean')
            ->whereDate('created_at', today())
            ->latest('id')
            ->first();

        $sedang = $log && $log->subjek_id
            ? Visit::with(['patient', 'poli', 'doctor.user'])->find($log->subjek_id)
            : null;

        $siap = Visit::query()
            ->with(['patient', 'poli', 'doctor.user'])
            ->whereDate('tgl_kunjungan', today())
            ->where('status', 'menunggu')
            ->orderBy('poli_id')
            ->orderBy('no_antrian')
            ->limit(12)
            ->get();

        return view('petugas.panggil', [
            'sedang' => $sedang,
            'siap' => $siap,
        ]);
    }

    /**
     * Panggil nomor antrean pasien (suara panggilan & audit log).
     */
    public function panggil(Request $request, Visit $visit): JsonResponse|RedirectResponse
    {
        $pasien = $visit->patient;
        $poli = $visit->poli;

        $pesanSuara = sprintf(
            'Nomor antrean %s, atas nama %s, silakan menuju %s.',
            $visit->no_antrian ?? '-',
            $pasien->nama_lengkap,
            $poli ? $poli->nama : 'ruang pemeriksaan'
        );

        ActivityLog::catat(
            'panggil_antrean',
            "Petugas memanggil antrean #{$visit->no_antrian} ({$pasien->nama_lengkap}) menuju {$poli?->nama}",
            $visit
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Antrean #{$visit->no_antrian} dipanggil.",
                'teks_suara' => $pesanSuara,
            ]);
        }

        return back()
            ->with('sukses', "Memanggil antrean #{$visit->no_antrian} ({$pasien->nama_lengkap}).")
            ->with('panggilan_suara', $pesanSuara);
    }

    /**
     * Batalkan antrean pasien dengan alasan wajib.
     */
    public function batal(Request $request, Visit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $alasan = trim((string) ($validated['alasan'] ?? '')) ?: 'tidak disebutkan';

        if ($visit->status === 'batal') {
            return back()->with('peringatan', 'Antrean ini sudah dibatalkan sebelumnya.');
        }

        $statusLama = $visit->status;
        $visit->update(['status' => 'batal']);

        ActivityLog::catat(
            'batal_antrean',
            "Petugas membatalkan kunjungan #{$visit->no_antrian} ({$visit->patient->nama_lengkap}) status awal: {$statusLama}. Alasan: {$alasan}",
            $visit
        );

        return back()->with('sukses', "Antrean #{$visit->no_antrian} ({$visit->patient->nama_lengkap}) berhasil dibatalkan.");
    }

    /**
     * Verifikasi kehadiran booking online dan terbitkan nomor antrean saat pasien tiba di klinik.
     */
    public function konfirmasiBooking(Request $request, Visit $visit): RedirectResponse
    {
        if ($visit->status !== 'booking') {
            return back()->with('peringatan', 'Hanya janji temu berstatus booking yang dapat dikonfirmasi kehadirannya.');
        }

        DB::transaction(function () use ($request, $visit) {
            // Jaring pengaman: booking hanya untuk data diri terverifikasi, tapi kalau ada
            // baris lama yang belum punya nomor rekam medis, terbitkan di sini.
            $visit->patient->pastikanNomorRekamMedis();

            // Hitung nomor antrean di poli & dokter bersangkutan untuk tanggal kunjungan
            $noAntrean = ((int) Visit::where('poli_id', $visit->poli_id)
                ->where('doctor_id', $visit->doctor_id)
                ->whereDate('tgl_kunjungan', $visit->tgl_kunjungan)
                ->max('no_antrian')) + 1;

            $visit->update([
                'status' => 'menunggu',
                'no_antrian' => $noAntrean,
                'checkin_metode' => 'manual',
                'checkin_at' => now(),
                'checkin_by' => $request->user()->id,
            ]);

            ActivityLog::catat(
                'verifikasi_kedatangan_booking',
                "Petugas memverifikasi kedatangan pasien booking {$visit->patient->nama_lengkap} (Check-in antrean #{$noAntrean})",
                $visit
            );
        });

        return back()->with('sukses', "Kedatangan pasien {$visit->patient->nama_lengkap} berhasil diverifikasi. Nomor antrean: #{$visit->no_antrian}.");
    }
}

