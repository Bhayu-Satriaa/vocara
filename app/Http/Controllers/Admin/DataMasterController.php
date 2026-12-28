<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Disease;
use App\Models\Doctor;
use App\Models\Poli;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * CRUD data master admin: poli, dokter, layanan/tarif, dan kode ICD-10.
 * Obat tidak dikelola di sini karena resep teks bebas dan manajemen stok ditunda.
 */
class DataMasterController extends Controller
{
    public const MASTER = ['poli', 'dokter', 'layanan', 'icd10'];

    private const JUDUL = [
        'poli' => 'Poli',
        'dokter' => 'Dokter',
        'layanan' => 'Layanan & tarif',
        'icd10' => 'Kode ICD-10',
    ];

    public function index(string $master): View
    {
        $model = $this->model($master);
        $query = $model::query();

        if ($master === 'dokter') {
            $query->with(['user', 'poli'])->withCount(['visits', 'schedules']);
        }

        return view('admin.data-master.index', [
            'master' => $master,
            'judul' => self::JUDUL[$master],
            'kolom' => $this->kolom($master),
            'items' => $query->orderBy('id')->paginate(15)->withQueryString(),
            'fields' => $this->fields($master, null),
        ]);
    }

    public function create(string $master): View
    {
        $model = $this->model($master);

        return view('admin.data-master.form', [
            'master' => $master,
            'judul' => self::JUDUL[$master],
            'item' => new $model,
            'fields' => $this->fields($master, null),
        ]);
    }

    public function store(Request $request, string $master): RedirectResponse
    {
        $model = $this->model($master);
        $item = $model::create($this->validasi($request, $master, null));

        ActivityLog::catat('data_master_tambah', 'Admin menambah data '.self::JUDUL[$master].': '.$this->labelItem($master, $item), $item);

        return redirect()->route('admin.data-master.index', $master)
            ->with('sukses', self::JUDUL[$master].' berhasil ditambahkan.');
    }

    public function edit(string $master, int $id): View
    {
        $item = $this->model($master)::findOrFail($id);

        return view('admin.data-master.form', [
            'master' => $master,
            'judul' => self::JUDUL[$master],
            'item' => $item,
            'fields' => $this->fields($master, $item),
        ]);
    }

    public function update(Request $request, string $master, int $id): RedirectResponse
    {
        $item = $this->model($master)::findOrFail($id);
        $item->update($this->validasi($request, $master, $item));

        ActivityLog::catat('data_master_ubah', 'Admin mengubah data '.self::JUDUL[$master].': '.$this->labelItem($master, $item), $item);

        return redirect()->route('admin.data-master.index', $master)
            ->with('sukses', self::JUDUL[$master].' berhasil diperbarui.');
    }

    public function destroy(string $master, int $id): RedirectResponse
    {
        $item = $this->model($master)::findOrFail($id);

        if ($alasan = $this->alasanTidakBisaHapus($master, $item)) {
            return back()->with('peringatan', $alasan);
        }

        ActivityLog::catat('data_master_hapus', 'Admin menghapus data '.self::JUDUL[$master].': '.$this->labelItem($master, $item), $item);
        $item->delete();

        return redirect()->route('admin.data-master.index', $master)
            ->with('sukses', self::JUDUL[$master].' berhasil dihapus.');
    }

    private function model(string $master): string
    {
        return match ($master) {
            'poli' => Poli::class,
            'dokter' => Doctor::class,
            'layanan' => Service::class,
            'icd10' => Disease::class,
        };
    }

    /** Kolom tabel daftar: label + nilai teks per baris. */
    private function kolom(string $master): array
    {
        return match ($master) {
            'poli' => [
                ['label' => 'Nama', 'nilai' => fn (Poli $p) => $p->nama],
                ['label' => 'Deskripsi', 'nilai' => fn (Poli $p) => $p->deskripsi ?? '-'],
                ['label' => 'Status', 'nilai' => fn (Poli $p) => $p->is_active ? 'Aktif' : 'Nonaktif'],
            ],
            'dokter' => [
                ['label' => 'Nama', 'nilai' => fn (Doctor $d) => $d->user?->name ?? '-'],
                ['label' => 'Email', 'nilai' => fn (Doctor $d) => $d->user?->email ?? '-'],
                ['label' => 'Poli', 'nilai' => fn (Doctor $d) => $d->poli?->nama ?? '-'],
                ['label' => 'Spesialisasi', 'nilai' => fn (Doctor $d) => $d->spesialisasi ?? '-'],
                ['label' => 'Tarif konsultasi', 'nilai' => fn (Doctor $d) => 'Rp'.number_format((float) $d->tarif_konsultasi, 0, ',', '.')],
            ],
            'layanan' => [
                ['label' => 'Nama', 'nilai' => fn (Service $s) => $s->nama],
                ['label' => 'Kategori', 'nilai' => fn (Service $s) => $s->kategori ?? '-'],
                ['label' => 'Tarif', 'nilai' => fn (Service $s) => 'Rp'.number_format((float) $s->tarif, 0, ',', '.')],
                ['label' => 'Status', 'nilai' => fn (Service $s) => $s->is_active ? 'Aktif' : 'Nonaktif'],
            ],
            'icd10' => [
                ['label' => 'Kode', 'nilai' => fn (Disease $d) => $d->kode_icd10],
                ['label' => 'Nama penyakit', 'nilai' => fn (Disease $d) => $d->nama],
            ],
        };
    }

    /** Definisi field form. `user_id` hanya muncul saat menambah dokter baru. */
    private function fields(string $master, ?Model $item): array
    {
        return match ($master) {
            'poli' => [
                ['name' => 'nama', 'label' => 'Nama poli', 'type' => 'text', 'required' => true, 'max' => 100],
                ['name' => 'deskripsi', 'label' => 'Deskripsi', 'type' => 'textarea', 'required' => false],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'dokter' => array_values(array_filter([
                $item === null ? [
                    'name' => 'user_id', 'label' => 'Akun staf (role dokter)', 'type' => 'select', 'required' => true,
                    'placeholder' => 'Pilih akun staf',
                    'options' => User::query()->where('role', 'dokter')->whereDoesntHave('doctor')
                        ->orderBy('name')->get()
                        ->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])->all(),
                    'kosong' => 'Belum ada akun dokter tanpa profil. Buat dulu di menu Akun staf.',
                ] : null,
                [
                    'name' => 'poli_id', 'label' => 'Poli', 'type' => 'select', 'required' => true,
                    'placeholder' => 'Pilih poli',
                    'options' => Poli::query()->orderBy('nama')->pluck('nama', 'id')->all(),
                ],
                ['name' => 'no_str', 'label' => 'Nomor STR', 'type' => 'text', 'required' => false, 'max' => 50],
                ['name' => 'spesialisasi', 'label' => 'Spesialisasi', 'type' => 'text', 'required' => false, 'max' => 100],
                ['name' => 'tarif_konsultasi', 'label' => 'Tarif konsultasi (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => 500],
            ])),
            'layanan' => [
                ['name' => 'nama', 'label' => 'Nama layanan', 'type' => 'text', 'required' => true, 'max' => 150],
                ['name' => 'kategori', 'label' => 'Kategori', 'type' => 'text', 'required' => false, 'max' => 50],
                ['name' => 'tarif', 'label' => 'Tarif (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => 500],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox'],
            ],
            'icd10' => [
                ['name' => 'kode_icd10', 'label' => 'Kode ICD-10', 'type' => 'text', 'required' => true, 'max' => 10],
                ['name' => 'nama', 'label' => 'Nama penyakit', 'type' => 'text', 'required' => true, 'max' => 200],
            ],
        };
    }

    private function validasi(Request $request, string $master, ?Model $item): array
    {
        $aturan = match ($master) {
            'poli' => [
                'nama' => ['required', 'string', 'max:100', Rule::unique('polis', 'nama')->ignore($item?->id)],
                'deskripsi' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'dokter' => array_merge([
                'poli_id' => ['required', Rule::exists('polis', 'id')],
                'no_str' => ['nullable', 'string', 'max:50'],
                'spesialisasi' => ['nullable', 'string', 'max:100'],
                'tarif_konsultasi' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            ], $item === null ? [
                'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'dokter'), Rule::unique('doctors', 'user_id')],
            ] : []),
            'layanan' => [
                'nama' => ['required', 'string', 'max:150'],
                'kategori' => ['nullable', 'string', 'max:50'],
                'tarif' => ['required', 'numeric', 'min:0', 'max:999999999999'],
                'is_active' => ['nullable', 'boolean'],
            ],
            'icd10' => [
                'kode_icd10' => ['required', 'string', 'max:10', Rule::unique('diseases', 'kode_icd10')->ignore($item?->id)],
                'nama' => ['required', 'string', 'max:200'],
            ],
        };

        $data = $request->validate($aturan);

        // Checkbox tidak dikirim browser saat tidak dicentang.
        if (in_array($master, ['poli', 'layanan'], true)) {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }

    private function labelItem(string $master, Model $item): string
    {
        return match ($master) {
            'poli' => $item->nama,
            'dokter' => $item->user?->name ?? "dokter #{$item->id}",
            'layanan' => $item->nama,
            'icd10' => "{$item->kode_icd10} {$item->nama}",
        };
    }

    /** Data master yang sudah dipakai transaksi tidak boleh dihapus, cukup dinonaktifkan. */
    private function alasanTidakBisaHapus(string $master, Model $item): ?string
    {
        return match ($master) {
            'dokter' => $item->visits()->exists() || $item->schedules()->exists()
                ? 'Dokter masih punya jadwal atau kunjungan. Nonaktifkan akunnya lewat menu Akun staf.'
                : null,
            'poli' => $item->doctors()->exists() || $item->visits()->exists()
                ? 'Poli masih dipakai dokter atau kunjungan. Matikan centang Aktif lewat Ubah.'
                : null,
            'layanan' => $item->visitServices()->exists()
                ? 'Layanan sudah dipakai transaksi. Matikan centang Aktif lewat Ubah.'
                : null,
            'icd10' => $item->diagnoses()->exists()
                ? 'Kode ICD-10 sudah dipakai diagnosis rekam medis.'
                : null,
        };
    }
}
