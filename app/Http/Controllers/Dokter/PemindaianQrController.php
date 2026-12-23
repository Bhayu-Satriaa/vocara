<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\QrScanLog;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Scan QR pasien oleh dokter untuk membuka rekam medis kunjungan hari ini.
 * Setiap scan dicatat di `qr_scan_logs` (konteks `pemeriksaan`) + `activity_logs`.
 */
class PemindaianQrController extends Controller
{
    public function form(): View
    {
        $scanTerakhir = QrScanLog::query()
            ->with('patient')
            ->where('konteks', 'pemeriksaan')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dokter.scan', [
            'scanTerakhir' => $scanTerakhir,
        ]);
    }

    public function cari(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['token' => ['required', 'string', 'max:64']],
            ['token.required' => 'Token QR wajib diisi — tempel isi QR pasien di sini.'],
        );

        $pasien = Patient::query()->where('qr_token', trim($data['token']))->first();

        if (! $pasien) {
            return back()
                ->withInput()
                ->with('peringatan', 'Token QR tidak dikenali. Pastikan yang discan adalah kartu QR pasien klinik ini.');
        }

        $dokter = auth()->user()->doctor;

        abort_if(! $dokter, 403, 'Akun ini belum tertaut ke data dokter. Hubungi admin klinik.');

        QrScanLog::query()->create([
            'patient_id' => $pasien->id,
            'scanned_by' => auth()->id(),
            'konteks' => 'pemeriksaan',
        ]);

        ActivityLog::catat(
            'scan_qr_pemeriksaan',
            "Dokter memindai QR {$pasien->nama_lengkap} ({$pasien->no_rm}) untuk membuka rekam medis",
            $pasien
        );

        $visit = Visit::query()
            ->where('patient_id', $pasien->id)
            ->where('doctor_id', $dokter->id)
            ->whereDate('tgl_kunjungan', today())
            ->whereIn('status', ['menunggu', 'diperiksa'])
            ->latest('id')
            ->first();

        if (! $visit) {
            return redirect()
                ->route('dokter.antrean.index')
                ->with('peringatan', "Pasien {$pasien->nama_lengkap} ({$pasien->no_rm}) tidak punya antrean aktif untuk Anda hari ini.");
        }

        return redirect()->route('dokter.kunjungan.periksa', $visit);
    }
}
