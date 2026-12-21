<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasienController extends Controller
{
    /** Data master pasien: daftar + cari + filter status verifikasi + angka ringkas. */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = (string) $request->query('status', 'semua');
        $jk = (string) $request->query('jk', '');

        if (! in_array($status, ['semua', 'terverifikasi', 'belum'], true)) {
            $status = 'semua';
        }
        if (! in_array($jk, ['L', 'P'], true)) {
            $jk = '';
        }

        $pasien = Patient::query()
            ->with('verifier')
            ->when($status !== 'semua', fn ($query) => $query->where('verification_status', $status))
            ->when($jk !== '', fn ($query) => $query->where('jenis_kelamin', $jk))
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
            'status' => $status,
            'jk' => $jk,
            'ringkasan' => [
                'total' => Patient::query()->count(),
                'terverifikasi' => Patient::query()->where('verification_status', 'terverifikasi')->count(),
                'belum' => Patient::query()->where('verification_status', 'belum')->count(),
            ],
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
