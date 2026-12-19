<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    /**
     * Antrean data diri belum terverifikasi: data diri yang dibuat pasien sendiri
     * belum masuk data master sampai petugas mencocokkan KTP di loket.
     */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $pasien = Patient::query()
            ->where('verification_status', 'belum')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('no_wa', 'like', "%{$cari}%");
                });
            })
            ->orderBy('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('petugas.verifikasi', [
            'pasien' => $pasien,
            'cari' => $cari,
        ]);
    }
}
