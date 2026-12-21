<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    public const STATUS = ['menunggu', 'disiapkan', 'selesai'];

    /** Status yang masih menunggu dikerjakan apoteker. */
    public const STATUS_AKTIF = ['menunggu', 'disiapkan'];

    /** Jendela hari kunjungan untuk daftar resep masuk, statistik, dan scan serah obat. */
    public const JENDELA_HARI = 7;

    protected $attributes = ['status' => 'menunggu'];

    protected $fillable = ['visit_id', 'doctor_id', 'apoteker_id', 'status', 'catatan', 'diserahkan_at'];

    protected function casts(): array
    {
        return ['diserahkan_at' => 'datetime'];
    }

    /** Batasi ke resep dari kunjungan yang tercatat dalam JENDELA_HARI terakhir. */
    public function scopeDalamJendela(Builder $query): void
    {
        $query->whereHas(
            'visit',
            fn (Builder $visit) => $visit->whereDate('tgl_kunjungan', '>=', today()->subDays(self::JENDELA_HARI))
        );
    }

    /**
     * Angka kartu statistik apoteker (dashboard & daftar resep). Semua hitungan
     * memakai jendela JENDELA_HARI yang sama dengan daftar "aktif", supaya kartu
     * dan daftar tidak saling bertentangan.
     *
     * @return array{total: int, menunggu: int, disiapkan: int, selesai_hari_ini: int}
     */
    public static function statistik(): array
    {
        $dalamJendela = static fn (): Builder => static::query()->dalamJendela();

        return [
            'total' => $dalamJendela()->count(),
            'menunggu' => $dalamJendela()->where('status', 'menunggu')->count(),
            'disiapkan' => $dalamJendela()->where('status', 'disiapkan')->count(),
            'selesai_hari_ini' => static::query()
                ->where('status', 'selesai')
                ->whereDate('diserahkan_at', today())
                ->count(),
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function apoteker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'apoteker_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(MedicineStockMovement::class);
    }
}
