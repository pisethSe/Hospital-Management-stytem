<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabTest extends Model
{
    protected $fillable = [
        'test_code', 'test_name', 'category', 'price',
        'normal_range', 'unit', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function labOrderItems(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public static function generateTestCode(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->test_code, 3)) + 1 : 1;

        return 'LT-'.str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
