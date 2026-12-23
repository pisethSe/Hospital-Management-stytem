<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    protected $fillable = [
        'visit_id', 'patient_id', 'doctor_id', 'diagnosis', 'treatment_plan',
        'findings', 'recommendations', 'temperature', 'blood_pressure_systolic',
        'blood_pressure_diastolic', 'pulse_rate', 'weight', 'height',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'blood_pressure_systolic' => 'decimal:1',
            'blood_pressure_diastolic' => 'decimal:1',
            'pulse_rate' => 'decimal:1',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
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
}
