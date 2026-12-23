<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan rekap kunjungan + penelusuran log aktivitas, satu halaman untuk admin. */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        [$dari, $sampai] = $this->rentang($request);
        $aksi = (string) $request->query('aksi', '');
        $cari = trim((string) $request->query('cari', ''));

        return view('admin.laporan', [
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'rekap' => $this->rekapKunjungan($dari, $sampai),
            'log' => $this->logAktivitas($dari, $sampai, $aksi, $cari),
            'opsiAksi' => ActivityLog::query()->distinct()->orderBy('aksi')->pluck('aksi'),
            'aksi' => $aksi,
            'cari' => $cari,
        ]);
    }

    /** Ekspor CSV rekap kunjungan mengikuti rentang tanggal yang dipilih. */
    public function ekspor(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);
        $rekap = $this->rekapKunjungan($dari, $sampai);

        return response()->streamDownload(function () use ($rekap) {
            $keluar = fopen('php://output', 'w');
            fwrite($keluar, "\xEF\xBB\xBF"); // BOM: supaya Excel membaca UTF-8 (nama poli) dengan benar
            fputcsv($keluar, ['Poli', 'Total kunjungan', 'Lunas', 'Belum bayar']);
            foreach ($rekap as $baris) {
                fputcsv($keluar, [$baris['poli'], $baris['total'], $baris['lunas'], $baris['belum']]);
            }
            fclose($keluar);
        }, "laporan-kunjungan-{$dari->toDateString()}_{$sampai->toDateString()}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** Tampilan laporan siap cetak (print browser); tidak menambah library PDF. */
    public function cetak(Request $request): View
    {
        [$dari, $sampai] = $this->rentang($request);
        $rekap = $this->rekapKunjungan($dari, $sampai);

        return view('admin.laporan-cetak', [
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'rekap' => $rekap,
            'total' => array_sum(array_column($rekap, 'total')),
        ]);
    }

    /** Rentang tanggal dari query; default bulan berjalan. Tanggal ngawur jatuh ke default. */
    private function rentang(Request $request): array
    {
        $dari = $this->tanggal($request->query('dari')) ?? Carbon::today()->startOfMonth();
        $sampai = $this->tanggal($request->query('sampai')) ?? Carbon::today();

        return $dari->gt($sampai) ? [$sampai, $dari] : [$dari, $sampai];
    }

    private function tanggal(mixed $nilai): ?Carbon
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /** Rekap per poli: jumlah kunjungan dan status pembayarannya (kunjungan batal tidak dihitung). */
    private function rekapKunjungan(Carbon $dari, Carbon $sampai): array
    {
        return Visit::query()
            ->with(['poli', 'payment'])
            // whereDate: kolom date di SQLite tersimpan 'Y-m-d H:i:s' saat Eloquent cast, jadi perbandingan string meleset.
            ->whereDate('tgl_kunjungan', '>=', $dari->toDateString())
            ->whereDate('tgl_kunjungan', '<=', $sampai->toDateString())
            ->where('status', '!=', 'batal')
            ->get()
            ->groupBy(fn (Visit $visit) => $visit->poli?->nama ?? 'Tanpa poli')
            ->map(fn ($grup, $poli) => [
                'poli' => $poli,
                'total' => $grup->count(),
                'lunas' => $grup->filter(fn (Visit $visit) => $visit->payment?->status === 'lunas')->count(),
                'belum' => $grup->filter(fn (Visit $visit) => $visit->payment?->status !== 'lunas')->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    private function logAktivitas(Carbon $dari, Carbon $sampai, string $aksi, string $cari)
    {
        return ActivityLog::query()
            ->with('user')
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->when($aksi !== '', fn ($query) => $query->where('aksi', $aksi))
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($sub) use ($cari) {
                    $sub->where('deskripsi', 'like', "%{$cari}%")
                        ->orWhere('aksi', 'like', "%{$cari}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
                });
            })
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();
    }
}
