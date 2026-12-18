<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('company_legal_name', 160)->default('QuantumClinik S.r.l.');
            $table->string('vat_number', 32)->nullable();
            $table->string('billing_email', 160)->default('amministrazione@quantumclinik.test');
            $table->string('bank_account_holder', 160)->default('QuantumClinik S.r.l.');
            $table->string('iban', 42)->nullable();
            $table->string('bic_swift', 24)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->boolean('stripe_platform_enabled')->default(true);
            $table->string('stripe_publishable_key_hint', 64)->nullable();
            $table->string('stripe_account_label', 120)->default('QuantumClinik Platform Account (Mock Locale)');
            $table->string('invoice_prefix', 24)->default('ADV-QC');
            $table->timestamps();
        });

        Schema::table('partner_campaigns', function (Blueprint $table): void {
            $table->string('target_audience', 32)->default('all')->after('category');
            $table->string('payment_method', 24)->default('stripe')->after('monthly_fee_eur');
            $table->string('payment_status', 32)->default('unpaid')->after('payment_method');
            $table->unsignedInteger('paid_amount_cents')->default(0)->after('payment_status');
            $table->string('payment_reference', 80)->nullable()->after('paid_amount_cents');
            $table->timestamp('paid_at')->nullable()->after('payment_reference');
        });

        Schema::table('clinics', function (Blueprint $table): void {
            $table->string('facility_type', 32)->default('dental_clinic')->after('slug');
            $table->json('enabled_modules')->nullable()->after('ai_settings');
        });
    }

    public function down(): void
    {
        Schema::table('clinics', function (Blueprint $table): void {
            $table->dropColumn(['facility_type', 'enabled_modules']);
        });

        Schema::table('partner_campaigns', function (Blueprint $table): void {
            $table->dropColumn([
                'target_audience',
                'payment_method',
                'payment_status',
                'paid_amount_cents',
                'payment_reference',
                'paid_at',
            ]);
        });

        Schema::dropIfExists('platform_settings');
    }
};
