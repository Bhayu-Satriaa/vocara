<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $attributes = ['status' => 'belum_bayar'];

    protected $fillable = [
        'visit_id', 'kasir_id', 'nomor_kwitansi', 'total_jasa', 'total_obat',
        'total_bayar', 'jumlah_bayar', 'metode', 'status', 'dibayar_at',
    ];

    protected function casts(): array
    {
        return [
            'total_jasa' => 'decimal:2',
            'total_obat' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'jumlah_bayar' => 'decimal:2',
            'dibayar_at' => 'datetime',
        ];
    }

    /**
     * Pastikan kunjungan punya baris pembayaran. Nominal dihitung sekali saat baris
     * dibuat: jasa dari visit_services (kalau ada) atau tarif konsultasi dokter, obat
     * dari prescription_items (harga saat transaksi).
     */
    public static function pastikan(Visit $visit): self
    {
        if ($payment = $visit->payment()->first()) {
            return $payment;
        }

        $visit->loadMissing(['doctor', 'services', 'prescription.items']);

        $totalJasa = (float) $visit->services->sum(fn (VisitService $s) => (float) $s->harga * $s->qty);
        if ($totalJasa <= 0) {
            $totalJasa = (float) ($visit->doctor?->tarif_konsultasi ?? 0);
        }

        $totalObat = (float) ($visit->prescription?->items
            ->sum(fn (PrescriptionItem $i) => (float) $i->harga * $i->jumlah) ?? 0);

        return static::firstOrCreate(['visit_id' => $visit->id], [
            'nomor_kwitansi' => 'KW-'.now()->format('Ymd').'-'.str_pad((string) $visit->id, 6, '0', STR_PAD_LEFT),
            'total_jasa' => $totalJasa,
            'total_obat' => $totalObat,
            'total_bayar' => $totalJasa + $totalObat,
            'status' => 'belum_bayar',
        ]);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function lunas(): bool
    {
        return $this->status === 'lunas';
    }
}
