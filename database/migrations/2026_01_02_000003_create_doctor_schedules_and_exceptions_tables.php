<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('default_chair_id')->nullable()->constrained('chairs')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 (Mon) .. 7 (Sun) ISO-8601
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5); // HH:MM
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['clinic_id', 'user_id', 'day_of_week']);
        });

        Schema::create('schedule_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('chair_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 32); // time_off, clinic_closed, emergency_buffer, blocked
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedSmallInteger('auto_release_hours_before')->nullable();
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'starts_at', 'ends_at']);
            $table->index(['clinic_id', 'type', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('doctor_schedules');
    }
};
