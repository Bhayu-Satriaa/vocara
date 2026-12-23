<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Visit;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class LayarAntreanController extends Controller
{
    /**
     * Tampilkan halaman layar ruang tunggu (display TV/monitor) tanpa data pribadi pasien.
     */
    public function index(): View
    {
        return view('petugas.layar-antrean', [
            'snapshot' => $this->snapshotAntrean(),
        ]);
    }

    /**
     * Endpoint JSON untuk pembaruan otomatis (polling) layar ruang tunggu.
     */
    public function data(): JsonResponse
    {
        return response()->json($this->snapshotAntrean());
    }

    /**
     * Susun ringkasan antrean hari ini tanpa menyertakan identitas pasien.
     */
    private function snapshotAntrean(): array
    {
        $logPanggilan = ActivityLog::query()
            ->where('aksi', 'panggil_antrean')
            ->where('subjek_tipe', Visit::class)
            ->whereDate('created_at', today())
            ->latest('created_at')
            ->limit(10)
            ->get();

        $visitDipanggil = null;

        if ($logPanggilan->isNotEmpty()) {
            $kandidatIds = $logPanggilan->pluck('subjek_id')->filter()->unique()->values();
            $kandidatVisits = Visit::query()
                ->with('poli')
                ->whereIn('id', $kandidatIds)
                ->whereDate('tgl_kunjungan', today())
                ->whereIn('status', ['menunggu', 'diperiksa'])
                ->get()
                ->keyBy('id');

            foreach ($logPanggilan as $log) {
                if ($kandidatVisits->has($log->subjek_id)) {
                    $visitDipanggil = $kandidatVisits->get($log->subjek_id);
                    break;
                }
            }
        }

        if (! $visitDipanggil) {
            $visitDipanggil = Visit::query()
                ->with('poli')
                ->whereDate('tgl_kunjungan', today())
                ->where('status', 'diperiksa')
                ->latest('updated_at')
                ->first();
        }

        $berikutnya = Visit::query()
            ->with('poli')
            ->whereDate('tgl_kunjungan', today())
            ->where('status', 'menunggu')
            ->when($visitDipanggil, fn ($q) => $q->where('id', '!=', $visitDipanggil->id))
            ->orderBy('no_antrian')
            ->orderBy('jam')
            ->limit(8)
            ->get()
            ->map(fn (Visit $visit) => [
                'nomor' => $this->formatNomor($visit->no_antrian),
                'poli' => $visit->poli?->nama ?? 'Poli Umum',
            ])
            ->values()
            ->all();

        $baseHariIni = Visit::query()->whereDate('tgl_kunjungan', today());

        return [
            'dipanggil' => $visitDipanggil ? [
                'id' => $visitDipanggil->id,
                'nomor' => $this->formatNomor($visitDipanggil->no_antrian),
                'poli' => $visitDipanggil->poli?->nama ?? 'Poli Umum',
                'status' => $visitDipanggil->status === 'diperiksa' ? 'Sedang Diperiksa' : 'Silakan Masuk',
            ] : null,
            'berikutnya' => $berikutnya,
            'ringkasan' => [
                'menunggu' => (clone $baseHariIni)->where('status', 'menunggu')->count(),
                'diperiksa' => (clone $baseHariIni)->where('status', 'diperiksa')->count(),
                'selesai' => (clone $baseHariIni)->whereIn('status', ['farmasi', 'pembayaran', 'selesai'])->count(),
            ],
            'diperbarui' => now()->format('H:i:s'),
        ];
    }

    private function formatNomor(?int $noAntrian): string
    {
        if ($noAntrian === null) {
            return '-';
        }

        return str_pad((string) $noAntrian, 2, '0', STR_PAD_LEFT);
    }
}

