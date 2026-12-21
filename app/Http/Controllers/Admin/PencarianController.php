<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pencarian global admin dari topbar: pasien, akun staf, dan log aktivitas. */
class PencarianController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $pasien = collect();
        $akun = collect();
        $log = collect();

        if ($q !== '') {
            $pasien = Patient::query()
                ->where(function ($query) use ($q) {
                    $query->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%")
                        ->orWhere('no_wa', 'like', "%{$q}%");
                })
                ->orderBy('nama_lengkap')
                ->limit(10)
                ->get();

            $akun = User::query()
                ->whereIn('role', User::ROLE_STAF)
                ->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                })
                ->orderBy('name')
                ->limit(10)
                ->get();

            $log = ActivityLog::query()
                ->with('user')
                ->where('deskripsi', 'like', "%{$q}%")
                ->orWhere('aksi', 'like', "%{$q}%")
                ->latest('id')
                ->limit(10)
                ->get();
        }

        return view('admin.pencarian', [
            'q' => $q,
            'pasien' => $pasien,
            'akun' => $akun,
            'log' => $log,
        ]);
    }
}
