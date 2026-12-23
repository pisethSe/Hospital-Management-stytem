<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->enum('status', ['active', 'inactive', 'admitted', 'discharged', 'emergency', 'deceased'])
                ->default('active')
                ->after('blood_status');
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->enum('visit_type', ['opd', 'ipd', 'emergency', 'follow_up'])
                ->default('opd')
                ->after('visit_code');
            $table->enum('consultation_status', ['waiting', 'in_progress', 'completed', 'referred', 'admitted'])
                ->default('waiting')
                ->after('status');
        });

        Schema::table('queue_tickets', function (Blueprint $table) {
            $table->enum('priority_level', ['low', 'normal', 'high', 'urgent', 'critical'])
                ->default('normal')
                ->after('priority');
        });
    }

    public function down(): void
    {
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn('status'));
        Schema::table('visits', fn (Blueprint $table) => $table->dropColumn(['visit_type', 'consultation_status']));
        Schema::table('queue_tickets', fn (Blueprint $table) => $table->dropColumn('priority_level'));
    }
};
