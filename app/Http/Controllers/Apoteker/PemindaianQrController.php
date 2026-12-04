<?php

namespace App\Http\Controllers\Apoteker;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\QrScanLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Scan QR pasien saat penyerahan obat. Scan dicatat di `qr_scan_logs`
 * (konteks `farmasi`) + `activity_logs`.
 */
class PemindaianQrController extends Controller
{
    public function form(): View
    {
        return view('apoteker.scan');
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

        QrScanLog::query()->create([
            'patient_id' => $pasien->id,
            'scanned_by' => auth()->id(),
            'konteks' => 'farmasi',
        ]);

        ActivityLog::catat(
            'scan_qr_farmasi',
            "Apoteker memindai QR {$pasien->nama_lengkap} ({$pasien->no_rm}) untuk serah obat",
            $pasien
        );

        $resep = Prescription::query()
            ->whereHas('visit', fn ($visit) => $visit->where('patient_id', $pasien->id))
            ->whereIn('status', ['menunggu', 'disiapkan'])
            ->latest('id')
            ->first();

        if (! $resep) {
            return redirect()
                ->route('apoteker.resep.index')
                ->with('peringatan', "Tidak ada resep yang menunggu diserahkan untuk {$pasien->nama_lengkap} ({$pasien->no_rm}).");
        }

        return redirect()->route('apoteker.resep.show', $resep);
    }
}
