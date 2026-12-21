<?php

namespace App\Http\Controllers\Apoteker;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Medicine;
use App\Models\MedicineStockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Stok obat apoteker: daftar obat, tambah obat baru, catat stok masuk/keluar,
 * dan riwayat pergerakan stok.
 */
class StokController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $kategori = trim((string) $request->input('kategori', ''));
        $status = (string) $request->input('status', 'semua');

        if (! in_array($status, ['semua', 'aman', 'menipis', 'habis', 'kedaluwarsa'], true)) {
            $status = 'semua';
        }

        $semua = Medicine::query()->where('is_active', true);

        $ringkasan = [
            'total' => (clone $semua)->count(),
            'menipis' => (clone $semua)->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum')->count(),
            'habis' => (clone $semua)->where('stok', '<=', 0)->count(),
            'kedaluwarsa' => (clone $semua)->whereNotNull('tgl_kedaluwarsa')
                ->whereDate('tgl_kedaluwarsa', '>=', today())
                ->whereDate('tgl_kedaluwarsa', '<=', today()->addDays(90))
                ->count(),
        ];

        $daftarKategori = Medicine::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        $obat = Medicine::query()
            ->where('is_active', true)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%");
                });
            })
            ->when($kategori !== '', fn ($query) => $query->where('kategori', $kategori))
            ->when($status === 'aman', fn ($query) => $query->where('stok', '>', 0)->whereColumn('stok', '>', 'stok_minimum'))
            ->when($status === 'menipis', fn ($query) => $query->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum'))
            ->when($status === 'habis', fn ($query) => $query->where('stok', '<=', 0))
            ->when($status === 'kedaluwarsa', fn ($query) => $query->whereNotNull('tgl_kedaluwarsa')
                ->whereDate('tgl_kedaluwarsa', '>=', today())
                ->whereDate('tgl_kedaluwarsa', '<=', today()->addDays(90)))
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('apoteker.stok.index', [
            'obat' => $obat,
            'ringkasan' => $ringkasan,
            'daftarKategori' => $daftarKategori,
            'semuaObat' => Medicine::query()->where('is_active', true)->orderBy('nama')->get(['id', 'nama', 'satuan', 'stok']),
            'q' => $q,
            'kategori' => $kategori,
            'status' => $status,
        ]);
    }

    /** Tambah obat baru ke stok gudang farmasi (stok awal langsung tercatat sebagai stok masuk). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:60'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok_awal' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'tgl_kedaluwarsa' => ['required', 'date', 'after:today'],
        ], [
            'nama.required' => 'Nama obat wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'satuan.required' => 'Satuan wajib dipilih.',
            'stok_awal.required' => 'Stok awal wajib diisi.',
            'stok_awal.integer' => 'Stok awal harus berupa angka.',
            'stok_awal.min' => 'Stok awal tidak boleh negatif.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.integer' => 'Stok minimum harus berupa angka.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
            'tgl_kedaluwarsa.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'tgl_kedaluwarsa.after' => 'Tanggal kedaluwarsa harus setelah hari ini.',
        ]);

        $obat = DB::transaction(function () use ($data, $request) {
            $nomorTerakhir = Medicine::query()->pluck('kode')
                ->map(fn ($kode) => (int) preg_replace('/\D/', '', (string) $kode))
                ->max() ?? 0;

            $obat = Medicine::create([
                'kode' => 'OBT-'.str_pad((string) ($nomorTerakhir + 1), 3, '0', STR_PAD_LEFT),
                'nama' => $data['nama'],
                'kategori' => $data['kategori'],
                'satuan' => $data['satuan'],
                'stok' => $data['stok_awal'],
                'stok_minimum' => $data['stok_minimum'],
                'tgl_kedaluwarsa' => $data['tgl_kedaluwarsa'],
                'harga' => 0,
                'is_active' => true,
            ]);

            if ((int) $data['stok_awal'] > 0) {
                MedicineStockMovement::create([
                    'medicine_id' => $obat->id,
                    'tipe' => 'masuk',
                    'jumlah' => (int) $data['stok_awal'],
                    'tgl_kedaluwarsa' => $data['tgl_kedaluwarsa'],
                    'keterangan' => 'Stok awal obat baru',
                    'created_by' => $request->user()->id,
                ]);
            }

            ActivityLog::catat(
                'tambah_obat',
                "Apoteker menambah obat {$obat->nama} ({$obat->kode}) stok awal {$obat->stok} {$obat->satuan}",
                $obat
            );

            return $obat;
        });

        return back()->with('sukses', "Obat {$obat->nama} ({$obat->kode}) ditambahkan ke stok.");
    }

    /** Catat stok masuk untuk obat yang sudah ada. */
    public function masuk(Request $request, Medicine $medicine): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1'],
            'tgl_kedaluwarsa' => ['nullable', 'date', 'after:today'],
        ], [
            'jumlah.required' => 'Jumlah stok masuk wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'tgl_kedaluwarsa.after' => 'Tanggal kedaluwarsa harus setelah hari ini.',
        ]);

        DB::transaction(function () use ($medicine, $data, $request) {
            $medicine->increment('stok', (int) $data['jumlah']);

            if (! empty($data['tgl_kedaluwarsa'])) {
                $medicine->update(['tgl_kedaluwarsa' => $data['tgl_kedaluwarsa']]);
            }

            MedicineStockMovement::create([
                'medicine_id' => $medicine->id,
                'tipe' => 'masuk',
                'jumlah' => (int) $data['jumlah'],
                'tgl_kedaluwarsa' => $data['tgl_kedaluwarsa'] ?? null,
                'keterangan' => 'Stok masuk gudang farmasi',
                'created_by' => $request->user()->id,
            ]);

            ActivityLog::catat(
                'stok_masuk',
                "Apoteker mencatat stok masuk {$medicine->nama} +{$data['jumlah']} {$medicine->satuan}",
                $medicine
            );
        });

        return back()->with('sukses', "Stok {$medicine->nama} bertambah {$data['jumlah']} {$medicine->satuan}.");
    }

    /** Catat stok keluar (mis. obat rusak/kedaluwarsa atau penyesuaian). */
    public function keluar(Request $request, Medicine $medicine): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:'.$medicine->stok],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], [
            'jumlah.required' => 'Jumlah stok keluar wajib diisi.',
            'jumlah.max' => 'Jumlah keluar melebihi stok yang tersedia.',
            'jumlah.min' => 'Jumlah minimal 1.',
        ]);

        DB::transaction(function () use ($medicine, $data, $request) {
            $medicine->decrement('stok', (int) $data['jumlah']);

            MedicineStockMovement::create([
                'medicine_id' => $medicine->id,
                'tipe' => 'keluar',
                'jumlah' => -(int) $data['jumlah'],
                'keterangan' => $data['keterangan'] ?? 'Stok keluar',
                'created_by' => $request->user()->id,
            ]);

            ActivityLog::catat(
                'stok_keluar',
                "Apoteker mencatat stok keluar {$medicine->nama} -{$data['jumlah']} {$medicine->satuan}",
                $medicine
            );
        });

        return back()->with('sukses', "Stok {$medicine->nama} berkurang {$data['jumlah']} {$medicine->satuan}.");
    }

    /** Data detail obat + riwayat stok terakhir (untuk modal detail). */
    public function show(Medicine $medicine): JsonResponse
    {
        $riwayat = $medicine->movements()
            ->with('pencatat')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn ($m) => [
                'tipe' => $m->tipe,
                'jumlah' => $m->jumlah,
                'tanggal' => optional($m->created_at)->locale('id')->translatedFormat('d M Y'),
                'keterangan' => $m->keterangan ?: ($m->pencatat->name ?? '-'),
            ]);

        return response()->json([
            'id' => $medicine->id,
            'kode' => $medicine->kode,
            'nama' => $medicine->nama,
            'kategori' => $medicine->kategori ?: '—',
            'satuan' => $medicine->satuan,
            'stok' => $medicine->stok,
            'stok_minimum' => $medicine->stok_minimum,
            'tgl_kedaluwarsa' => $medicine->tgl_kedaluwarsa?->locale('id')->translatedFormat('d M Y') ?? '—',
            'status' => $medicine->stok <= 0 ? 'Habis' : ($medicine->stok <= $medicine->stok_minimum ? 'Menipis' : 'Aman'),
            'riwayat' => $riwayat,
        ]);
    }
}
