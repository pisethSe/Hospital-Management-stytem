<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsuranceClaim extends Model
{
    protected $fillable = [
        'invoice_id', 'insurance_policy_id', 'claim_code',
        'claim_date', 'claimed_amount', 'approved_amount',
        'co_payment_amount', 'status', 'notes', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'claim_date' => 'date',
            'claimed_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'co_payment_amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function insurancePolicy(): BelongsTo
    {
        return $this->belongsTo(InsurancePolicy::class);
    }

    public static function generateClaimCode(): string
    {
        $last = self::orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->claim_code, 3)) + 1 : 1;

        return 'CLM'.str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}
