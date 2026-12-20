<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasienController extends Controller
{
    /** Data master pasien terverifikasi: daftar + cari berdasar nama, No RM, atau nomor WA.
     *  Data diri yang belum diverifikasi petugas ada di antrean verifikasi, bukan di sini. */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $pasien = Patient::query()
            ->with('verifier')
            ->where('verification_status', 'terverifikasi')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('no_rm', 'like', "%{$cari}%")
                        ->orWhere('no_wa', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pasien', [
            'pasien' => $pasien,
            'cari' => $cari,
        ]);
    }

    /** Detail data diri satu pasien. */
    public function show(Patient $pasien): View
    {
        return view('admin.pasien-detail', [
            'pasien' => $pasien->load(['user', 'verifier']),
        ]);
    }
}
