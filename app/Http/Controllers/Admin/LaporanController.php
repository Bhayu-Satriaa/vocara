<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Visit;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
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

    /** Ekspor PDF rekap kunjungan per poli. */
    public function pdf(Request $request): Response
    {
        [$dari, $sampai] = $this->rentang($request);
        $rekap = $this->rekapKunjungan($dari, $sampai);

        return Pdf::loadView('admin.laporan-pdf', [
            'dari' => $dari->toDateString(),
            'sampai' => $sampai->toDateString(),
            'rekap' => $rekap,
            'total' => array_sum(array_column($rekap, 'total')),
        ])->setPaper('a4', 'portrait')
            ->download("laporan-kunjungan-{$dari->toDateString()}_{$sampai->toDateString()}.pdf");
    }

    /** Ekspor Excel (.xlsx) rekap kunjungan per poli. */
    public function excel(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);
        $rekap = $this->rekapKunjungan($dari, $sampai);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kunjungan');
        $sheet->setCellValue('A1', 'Laporan Rekap Kunjungan per Poli');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValue('A2', 'Periode');
        $sheet->setCellValue('B2', "{$dari->toDateString()} s/d {$sampai->toDateString()}");

        $sheet->fromArray(['Poli', 'Total kunjungan', 'Lunas', 'Belum bayar'], null, 'A4');
        $sheet->getStyle('A4:D4')->getFont()->setBold(true);

        $baris = 5;
        foreach ($rekap as $item) {
            $sheet->fromArray([$item['poli'], $item['total'], $item['lunas'], $item['belum']], null, "A{$baris}");
            $baris++;
        }
        $sheet->fromArray([
            'Total',
            array_sum(array_column($rekap, 'total')),
            array_sum(array_column($rekap, 'lunas')),
            array_sum(array_column($rekap, 'belum')),
        ], null, "A{$baris}");
        $sheet->getStyle("A{$baris}:D{$baris}")->getFont()->setBold(true);

        foreach (range('A', 'D') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, "laporan-kunjungan-{$dari->toDateString()}_{$sampai->toDateString()}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Tampilan laporan siap cetak (print browser). */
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
