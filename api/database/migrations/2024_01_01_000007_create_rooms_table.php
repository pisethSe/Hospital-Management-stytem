<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_no')->unique();
            $table->enum('room_type', ['general', 'semi_private', 'private', 'icu', 'emergency', 'general_ward', 'private_room', 'emergency_room', 'maternity_room', 'pediatric_room', 'operating_room'])->default('general');
            $table->decimal('daily_charge', 10, 2)->default(0);
            $table->string('floor')->nullable();
            $table->enum('status', ['available', 'occupied', 'maintenance', 'reserved', 'cleaning'])->default('available');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
