<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'prescription_id', 'medicine_id', 'dosage', 'frequency',
        'duration', 'quantity', 'unit_price', 'instructions', 'is_dispensed',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'is_dispensed' => 'boolean',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function getTotalAttribute(): float
    {
        return $this->unit_price * $this->quantity;
    }
}
