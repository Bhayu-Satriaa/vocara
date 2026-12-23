<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\PembatalanJanji;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Daftar pengajuan pembatalan janji pasien dan pemrosesannya oleh petugas. */
class PembatalanJanjiController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'menunggu');
        if ($status !== 'semua' && ! in_array($status, PembatalanJanji::STATUS, true)) {
            $status = 'menunggu';
        }

        $pengajuan = PembatalanJanji::query()
            ->with(['patient', 'visit.doctor.user', 'visit.poli', 'pemroses'])
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->orderByRaw("case status when 'menunggu' then 0 else 1 end")
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.pembatalan', [
            'pengajuan' => $pengajuan,
            'status' => $status,
        ]);
    }

    /** Setujui pengajuan: kunjungan jadi batal (slot bebas, blokir pasien lepas). */
    public function setujui(Request $request, PembatalanJanji $pembatalan): RedirectResponse
    {
        return $this->proses($request, $pembatalan, true);
    }

    /** Tolak pengajuan: kunjungan tetap booking dan pasien tetap terblokir. */
    public function tolak(Request $request, PembatalanJanji $pembatalan): RedirectResponse
    {
        return $this->proses($request, $pembatalan, false);
    }

    private function proses(Request $request, PembatalanJanji $pembatalan, bool $setuju): RedirectResponse
    {
        $data = $request->validate([
            'catatan_petugas' => ['nullable', 'string', 'max:500'],
        ]);

        if ($pembatalan->status !== 'menunggu') {
            return back()->with('peringatan', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $visit = $pembatalan->visit;

        if (! $visit) {
            return back()->with('peringatan', 'Kunjungan untuk pengajuan ini tidak ditemukan.');
        }

        if ($setuju && $visit->status !== 'booking') {
            return back()->with('peringatan', 'Hanya janji berstatus booking yang bisa disetujui pembatalannya.');
        }

        $catatan = trim((string) ($data['catatan_petugas'] ?? '')) ?: null;

        DB::transaction(function () use ($pembatalan, $visit, $setuju, $catatan, $request) {
            if ($setuju) {
                $visit->update(['status' => 'batal']);
            }

            $pembatalan->update([
                'status' => $setuju ? 'disetujui' : 'ditolak',
                'catatan_petugas' => $catatan,
                'diproses_oleh' => $request->user()->id,
                'diproses_at' => now(),
            ]);

            ActivityLog::catat(
                $setuju ? 'setujui_pembatalan' : 'tolak_pembatalan',
                ($setuju ? 'Petugas menyetujui' : 'Petugas menolak')." pembatalan janji {$pembatalan->patient?->nama_lengkap} (visit #{$visit->id})".($catatan ? " Catatan: {$catatan}" : ''),
                $pembatalan,
            );
        });

        return back()->with(
            'sukses',
            $setuju
                ? "Pembatalan janji {$pembatalan->patient?->nama_lengkap} disetujui. Slot janji sudah dibebaskan."
                : "Pengajuan pembatalan {$pembatalan->patient?->nama_lengkap} ditolak. Janji tetap aktif."
        );
    }
}
