<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->unique();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->decimal('coverage_percentage', 5, 2)->default(0);
            $table->text('terms')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('insurance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_provider_id')->constrained()->cascadeOnDelete();
            $table->string('policy_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('coverage_limit', 12, 2)->default(0);
            $table->decimal('co_payment_percentage', 5, 2)->default(0);
            $table->enum('status', ['active', 'expired', 'cancelled', 'pending_claim', 'approved', 'rejected', 'partially_covered'])->default('active');
            $table->timestamps();

            $table->index(['patient_id', 'status']);
        });

        Schema::create('insurance_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('insurance_policy_id')->constrained()->cascadeOnDelete();
            $table->string('claim_code')->unique();
            $table->date('claim_date');
            $table->decimal('claimed_amount', 12, 2)->default(0);
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->decimal('co_payment_amount', 12, 2)->default(0);
            $table->enum('status', ['submitted', 'under_review', 'approved', 'rejected', 'paid', 'pending_claim', 'partially_covered'])->default('submitted');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurance_claims');
        Schema::dropIfExists('insurance_policies');
        Schema::dropIfExists('insurance_providers');
    }
};
