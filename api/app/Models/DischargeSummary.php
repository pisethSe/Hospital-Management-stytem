<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DischargeSummary extends Model
{
    protected $fillable = [
        'admission_id', 'patient_id', 'doctor_id', 'final_diagnosis', 'treatment_given',
        'condition_at_discharge', 'discharge_instructions', 'follow_up_instructions',
        'follow_up_date', 'medications_on_discharge', 'progress_notes',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
