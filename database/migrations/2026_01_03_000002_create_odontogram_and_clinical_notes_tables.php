<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odontogram_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('tooth_fdi', 4); // FDI: 11-48 permanenti, 51-85 decidui
            $table->string('surface', 16)->default('whole'); // whole, O, M, D, V, L, root
            $table->string('condition', 32); // healthy, caries, filling, crown, implant, missing, endodontics, planned
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'tooth_fdi']);
        });

        Schema::create('clinical_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body'); // Laravel encrypted cast (GDPR Art. 9)
            $table->string('raw_audio_path')->nullable();
            $table->text('ai_transcript')->nullable(); // Laravel encrypted cast
            $table->string('handover_task_text', 500)->nullable();
            $table->timestamp('handover_completed_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical_notes');
        Schema::dropIfExists('odontogram_entries');
    }
};
