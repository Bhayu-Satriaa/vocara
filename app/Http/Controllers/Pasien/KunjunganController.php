<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman kunjungan pasien: antrean hari ini, riwayat kunjungan, resep, dan tagihan.
 * Semua data dibatasi ke data diri yang sedang aktif dipakai akun ini.
 */
class KunjunganController extends Controller
{
    public function antrean(Request $request): View
    {
        $pasien = $request->user()->profilAktif();

        $kunjungan = $pasien
            ? Visit::query()
                ->where('patient_id', $pasien->id)
                ->whereDate('tgl_kunjungan', today())
                ->whereIn('status', ['booking', 'menunggu', 'diperiksa', 'farmasi', 'pembayaran'])
                ->with(['doctor.user', 'poli'])
                ->orderBy('jam')
                ->get()
            : collect();

        return view('pasien.antrean', ['pasien' => $pasien, 'kunjungan' => $kunjungan]);
    }

    public function riwayat(Request $request): View
    {
        $pasien = $request->user()->profilAktif();

        $riwayat = $pasien
            ? Visit::query()
                ->where('patient_id', $pasien->id)
                ->with(['doctor.user', 'poli', 'prescription', 'payment'])
                ->orderByDesc('tgl_kunjungan')
                ->orderByDesc('jam')
                ->paginate(10)
            : collect();

        return view('pasien.riwayat', ['pasien' => $pasien, 'riwayat' => $riwayat]);
    }

    public function resep(Request $request): View
    {
        $pasien = $request->user()->profilAktif();

        $resep = $pasien
            ? Prescription::query()
                ->whereHas('visit', fn ($q) => $q->where('patient_id', $pasien->id))
                ->with(['visit.doctor.user', 'visit.poli', 'items.medicine'])
                ->latest('id')
                ->paginate(10)
            : collect();

        return view('pasien.resep', ['pasien' => $pasien, 'resep' => $resep]);
    }

    public function tagihan(Request $request): View
    {
        $pasien = $request->user()->profilAktif();

        $tagihan = $pasien
            ? Payment::query()
                ->whereHas('visit', fn ($q) => $q->where('patient_id', $pasien->id))
                ->with(['visit.doctor.user', 'visit.poli'])
                ->latest('id')
                ->paginate(10)
            : collect();

        // Kunjungan yang sudah masuk tahap pembayaran tapi tagihannya belum dibuat kasir.
        $menunggu = $pasien
            ? Visit::query()
                ->where('patient_id', $pasien->id)
                ->where('status', 'pembayaran')
                ->whereDoesntHave('payment')
                ->with(['doctor.user', 'poli'])
                ->orderByDesc('tgl_kunjungan')
                ->get()
            : collect();

        return view('pasien.tagihan', [
            'pasien' => $pasien,
            'tagihan' => $tagihan,
            'menunggu' => $menunggu,
        ]);
    }
}
