<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\PembatalanJanji;
use App\Models\Visit;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Janji temu mandiri dari halaman pasien.
 *
 * Semua aturan slot dan anti double-booking tetap di BookingService — controller ini
 * hanya menyiapkan pilihan dan meneruskan. Booking hanya untuk data diri terverifikasi
 * (gerbangnya ada di BookingService::buat()).
 */
class JanjiTemuController extends Controller
{
    /** Form pilih data diri → dokter → tanggal → jam, plus daftar janji aktif. */
    public function index(Request $request, BookingService $booking): View
    {
        $dokterId = (int) $request->query('dokter_id');
        $tanggal = (string) $request->query('tanggal');
        $cari = trim((string) $request->query('q', ''));
        $pasienId = (int) $request->query('pasien_id');
        $dokter = $dokterId ? Doctor::with(['user', 'poli'])->find($dokterId) : null;
        $dataDiri = $request->user()->patients()->terurut()->get();
        $terverifikasi = $dataDiri->filter(fn ($p) => $p->sudahTerverifikasi());
        $terpilih = $terverifikasi->firstWhere('id', $pasienId) ?? $terverifikasi->first();

        return view('pasien.janji-temu', [
            'dataDiri' => $dataDiri,
            'dokter' => Doctor::with(['user', 'poli'])
                ->when($cari !== '', function ($query) use ($cari) {
                    $query->where(function ($sub) use ($cari) {
                        $sub->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"))
                            ->orWhereHas('poli', fn ($p) => $p->where('nama', 'like', "%{$cari}%"));
                    });
                })
                ->orderBy('poli_id')->get(),
            'cari' => $cari,
            'dokterPilihan' => $dokter,
            'tanggal' => $tanggal,
            'slot' => $dokter && $tanggal ? $booking->slotTersedia($dokter, $tanggal) : [],
            'pasienId' => $pasienId,
            'terpilih' => $terpilih,
            'janjiAktif' => $terpilih ? $booking->kunjunganAktif($terpilih) : null,
        ]);
    }

    /** Simpan janji baru lewat BookingService (satu-satunya pintu booking). */
    public function simpan(Request $request, BookingService $booking): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer'],
            'dokter_id' => ['required', 'integer', 'exists:doctors,id'],
            'tanggal' => ['required', 'date'],
            'jam' => ['required', 'date_format:H:i'],
            'keluhan_awal' => ['nullable', 'string', 'max:255'],
        ]);

        // Data diri harus milik akun yang login; findOrFail memberi 404 kalau bukan.
        $pasien = $request->user()->patients()->findOrFail($data['patient_id']);
        $dokter = Doctor::findOrFail($data['dokter_id']);

        $visit = $booking->buat(
            $pasien,
            $dokter,
            $data['tanggal'],
            $data['jam'],
            $data['keluhan_awal'] ?? null,
            'online',
        );

        return redirect()
            ->route('pasien.janji.saya')
            ->with('sukses', "Janji temu {$pasien->nama_lengkap} dengan {$dokter->user->name} tersimpan: {$visit->tgl_kunjungan->format('d-m-Y')} jam ".substr((string) $visit->jam, 0, 5).'.');
    }

    /** Daftar janji aktif semua data diri milik akun ini. */
    public function saya(Request $request): View
    {
        $janji = Visit::query()
            ->whereIn('patient_id', $request->user()->patients()->pluck('id'))
            ->whereIn('status', ['booking', 'menunggu'])
            ->with(['doctor.user', 'poli', 'patient'])
            ->orderBy('tgl_kunjungan')
            ->orderBy('jam')
            ->get();

        $pembatalan = PembatalanJanji::query()
            ->whereIn('visit_id', $janji->pluck('id'))
            ->where('status', 'menunggu')
            ->get()
            ->keyBy('visit_id');

        return view('pasien.janji-saya', ['janji' => $janji, 'pembatalan' => $pembatalan]);
    }

    /** Ajukan pembatalan janji milik akun ini; menunggu persetujuan petugas. */
    public function batal(Request $request, Visit $visit, BookingService $booking): RedirectResponse
    {
        abort_unless($request->user()->patients()->whereKey($visit->patient_id)->exists(), 403, 'Janji ini bukan milik akun kamu.');

        $data = $request->validate(
            ['alasan' => ['required', 'string', 'max:255']],
            [
                'alasan.required' => 'Alasan pembatalan wajib diisi.',
                'alasan.max' => 'Alasan terlalu panjang — maksimal 255 karakter.',
            ],
        );

        try {
            $booking->ajukanPembatalan($visit, $request->user()->id, $data['alasan']);
        } catch (ValidationException $e) {
            return back()->with('peringatan', Arr::flatten($e->errors())[0] ?? 'Pembatalan gagal diajukan.');
        }

        return back()->with('sukses', "Pengajuan pembatalan janji {$visit->patient->nama_lengkap} pada {$visit->tgl_kunjungan->format('d-m-Y')} jam ".substr((string) $visit->jam, 0, 5).' terkirim dan menunggu persetujuan petugas.');
    }
}
