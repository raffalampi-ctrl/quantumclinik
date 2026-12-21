<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table): void {
            $table->string('google_review_url')->nullable()->after('fq_webhook_secret');
        });

        // 1. Ponte Studio Dentistico <-> Laboratorio Odontotecnico (Prescrizioni Protesiche & MDR UE 2017/745)
        Schema::create('lab_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_clinic_id')->nullable()->constrained('clinics')->nullOnDelete();
            $table->string('lab_name', 160);
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_code', 40)->unique();
            $table->string('work_type', 120);
            $table->string('teeth_fdi', 120)->nullable();
            $table->string('shade_vita', 32)->nullable();
            $table->string('material', 120)->nullable();
            $table->string('status', 32)->default('requested'); // requested, received, cad_cam, ceramic, quality_check, shipped, delivered
            $table->date('try_in_date')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('mdr_udi_lot', 80)->nullable();
            $table->timestamp('mdr_conformity_issued_at')->nullable();
            $table->foreignId('quantum_invoice_id')->nullable()->constrained('quantum_invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
            $table->index(['lab_clinic_id', 'status']);
        });

        // 2. Consensi Informati & Preventivi con Firma Digitale Touch/Tablet
        Schema::create('digital_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('treatment_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('consent_type', 60); // implantology, endodontics, orthodontics, extraction, gdpr_privacy, treatment_plan
            $table->string('title', 180);
            $table->text('body_text');
            $table->string('status', 24)->default('pending'); // pending, signed
            $table->longText('signature_data')->nullable();
            $table->string('signer_name', 160)->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_ip', 64)->nullable();
            $table->string('document_hash', 64)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'status']);
        });

        // 3. Ricette & Istruzioni Post-Intervento
        Schema::create('prescriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('template_key', 60)->nullable();
            $table->string('title', 180);
            $table->json('medications');
            $table->text('post_op_instructions')->nullable();
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id']);
        });

        // 4. Registro Sterilizzazione Autoclave
        Schema::create('sterilization_cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('autoclave_name', 120);
            $table->string('cycle_number', 60);
            $table->string('program_name', 120);
            $table->decimal('temperature_c', 5, 1)->default(134.0);
            $table->decimal('pressure_bar', 4, 2)->default(2.10);
            $table->unsignedSmallInteger('duration_minutes')->default(45);
            $table->boolean('chemical_indicator_passed')->default(true);
            $table->boolean('biological_test_passed')->default(true);
            $table->string('barcode_label', 80);
            $table->text('notes')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at');
            $table->timestamps();

            $table->index(['clinic_id', 'executed_at']);
        });

        // 5. Tracciabilità Lotti Impianti & Dispositivi Impantabili
        Schema::create('implant_lot_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sterilization_cycle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('brand', 120);
            $table->string('model', 120);
            $table->string('lot_number', 80);
            $table->string('udi_code', 120)->nullable();
            $table->string('tooth_fdi', 16)->nullable();
            $table->date('expiry_date')->nullable();
            $table->timestamp('implanted_at');
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id']);
        });

        // 6. Media Clinici: Foto Prima/Dopo & Radiografie con Annotazioni Interattive
        Schema::create('clinical_media_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('media_type', 32); // before_photo, after_photo, radiograph
            $table->string('pair_label', 120)->nullable();
            $table->string('title', 160);
            $table->string('file_path');
            $table->string('mime_type', 80)->default('image/svg+xml');
            $table->json('annotations')->nullable();
            $table->date('taken_at');
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id', 'media_type']);
        });

        // 7. Checklist Sala & Poltrona per Assistente alla Poltrona (ASO)
        Schema::create('chair_prep_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('chair_disinfected')->default(false);
            $table->boolean('sterile_kit_verified')->default(false);
            $table->boolean('consent_verified')->default(false);
            $table->boolean('radiograph_ready')->default(false);
            $table->string('sterilization_barcode', 80)->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'appointment_id']);
        });

        // 8. Rateizzazione Piani di Cura
        Schema::create('installment_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('treatment_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->unsignedInteger('total_cents');
            $table->unsignedInteger('deposit_cents')->default(0);
            $table->unsignedTinyInteger('installments_count');
            $table->string('provider', 40)->default('studio_internal'); // studio_internal, pagodil, klarna
            $table->string('status', 24)->default('active'); // active, completed, cancelled
            $table->timestamps();

            $table->index(['clinic_id', 'patient_id']);
        });

        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number');
            $table->unsignedInteger('amount_cents');
            $table->date('due_date');
            $table->string('status', 24)->default('pending'); // pending, paid, overdue
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'status', 'due_date']);
        });

        // 9. Motore Richiami Automatici (Recall 6 mesi & Preventivi in sospeso)
        Schema::create('recall_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 40); // hygiene_6m, pending_quote, ortho_check
            $table->string('channel', 24)->default('whatsapp'); // whatsapp, voice_ai, email
            $table->string('status', 24)->default('pending'); // pending, sent, booked, dismissed
            $table->text('message_preview');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });

        // 10. Recensioni Google Automatiche Post-Visita
        Schema::create('review_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 24)->default('sent'); // sent, rated_positive, rated_private_alert
            $table->unsignedTinyInteger('rating')->nullable(); // 1..5
            $table->text('feedback_comment')->nullable();
            $table->boolean('redirected_to_google')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_requests');
        Schema::dropIfExists('recall_entries');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('installment_plans');
        Schema::dropIfExists('chair_prep_checklists');
        Schema::dropIfExists('clinical_media_items');
        Schema::dropIfExists('implant_lot_records');
        Schema::dropIfExists('sterilization_cycles');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('digital_consents');
        Schema::dropIfExists('lab_orders');

        Schema::table('clinics', function (Blueprint $table): void {
            $table->dropColumn('google_review_url');
        });
    }
};
