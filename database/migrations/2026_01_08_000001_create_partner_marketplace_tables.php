<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name', 160);
            $table->string('contact_name', 120);
            $table->string('contact_email', 160);
            $table->string('contact_phone', 40)->nullable();
            $table->string('vat_number', 32)->nullable();
            $table->string('title', 180);
            $table->string('tagline', 220);
            $table->text('description');
            $table->string('category', 40)->default('conservativa');
            $table->string('placement_tier', 24)->default('standard');
            $table->string('status', 24)->default('pending_review');
            $table->string('badge_label', 60)->nullable();
            $table->string('promo_code', 50)->nullable();
            $table->string('cta_label', 60)->default('Richiedi Campione / Demo');
            $table->string('cta_url', 255)->nullable();
            $table->string('product_sku', 64)->nullable();
            $table->unsignedInteger('indicative_price_cents')->nullable();
            $table->string('banner_path')->nullable();
            $table->string('accent_color', 24)->default('teal');
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->unsignedInteger('monthly_fee_eur')->default(99);
            $table->unsignedInteger('impressions_count')->default(0);
            $table->unsignedInteger('clicks_count')->default(0);
            $table->unsignedInteger('leads_count')->default(0);
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['status', 'placement_tier']);
            $table->index(['category', 'status']);
        });

        Schema::create('partner_leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('partner_campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clinic_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('doctor_or_clinic_name', 160);
            $table->string('contact_email', 160);
            $table->string('contact_phone', 40)->nullable();
            $table->string('request_type', 24)->default('sample');
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('new');
            $table->timestamps();

            $table->index(['partner_campaign_id', 'created_at']);
            $table->index(['clinic_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_leads');
        Schema::dropIfExists('partner_campaigns');
    }
};
