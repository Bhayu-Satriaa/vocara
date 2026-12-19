<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Visit;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $dokter = $dokterId ? Doctor::with(['user', 'poli'])->find($dokterId) : null;

        return view('pasien.janji-temu', [
            'dataDiri' => $request->user()->patients()->terurut()->get(),
            'dokter' => Doctor::with(['user', 'poli'])->orderBy('poli_id')->get(),
            'dokterPilihan' => $dokter,
            'tanggal' => $tanggal,
            'slot' => $dokter && $tanggal ? $booking->slotTersedia($dokter, $tanggal) : [],
            'pasienId' => (int) $request->query('pasien_id'),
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

        return view('pasien.janji-saya', ['janji' => $janji]);
    }

    /** Batalkan janji milik akun ini (slot otomatis bebas lagi). */
    public function batal(Request $request, Visit $visit, BookingService $booking): RedirectResponse
    {
        abort_unless($request->user()->patients()->whereKey($visit->patient_id)->exists(), 403, 'Janji ini bukan milik akun kamu.');

        if ($visit->status !== 'booking') {
            return back()->with('peringatan', 'Janji ini sudah dikonfirmasi petugas, hubungi meja pendaftaran untuk membatalkan.');
        }

        $booking->batal($visit);

        return back()->with('sukses', "Janji {$visit->patient->nama_lengkap} pada {$visit->tgl_kunjungan->format('d-m-Y')} jam ".substr((string) $visit->jam, 0, 5).' dibatalkan.');
    }
}
