<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Wilayah petugas: tagihan kunjungan, tandai lunas, dan cetak kwitansi. */
class PembayaranController extends Controller
{
    public const METODE = ['tunai', 'kredit'];

    public function index(Request $request): View
    {
        $status = $request->query('status', 'belum') === 'lunas' ? 'lunas' : 'belum';

        $detailTagihan = [];

        if ($status === 'lunas') {
            $pembayaran = Payment::query()
                ->where('status', 'lunas')
                ->with(['visit.patient', 'visit.doctor.user', 'visit.poli', 'kasir', 'visit.services.service', 'visit.prescription.items.medicine'])
                ->orderByDesc('dibayar_at')
                ->paginate(15);

            foreach ($pembayaran as $p) {
                $visit = $p->visit;
                if (! $visit) {
                    continue;
                }
                $detailTagihan[$visit->id] = [
                    'visit' => $visit,
                    'payment' => $p,
                    'rincianJasa' => $this->rincianJasa($visit, $p),
                    'rincianObat' => $this->rincianObat($visit),
                ];
            }
        } else {
            $pembayaran = null;
            $kunjungan = Visit::query()
                ->where('status', 'pembayaran')
                ->with(['patient', 'doctor.user', 'poli', 'payment.kasir', 'services.service', 'prescription.items.medicine'])
                ->orderByDesc('tgl_kunjungan')
                ->orderBy('jam')
                ->paginate(15);

            foreach ($kunjungan as $v) {
                $payment = Payment::pastikan($v);
                $payment->loadMissing('kasir');
                $v->setRelation('payment', $payment);
                $detailTagihan[$v->id] = [
                    'visit' => $v,
                    'payment' => $payment,
                    'rincianJasa' => $this->rincianJasa($v, $payment),
                    'rincianObat' => $this->rincianObat($v),
                ];
            }
        }

        return view('petugas.pembayaran.index', [
            'status' => $status,
            'pembayaran' => $pembayaran,
            'kunjungan' => $kunjungan ?? null,
            'detailTagihan' => $detailTagihan,
        ]);
    }

    /** Detail tagihan satu kunjungan + form tandai lunas. */
    public function show(Visit $visit): View
    {
        $this->pastikanBolehDitagih($visit);

        $payment = Payment::pastikan($visit);
        $visit->load(['patient', 'doctor.user', 'poli', 'services.service', 'prescription.items', 'payment.kasir']);

        return view('petugas.pembayaran.show', [
            'visit' => $visit,
            'payment' => $payment->refresh(),
            'rincianJasa' => $this->rincianJasa($visit, $payment),
            'rincianObat' => $this->rincianObat($visit),
        ]);
    }

    /**
     * Simpan pembayaran: checkbox lunas menandai status, metode tunai/kredit,
     * dan jumlah pembayaran yang diterima. Lunas memindahkan kunjungan ke selesai;
     * batal centang mengembalikannya ke tahap pembayaran.
     */
    public function bayar(Request $request, Visit $visit): RedirectResponse
    {
        $this->pastikanBolehDitagih($visit);

        $data = $request->validate([
            'metode' => ['required', 'in:'.implode(',', self::METODE)],
            'jumlah_bayar' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'lunas' => ['nullable', 'boolean'],
        ]);

        $payment = Payment::pastikan($visit);
        $lunas = $request->boolean('lunas');
        $sebelumnyaLunas = $payment->lunas();

        if ($visit->status !== 'pembayaran' && $visit->status !== 'selesai') {
            $kembaliIndex = $request->input('asal') === 'index';

            return redirect()->route($kembaliIndex ? 'petugas.pembayaran.index' : 'petugas.pembayaran.show', $kembaliIndex ? [] : $visit)
                ->with('peringatan', 'Kunjungan ini belum berada di tahap pembayaran.');
        }

        DB::transaction(function () use ($visit, $payment, $data, $lunas, $sebelumnyaLunas, $request) {
            $payment->update([
                'status' => $lunas ? 'lunas' : 'belum_bayar',
                'metode' => $data['metode'],
                'jumlah_bayar' => $data['jumlah_bayar'],
                'kasir_id' => $lunas ? $request->user()->id : null,
                'dibayar_at' => $lunas ? ($payment->dibayar_at ?? now()) : null,
            ]);

            if ($lunas) {
                $visit->update(['status' => 'selesai']);
            } elseif ($sebelumnyaLunas || $visit->status === 'selesai') {
                $visit->update(['status' => 'pembayaran']);
            }

            ActivityLog::catat(
                $lunas ? 'bayar_kunjungan' : 'ubah_pembayaran',
                ($lunas ? 'Petugas menandai lunas' : 'Petugas membatalkan status lunas')." kwitansi {$payment->nomor_kwitansi} ({$visit->patient->nama_lengkap}), metode {$data['metode']}, jumlah Rp".number_format((float) $data['jumlah_bayar'], 0, ',', '.'),
                $visit,
            );
        });

        $kembaliIndex = $request->input('asal') === 'index';

        return redirect()->route($kembaliIndex ? 'petugas.pembayaran.index' : 'petugas.pembayaran.show', $kembaliIndex ? [] : $visit)
            ->with('sukses', $lunas
                ? "Kwitansi {$payment->nomor_kwitansi} ditandai lunas."
                : "Kwitansi {$payment->nomor_kwitansi} disimpan sebagai belum bayar.");
    }

    /** Kwitansi siap cetak. */
    public function kwitansi(Visit $visit): View
    {
        $this->pastikanBolehDitagih($visit);

        $payment = Payment::pastikan($visit);
        $visit->load(['patient', 'doctor.user', 'poli', 'services.service', 'prescription.items', 'payment.kasir']);

        return view('petugas.pembayaran.kwitansi', [
            'visit' => $visit,
            'payment' => $payment->refresh(),
            'rincianJasa' => $this->rincianJasa($visit, $payment),
            'rincianObat' => $this->rincianObat($visit),
        ]);
    }

    /** Hanya kunjungan yang sudah/tengah di tahap pembayaran yang boleh ditagih. */
    private function pastikanBolehDitagih(Visit $visit): void
    {
        abort_unless(in_array($visit->status, ['pembayaran', 'selesai'], true), 404);
    }

    /** Baris jasa: layanan tambahan kalau ada, kalau tidak tarif konsultasi dokter. */
    private function rincianJasa(Visit $visit, Payment $payment): array
    {
        if ($visit->services->isNotEmpty()) {
            return $visit->services->map(fn ($s) => [
                'nama' => $s->service?->nama ?? 'Layanan',
                'qty' => $s->qty,
                'harga' => (float) $s->harga,
                'subtotal' => (float) $s->harga * $s->qty,
            ])->all();
        }

        return [[
            'nama' => 'Konsultasi dokter',
            'qty' => 1,
            'harga' => (float) $payment->total_jasa,
            'subtotal' => (float) $payment->total_jasa,
        ]];
    }

    /** Baris obat dari resep kunjungan (resep teks bebas memakai nama_obat). */
    private function rincianObat(Visit $visit): array
    {
        return ($visit->prescription?->items ?? collect())->map(fn ($i) => [
            'nama' => $i->nama_obat ?: ($i->medicine?->nama ?? 'Obat'),
            'qty' => $i->jumlah,
            'harga' => (float) $i->harga,
            'subtotal' => (float) $i->harga * $i->jumlah,
        ])->all();
    }
}
