<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Poli;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalDokterController extends Controller
{
    public const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Kalender praktik dokter mingguan per poli (desain Figma 06 · Jadwal Dokter). */
    public function index(Request $request): View
    {
        $mingguInput = (string) $request->query('minggu', '');
        $senin = today()->startOfWeek(Carbon::MONDAY);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $mingguInput, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $senin = Carbon::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfWeek(Carbon::MONDAY);
        }

        $sampai = $senin->copy()->addDays(6);

        $polis = Poli::query()->where('is_active', true)->orderBy('nama')->get();
        $poliId = (int) $request->query('poli_id');
        if (! $polis->contains('id', $poliId)) {
            $poliId = null;
        }

        $semuaJadwal = DoctorSchedule::query()
            ->with(['doctor.user', 'doctor.poli'])
            ->where('is_active', true)
            ->when($poliId, fn ($query) => $query->whereHas('doctor', fn ($d) => $d->where('poli_id', $poliId)))
            ->orderBy('jam_mulai')
            ->get();

        $dokter = Doctor::query()
            ->with(['user', 'poli', 'schedules' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('id')
            ->get();

        return view('admin.jadwal-dokter.index', [
            'senin' => $senin,
            'sampai' => $sampai,
            'hari' => collect(range(0, 6))->map(fn ($i) => $senin->copy()->addDays($i)),
            'jadwalPerHari' => $semuaJadwal->groupBy('hari'),
            'polis' => $polis,
            'poliId' => $poliId,
            'dokterUntukModal' => $dokter->map(fn (Doctor $d) => [
                'id' => $d->id,
                'nama' => $d->user->name ?? '-',
                'poli' => $d->poli->nama ?? '-',
                'hari_terpakai' => $d->schedules->pluck('hari')->all(),
            ])->values(),
        ]);
    }

    /** Jadwal satu dokter (halaman penuh atau JSON untuk modal di kalender mingguan). */
    public function show(Request $request, Doctor $dokter): View|JsonResponse
    {
        $dokter->load(['user', 'poli']);

        $jadwal = $dokter->schedules()->get()->sortBy(
            fn ($j) => array_search($j->hari, self::HARI, true)
        )->values();

        $terpakai = $jadwal->pluck('hari')->all();
        $hariTersedia = array_values(array_diff(self::HARI, $terpakai));

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json([
                'id' => $dokter->id,
                'nama' => $dokter->user->name ?? '-',
                'poli' => $dokter->poli->nama ?? '-',
                'spesialisasi' => $dokter->spesialisasi,
                'jadwal' => $jadwal->map(fn (DoctorSchedule $j) => [
                    'id' => $j->id,
                    'hari' => $j->hari,
                    'jam_mulai' => substr((string) $j->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $j->jam_selesai, 0, 5),
                    'durasi_slot' => $j->durasi_slot,
                    'kuota' => $j->kuota,
                    'is_active' => $j->is_active,
                ])->values()->all(),
                'hari_tersedia' => $hariTersedia,
                'store_url' => route('admin.jadwal-dokter.store', $dokter),
                'update_base' => url('/dashboard/jadwal-dokter/'.$dokter->id.'/jadwal'),
            ]);
        }

        return view('admin.jadwal-dokter.show', [
            'dokter' => $dokter,
            'jadwal' => $jadwal,
            'hariTersedia' => $hariTersedia,
        ]);
    }

    /** Tambah satu hari praktik ke dokter. Satu dokter satu baris per hari. */
    public function store(Request $request, Doctor $dokter): RedirectResponse
    {
        $data = $this->validasi($request, $dokter);

        $dokter->schedules()->create($data);

        return redirect()->route('admin.jadwal-dokter.index')
            ->with('sukses', "Jadwal hari {$data['hari']} berhasil ditambahkan.");
    }

    public function update(Request $request, Doctor $dokter, DoctorSchedule $jadwal): RedirectResponse
    {
        abort_unless($jadwal->doctor_id === $dokter->id, 404);

        $data = $this->validasi($request, $dokter, $jadwal);

        $jadwal->update($data);

        return redirect()->route('admin.jadwal-dokter.index')
            ->with('sukses', "Jadwal hari {$data['hari']} diperbarui.");
    }

    public function destroy(Doctor $dokter, DoctorSchedule $jadwal): RedirectResponse
    {
        abort_unless($jadwal->doctor_id === $dokter->id, 404);

        $hari = $jadwal->hari;
        $jadwal->delete();

        return redirect()->route('admin.jadwal-dokter.index')
            ->with('sukses', "Jadwal hari {$hari} dihapus.");
    }

    private function validasi(Request $request, Doctor $dokter, ?DoctorSchedule $jadwal = null): array
    {
        $data = $request->validate([
            'hari' => [
                'required',
                Rule::in(self::HARI),
                Rule::unique('doctor_schedules', 'hari')
                    ->where('doctor_id', $dokter->id)
                    ->ignore($jadwal?->id),
            ],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'durasi_slot' => ['required', 'integer', 'min:5', 'max:480'],
            'kuota' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
