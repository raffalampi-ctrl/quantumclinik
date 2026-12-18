<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_calls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('retell'); // retell, mock, vapi, elevenlabs
            $table->string('external_call_id', 120)->unique();
            $table->string('caller_phone', 32)->index();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 16)->default('inbound'); // inbound, outbound
            $table->string('outcome', 32)->default('info'); // booked, rescheduled, cancelled, escalated, callback_required, info, missed
            $table->string('triage_level', 24)->default('routine'); // routine, urgent, emergency
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->text('summary_ai')->nullable();
            $table->longText('transcript')->nullable(); // Laravel encrypted cast (GDPR)
            $table->string('recording_path')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('callback_resolved_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'outcome', 'started_at']);
            $table->index(['clinic_id', 'triage_level']);
        });

        Schema::create('voice_usage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('voice_call_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('billable_seconds')->default(0);
            $table->string('billing_period', 7)->index(); // YYYY-MM
            $table->timestamp('reported_to_stripe_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'billing_period']);
            $table->index(['clinic_id', 'billing_period']);
        });

        Schema::create('patient_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 24)->default('whatsapp'); // whatsapp, sms, email
            $table->string('driver', 32)->default('mock'); // mock, meta_whatsapp, twilio_sms
            $table->string('template', 64)->default('booking_confirmation');
            $table->string('recipient', 64);
            $table->text('body');
            $table->string('status', 24)->default('sent'); // queued, sent, failed
            $table->string('external_id', 120)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'template', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_messages');
        Schema::dropIfExists('voice_usage_records');
        Schema::dropIfExists('voice_calls');
    }
};
