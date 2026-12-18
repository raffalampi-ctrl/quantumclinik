<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_medical_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('severity', 24)->default('critical'); // critical, warning
            $table->string('category', 32)->default('allergy'); // allergy, medication, pathology, pregnancy
            $table->string('label', 160);
            $table->text('details')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'is_active']);
        });

        Schema::create('anamnesis_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->text('answers'); // Laravel encrypted:array cast (GDPR Art. 9)
            $table->string('signature_name', 160);
            $table->text('signature_data')->nullable();
            $table->boolean('privacy_accepted')->default(true);
            $table->timestamp('signed_at');
            $table->string('signed_ip', 45)->nullable();
            $table->string('source', 32)->default('pre_visit_link'); // pre_visit_link, in_clinic_tablet
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'signed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anamnesis_submissions');
        Schema::dropIfExists('patient_medical_alerts');
    }
};
