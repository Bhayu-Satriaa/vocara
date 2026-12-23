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
 *
 * Resep yang dibuka hanya resep dari kunjungan yang sedang di tahap `farmasi`
 * (7 hari terakhir) — sama dengan cakupan daftar resep masuk — supaya resep
 * lama yang tertinggal tidak ikut terbuka.
 */
class PemindaianQrController extends Controller
{
    public function form(): View
    {
        $siap = Prescription::query()
            ->with(['visit.patient', 'visit.doctor.user', 'items'])
            ->where('status', 'disiapkan')
            ->dalamJendela()
            ->latest('id')
            ->limit(5)
            ->get();

        $riwayatScan = QrScanLog::query()
            ->with('patient')
            ->where('konteks', 'farmasi')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('apoteker.scan', [
            'siap' => $siap,
            'riwayatScan' => $riwayatScan,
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

        // Hanya kunjungan yang MASIH di tahap farmasi dan masih di dalam jendela
        // JENDELA_HARI yang sama dengan filter "aktif" di daftar resep. Tanpa dua
        // syarat itu, pasien dengan resep lama atau kunjungan yang sudah lanjut ke
        // pembayaran/selesai akan dibukakan resep yang salah.
        $resep = Prescription::query()
            ->whereIn('status', Prescription::STATUS_AKTIF)
            ->whereHas('visit', fn ($visit) => $visit
                ->where('patient_id', $pasien->id)
                ->where('status', 'farmasi'))
            ->dalamJendela()
            ->latest('id')
            ->first();

        if (! $resep) {
            return redirect()
                ->route('apoteker.resep.index')
                ->with('peringatan', "Tidak ada resep aktif (7 hari terakhir, kunjungan masih di tahap farmasi) yang menunggu diserahkan untuk {$pasien->nama_lengkap} ({$pasien->no_rm}).");
        }

        return redirect()->route('apoteker.resep.show', $resep);
    }
}
