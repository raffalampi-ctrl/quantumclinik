<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('chair_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status', 32)->default('scheduled');
            $table->string('source', 32)->default('manual');
            $table->boolean('is_urgent')->default(false);
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('seated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'starts_at', 'ends_at']);
            $table->index(['clinic_id', 'doctor_id', 'starts_at']);
            $table->index(['clinic_id', 'chair_id', 'starts_at']);
            $table->index(['clinic_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE appointments
                ADD CONSTRAINT appointments_no_doctor_overlap
                EXCLUDE USING gist (
                    clinic_id WITH =,
                    doctor_id WITH =,
                    tstzrange(starts_at, ends_at, '[)') WITH &&
                )
                WHERE (status NOT IN ('cancelled', 'no_show'))
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE appointments
                ADD CONSTRAINT appointments_no_chair_overlap
                EXCLUDE USING gist (
                    clinic_id WITH =,
                    chair_id WITH =,
                    tstzrange(starts_at, ends_at, '[)') WITH &&
                )
                WHERE (status NOT IN ('cancelled', 'no_show'))
            SQL);
        }

        Schema::create('waitlist_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('preferred_doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('preferred_days')->nullable();
            $table->string('preferred_time_window', 32)->default('any'); // any, morning, afternoon
            $table->string('status', 32)->default('waiting'); // waiting, contacted, booked, expired, cancelled
            $table->boolean('is_urgent')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status', 'service_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
        Schema::dropIfExists('appointments');
    }
};
