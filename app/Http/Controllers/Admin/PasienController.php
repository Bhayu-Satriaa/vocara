<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasienController extends Controller
{
    /** Data master pasien: daftar + cari + filter status verifikasi + angka ringkas. */
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = (string) $request->query('status', 'semua');
        $jk = (string) $request->query('jk', '');

        if (! in_array($status, ['semua', 'terverifikasi', 'belum'], true)) {
            $status = 'semua';
        }
        if (! in_array($jk, ['L', 'P'], true)) {
            $jk = '';
        }

        $pasien = Patient::query()
            ->with('verifier')
            ->when($status !== 'semua', fn ($query) => $query->where('verification_status', $status))
            ->when($jk !== '', fn ($query) => $query->where('jenis_kelamin', $jk))
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_lengkap', 'like', "%{$cari}%")
                        ->orWhere('no_rm', 'like', "%{$cari}%")
                        ->orWhere('no_wa', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pasien', [
            'pasien' => $pasien,
            'cari' => $cari,
            'status' => $status,
            'jk' => $jk,
            'ringkasan' => [
                'total' => Patient::query()->count(),
                'terverifikasi' => Patient::query()->where('verification_status', 'terverifikasi')->count(),
                'belum' => Patient::query()->where('verification_status', 'belum')->count(),
            ],
        ]);
    }

    /** Detail data diri satu pasien (halaman penuh atau JSON untuk modal di halaman Data pasien). */
    public function show(Request $request, Patient $pasien): View|JsonResponse
    {
        $pasien->load([
            'user',
            'verifier',
            'visits' => fn ($query) => $query
                ->with(['poli', 'doctor.user', 'medicalRecord.diagnoses.disease'])
                ->orderByDesc('tgl_kunjungan')
                ->orderByDesc('jam'),
        ]);

        if (! $request->wantsJson() && $request->query('format') !== 'json') {
            return view('admin.pasien-detail', ['pasien' => $pasien]);
        }

        $kunjungan = $pasien->visits->where('status', '!=', 'batal')->values();
        $terakhir = $kunjungan->first();

        $inisial = collect(explode(' ', (string) $pasien->nama_lengkap))
            ->filter()
            ->map(fn ($kata) => mb_substr($kata, 0, 1))
            ->take(2)
            ->implode('');

        $riwayat = $pasien->visits->map(function ($visit) {
            $diagnosis = collect($visit->medicalRecord?->diagnoses ?? [])
                ->map(fn ($d) => trim(($d->disease?->kode_icd10 ?? '').' — '.($d->disease?->nama ?? ''), ' —'))
                ->filter()
                ->implode(', ');

            return [
                'tanggal' => $visit->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') ?? '-',
                'poli' => $visit->poli?->nama ?? '-',
                'dokter' => $visit->doctor?->user?->name ?? '-',
                'diagnosis' => $diagnosis !== '' ? $diagnosis : '—',
            ];
        })->values()->all();

        return response()->json([
            'nama_lengkap' => $pasien->nama_lengkap,
            'inisial' => $inisial,
            'no_rm' => $pasien->no_rm,
            'no_wa' => $pasien->no_wa,
            'tgl_lahir' => $pasien->tgl_lahir?->format('d/m/Y') ?? '-',
            'jenis_kelamin' => $pasien->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
            'golongan_darah' => $pasien->golongan_darah ?: '-',
            'alamat' => $pasien->alamat ?: '-',
            'alergi' => $pasien->alergi ?: 'Tidak ada',
            'terverifikasi' => $pasien->sudahTerverifikasi(),
            'verifikator' => $pasien->verifier?->name,
            'qr_token' => $pasien->qr_token,
            // HtmlString harus di-cast ke string; kalau tidak, json_encode menghasilkan objek dan di JS jadi "[object Object]".
            'qr_svg' => (string) \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(140)
                ->margin(1)
                ->generate($pasien->qr_token ?: ($pasien->no_rm ?: (string) $pasien->id)),
            'statistik' => [
                'total_kunjungan' => $kunjungan->count(),
                'kunjungan_terakhir' => $terakhir?->tgl_kunjungan?->locale('id')->translatedFormat('d M Y') ?? '—',
                'poli_terakhir' => $terakhir?->poli?->nama ?? '—',
            ],
            'riwayat' => $riwayat,
            'cetak_url' => route('petugas.pasien.kartu', $pasien),
        ]);
    }
}
