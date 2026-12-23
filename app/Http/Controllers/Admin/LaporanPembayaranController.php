<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Laporan pembayaran untuk admin: hanya baca, transaksi pembayaran dilakukan petugas. */
class LaporanPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'semua');
        if (! in_array($status, ['semua', 'belum_bayar', 'lunas'], true)) {
            $status = 'semua';
        }
        $cari = trim((string) $request->query('cari', ''));

        $dasar = Payment::query()->when($cari !== '', function ($query) use ($cari) {
            $query->where(function ($sub) use ($cari) {
                $sub->where('nomor_kwitansi', 'like', "%{$cari}%")
                    ->orWhereHas('visit.patient', fn ($p) => $p->where('nama_lengkap', 'like', "%{$cari}%"));
            });
        });

        $ringkasan = [
            'transaksi' => (clone $dasar)->count(),
            'total_lunas' => (float) (clone $dasar)->where('status', 'lunas')->sum('total_bayar'),
            'total_belum' => (float) (clone $dasar)->where('status', 'belum_bayar')->sum('total_bayar'),
        ];

        $pembayaran = (clone $dasar)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->with(['visit.patient', 'visit.poli', 'kasir'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.laporan-pembayaran', [
            'status' => $status,
            'cari' => $cari,
            'ringkasan' => $ringkasan,
            'pembayaran' => $pembayaran,
        ]);
    }
}
