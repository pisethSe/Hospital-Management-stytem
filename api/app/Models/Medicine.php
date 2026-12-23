<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use Auditable;

    protected $fillable = [
        'medicine_code', 'medicine_name', 'category', 'manufacturer',
        'dosage_form', 'strength', 'unit_price', 'stock_qty', 'reorder_level',
        'expiry_date', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'expiry_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock_qty <= $this->reorder_level;
    }

    public static function generateMedicineCode(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->medicine_code, 3)) + 1 : 1;

        return 'MED'.str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
