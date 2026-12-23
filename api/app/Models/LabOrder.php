<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrder extends Model
{
    protected $fillable = [
        'visit_id', 'patient_id', 'doctor_id', 'order_code',
        'status', 'order_date', 'result_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'result_date' => 'date',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public static function generateOrderCode(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->order_code, 3)) + 1 : 1;

        return 'LO-'.str_pad($number, 5, '0', STR_PAD_LEFT);
    }
}
