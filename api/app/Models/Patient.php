<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use Auditable;
    use SoftDeletes;

    protected $fillable = [
        'patient_code', 'first_name', 'last_name', 'date_of_birth', 'gender',
        'blood_group', 'phone', 'email', 'address', 'city', 'state', 'zip_code',
        'emergency_contact_name', 'emergency_contact_phone', 'insurance_provider',
        'insurance_number', 'allergies', 'medical_history', 'blood_status', 'status',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }

    public function admissions(): HasMany
    {
        return $this->hasMany(Admission::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function allergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class);
    }

    public function chronicDiseases(): HasMany
    {
        return $this->hasMany(PatientChronicDisease::class);
    }

    public function dischargeSummaries(): HasMany
    {
        return $this->hasMany(DischargeSummary::class);
    }

    public function progressNotes(): HasMany
    {
        return $this->hasMany(ProgressNote::class);
    }

    public static function generatePatientCode(): string
    {
        $last = self::withTrashed()->orderBy('id', 'desc')->first();
        $number = $last ? intval(substr($last->patient_code, 3)) + 1 : 1;

        return 'PT-'.str_pad($number, 5, '0', STR_PAD_LEFT);
    }
}
