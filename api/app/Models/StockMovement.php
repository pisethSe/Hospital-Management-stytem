<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'medicine_id',
        'type',
        'quantity',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'unit_cost',
        'reference_type',
        'reference_id',
        'performed_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
            'unit_cost' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->type) {
            'in' => 'success',
            'out' => 'danger',
            'adjustment' => 'warning',
            'return' => 'info',
            'expired' => 'secondary',
            'damaged' => 'dark',
            default => 'primary',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'in' => 'Stock In',
            'out' => 'Stock Out',
            'adjustment' => 'Adjustment',
            'return' => 'Return',
            'expired' => 'Expired',
            'damaged' => 'Damaged',
            default => ucfirst($this->type),
        };
    }
}
