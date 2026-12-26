<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Preventivatore Multi-Opzione alla Poltrona (Base / Consigliato / Premium)
        Schema::create('multi_option_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('teeth_fdi', 120)->nullable();
            $table->string('status', 24)->default('presented'); // presented, accepted, declined
            $table->string('selected_tier', 24)->nullable(); // base, recommended, premium
            $table->unsignedTinyInteger('selected_installments')->default(6);
            $table->json('options');
            $table->longText('accepted_signature_data')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('treatment_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('installment_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('digital_consent_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });

        // 2. Importatore Guidato da Vecchi Gestionali (OrisDent, XDent, AlfaDocs, Excel/CSV)
        Schema::create('import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_system', 60); // orisdent, xdent, alfadocs, excel_csv
            $table->string('entity_type', 32); // patients, services
            $table->string('file_name', 180);
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_imported')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);
            $table->text('summary_notes')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'created_at']);
        });

        // 3. Chat Interna GDPR Cifrata Studio <-> Laboratorio & Studio <-> Paziente
        Schema::create('secure_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('thread_type', 24); // lab_order, patient
            $table->foreignId('lab_order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('sender_type', 24); // staff, lab, patient
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 160);
            $table->text('body');
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'thread_type', 'created_at']);
            $table->index(['lab_order_id', 'created_at']);
            $table->index(['patient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secure_messages');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('multi_option_quotes');
    }
};
