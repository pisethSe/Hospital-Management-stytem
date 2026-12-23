<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('queue_number');
            $table->enum('category', ['general', 'follow_up', 'emergency', 'vip'])->default('general');
            $table->enum('status', ['waiting', 'called', 'in_consultation', 'done', 'skipped', 'in_service', 'cancelled'])->default('waiting');
            $table->integer('priority')->default(0);
            $table->date('queue_date');
            $table->time('called_at')->nullable();
            $table->time('started_at')->nullable();
            $table->time('completed_at')->nullable();
            $table->string('counter_no')->nullable();
            $table->timestamps();

            $table->index(['queue_date', 'status']);
            $table->index(['doctor_id', 'queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_tickets');
    }
};
