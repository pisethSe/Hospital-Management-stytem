<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('diagnosis');
            $table->text('treatment_plan')->nullable();
            $table->text('findings')->nullable();
            $table->text('recommendations')->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->decimal('blood_pressure_systolic', 4, 1)->nullable();
            $table->decimal('blood_pressure_diastolic', 4, 1)->nullable();
            $table->decimal('pulse_rate', 4, 1)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->decimal('height', 5, 2)->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};
