<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembatalanJanji extends Model
{
    public const STATUS = ['menunggu', 'disetujui', 'ditolak'];

    protected $table = 'pembatalan_janji';

    protected $attributes = [
        'status' => 'menunggu',
    ];

    protected $fillable = [
        'visit_id', 'patient_id', 'user_id', 'alasan', 'status',
        'catatan_petugas', 'diproses_oleh', 'diproses_at',
    ];

    protected function casts(): array
    {
        return ['diproses_at' => 'datetime'];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
