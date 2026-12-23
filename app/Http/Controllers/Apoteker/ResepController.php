<?php

namespace App\Http\Controllers\Apoteker;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Poli;
use App\Models\Prescription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Wilayah apoteker: daftar resep masuk, ubah status (menunggu → disiapkan →
 * selesai), serah obat, dan cetak etiket.
 *
 * Tanpa manajemen stok (keputusan tim): obat pada resep berupa teks bebas dari
 * dokter, jadi tidak ada pengurangan stok atau peringatan stok habis.
 */
class ResepController extends Controller
{
    /** Daftar resep masuk. */
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'semua');
        $q = trim((string) $request->input('q', ''));
        $tanggal = (string) $request->input('tanggal', 'hari_ini');

        // Filter dokter (opsional). Nilai asing/terhapus diabaikan -> semua dokter.
        $daftarDokter = Doctor::query()
            ->with(['user', 'poli'])
            ->whereHas('user')
            ->get()
            ->sortBy(fn (Doctor $d) => $d->user->name)
            ->values();
        $dokterId = $request->integer('dokter');
        if (! $daftarDokter->contains('id', $dokterId)) {
            $dokterId = null;
        }

        // Filter poli (opsional).
        $daftarPoli = Poli::query()->orderBy('nama')->get();
        $poliId = $request->integer('poli');
        if (! $daftarPoli->contains('id', $poliId)) {
            $poliId = null;
        }

        // Nilai status asing/kosong kembali ke tab bawaan "Semua".
        if (! in_array($status, ['aktif', 'semua'], true) && ! in_array($status, Prescription::STATUS, true)) {
            $status = 'semua';
        }
        if (! in_array($tanggal, ['', 'hari_ini'], true)) {
            $tanggal = 'hari_ini';
        }

        $query = Prescription::with(['visit.patient', 'visit.poli', 'visit.doctor.user', 'items'])
            ->dalamJendela();

        if ($status === 'aktif') {
            $query->whereIn('status', Prescription::STATUS_AKTIF);
        } elseif ($status !== 'semua') {
            $query->where('status', $status);
        }

        // Ditautkan dari kartu "Diserahkan Hari Ini" dashboard: hanya resep yang
        // diserahkan pada hari ini.
        if ($request->input('hari') === 'ini') {
            $query->whereDate('diserahkan_at', today());
        }

        if ($tanggal === 'hari_ini') {
            $query->whereHas('visit', fn ($visit) => $visit->whereDate('tgl_kunjungan', today()));
        }

        if ($dokterId !== null) {
            $query->where('doctor_id', $dokterId);
        }

        if ($poliId !== null) {
            $query->whereHas('visit', fn ($visit) => $visit->where('poli_id', $poliId));
        }

        if ($q !== '') {
            $kodeId = preg_match('/^(?:rsp-?)?0*(\d+)$/i', $q, $m) ? (int) $m[1] : null;
            $query->where(function ($sub) use ($q, $kodeId) {
                $sub->whereHas('visit.patient', function ($pasien) use ($q) {
                    $pasien->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
                if ($kodeId !== null) {
                    $sub->orWhere('id', $kodeId);
                }
            });
        }

        $resep = $query
            ->orderByRaw("case status when 'menunggu' then 0 when 'disiapkan' then 1 else 2 end")
            ->orderByDesc('created_at')
            ->paginate(5)
            ->withQueryString();

        $statistik = Prescription::statistik();
        $dalamJendela = fn (): Builder => Prescription::query()->dalamJendela();
        $jumlahTab = [
            'semua' => $dalamJendela()->count(),
            'menunggu' => $dalamJendela()->where('status', 'menunggu')->count(),
            'disiapkan' => $dalamJendela()->where('status', 'disiapkan')->count(),
            'selesai' => $dalamJendela()->where('status', 'selesai')->count(),
        ];

        return view('apoteker.resep.index', [
            'resep' => $resep,
            'statistik' => $statistik,
            'jumlahTab' => $jumlahTab,
            'filterStatus' => $status,
            'filterDokter' => $dokterId,
            'filterPoli' => $poliId,
            'filterTanggal' => $tanggal,
            'daftarDokter' => $daftarDokter,
            'daftarPoli' => $daftarPoli,
            'searchQuery' => $q,
        ]);
    }

    /** Detail satu resep + aksi yang masih boleh dilakukan. */
    public function show(Prescription $prescription): View
    {
        $prescription->load(['visit.patient', 'visit.poli', 'visit.doctor.user', 'items', 'apoteker']);

        ActivityLog::catat(
            'buka_resep',
            "Apoteker membuka resep {$prescription->visit->patient->nama_lengkap} ({$prescription->visit->patient->no_rm}) kunjungan #{$prescription->visit_id}",
            $prescription
        );

        return view('apoteker.resep.show', ['prescription' => $prescription]);
    }

    /** Tandai resep sedang disiapkan. */
    public function siapkan(Prescription $prescription): RedirectResponse
    {
        if ($prescription->status !== 'menunggu') {
            return back()->with('peringatan', 'Hanya resep berstatus menunggu yang bisa ditandai disiapkan.');
        }

        $prescription->update([
            'status' => 'disiapkan',
            'apoteker_id' => auth()->id(),
        ]);

        ActivityLog::catat(
            'resep_disiapkan',
            "Apoteker mulai menyiapkan resep {$prescription->visit->patient->nama_lengkap} ({$prescription->visit->patient->no_rm})",
            $prescription
        );

        return back()->with('sukses', 'Resep ditandai sedang disiapkan.');
    }

    /** Serahkan obat: resep selesai, kunjungan pindah ke pembayaran. */
    public function serahkan(Prescription $prescription): RedirectResponse
    {
        if ($prescription->status === 'selesai') {
            return back()->with('peringatan', 'Resep ini sudah diserahkan sebelumnya.');
        }

        // Urutan tetap: menunggu → disiapkan → selesai. Obat baru boleh diserahkan
        // setelah resep ditandai sedang disiapkan, supaya tidak ada yang melompat.
        if ($prescription->status !== 'disiapkan') {
            return back()->with('peringatan', 'Tandai resep sedang disiapkan dulu sebelum obat diserahkan.');
        }

        DB::transaction(function () use ($prescription) {
            $prescription->update([
                'status' => 'selesai',
                'apoteker_id' => auth()->id(),
                'diserahkan_at' => now(),
            ]);

            // Obat sudah di tangan pasien: kunjungan lanjut ke pembayaran (kasir/admin).
            if ($prescription->visit->status === 'farmasi') {
                $prescription->visit->update(['status' => 'pembayaran']);
                Payment::pastikan($prescription->visit);
            }

            ActivityLog::catat(
                'serah_obat',
                "Apoteker menyerahkan {$prescription->items()->count()} obat kepada {$prescription->visit->patient->nama_lengkap} ({$prescription->visit->patient->no_rm})",
                $prescription
            );
        });

        return redirect()
            ->route('apoteker.resep.index')
            ->with('sukses', "Obat untuk {$prescription->visit->patient->nama_lengkap} sudah diserahkan. Kunjungan masuk tahap pembayaran.");
    }

    /** Halaman cetak etiket: pilih resep (7 hari terakhir), pratinjau etiket, lalu cetak. */
    public function etiketIndex(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));

        $daftar = Prescription::query()
            ->with(['visit.patient', 'visit.poli', 'visit.doctor.user', 'items'])
            ->dalamJendela()
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('visit.patient', function ($pasien) use ($q) {
                    $pasien->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        $pilihan = $daftar->firstWhere('id', (int) $request->input('resep')) ?? $daftar->first();

        return view('apoteker.etiket-index', [
            'daftar' => $daftar,
            'pilihan' => $pilihan,
            'q' => $q,
        ]);
    }

    /** Etiket obat siap cetak (satu etiket per obat). */
    public function etiket(Prescription $prescription): View
    {
        $prescription->load(['visit.patient', 'visit.poli', 'visit.doctor.user', 'items', 'apoteker']);

        ActivityLog::catat(
            'cetak_etiket',
            "Apoteker mencetak etiket resep {$prescription->visit->patient->nama_lengkap} ({$prescription->visit->patient->no_rm})",
            $prescription
        );

        return view('apoteker.resep.etiket', ['prescription' => $prescription]);
    }
}
