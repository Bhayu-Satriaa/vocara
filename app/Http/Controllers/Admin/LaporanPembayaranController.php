<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan pembayaran untuk admin: hanya baca, transaksi pembayaran dilakukan petugas. */
class LaporanPembayaranController extends Controller
{
    public function index(Request $request): View
    {
        [$status, $cari, $dasar] = $this->filter($request);

        $ringkasan = [
            'transaksi' => (clone $dasar)->count(),
            'total_lunas' => (float) (clone $dasar)->where('status', 'lunas')->sum('total_bayar'),
            'total_belum' => (float) (clone $dasar)->where('status', 'belum_bayar')->sum('total_bayar'),
        ];

        $pembayaran = (clone $dasar)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->with(['visit.patient', 'visit.poli', 'visit.doctor.user', 'kasir'])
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

    /** Ekspor PDF daftar pembayaran sesuai filter status + cari. */
    public function pdf(Request $request): Response
    {
        [$status, $cari, $dasar] = $this->filter($request);
        $pembayaran = $this->daftar($dasar, $status);

        return Pdf::loadView('admin.laporan-pembayaran-pdf', [
            'status' => $status,
            'cari' => $cari,
            'pembayaran' => $pembayaran,
            'ringkasan' => $this->ringkasan($dasar),
        ])->setPaper('a4', 'landscape')
            ->download('laporan-pembayaran-'.now()->format('Ymd').'.pdf');
    }

    /** Ekspor Excel (.xlsx) daftar pembayaran sesuai filter status + cari. */
    public function excel(Request $request): StreamedResponse
    {
        [$status, $cari, $dasar] = $this->filter($request);
        $pembayaran = $this->daftar($dasar, $status);
        $ringkasan = $this->ringkasan($dasar);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Pembayaran');
        $sheet->setCellValue('A1', 'Laporan Pembayaran');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->setCellValue('A2', 'Filter');
        $sheet->setCellValue('B2', 'Status: '.$status.($cari !== '' ? ", cari: {$cari}" : ''));
        $sheet->setCellValue('A3', 'Jumlah transaksi');
        $sheet->setCellValue('B3', $ringkasan['transaksi']);
        $sheet->setCellValue('C3', 'Total lunas');
        $sheet->setCellValue('D3', $ringkasan['total_lunas']);
        $sheet->setCellValue('E3', 'Total belum bayar');
        $sheet->setCellValue('F3', $ringkasan['total_belum']);

        $sheet->fromArray(
            ['Tanggal', 'Kwitansi', 'Pasien', 'Poli', 'Metode', 'Status', 'Total', 'Jumlah bayar', 'Kasir'],
            null,
            'A5'
        );
        $sheet->getStyle('A5:I5')->getFont()->setBold(true);

        $baris = 6;
        foreach ($pembayaran as $p) {
            $sheet->fromArray([
                ($p->dibayar_at ?? $p->created_at)?->format('d/m/Y H:i'),
                $p->nomor_kwitansi,
                $p->visit?->patient?->nama_lengkap,
                $p->visit?->poli?->nama,
                $p->metode ? ucfirst($p->metode) : '-',
                $p->lunas() ? 'Lunas' : 'Belum bayar',
                (float) $p->total_bayar,
                $p->jumlah_bayar !== null ? (float) $p->jumlah_bayar : null,
                $p->kasir?->name,
            ], null, "A{$baris}");
            $baris++;
        }

        foreach (range('A', 'I') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'laporan-pembayaran-'.now()->format('Ymd').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Status, kata kunci, dan query dasar yang sudah difilter. */
    private function filter(Request $request): array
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

        return [$status, $cari, $dasar];
    }

    private function daftar($dasar, string $status)
    {
        return (clone $dasar)
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->with(['visit.patient', 'visit.poli', 'kasir'])
            ->latest('id')
            ->get();
    }

    private function ringkasan($dasar): array
    {
        return [
            'transaksi' => (clone $dasar)->count(),
            'total_lunas' => (float) (clone $dasar)->where('status', 'lunas')->sum('total_bayar'),
            'total_belum' => (float) (clone $dasar)->where('status', 'belum_bayar')->sum('total_bayar'),
        ];
    }
}
