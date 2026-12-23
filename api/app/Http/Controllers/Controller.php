<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    // Patient and clinician are fixed by the chosen clinical encounter.
    protected function checkEncounter(array $data): void
    {
        if (isset($data['visit_id'])) {
            $encounter = Visit::findOrFail($data['visit_id']);
            $field = 'visit_id';
        } else {
            $encounter = Admission::findOrFail($data['admission_id']);
            $field = 'admission_id';
        }
        if ($data['patient_id'] != $encounter->patient_id || $data['doctor_id'] != $encounter->doctor_id) {
            throw ValidationException::withMessages([$field => 'Patient and doctor must match the selected encounter.']);
        }
    }

    protected function perPage(Request $request, int $default = 10): int
    {
        $user = $request->user();
        if (! $user || ! $user->ux_settings) {
            return $default;
        }
        $settings = json_decode($user->ux_settings, true);

        return (int) ($settings['rows_per_page'] ?? $default);
    }
}
