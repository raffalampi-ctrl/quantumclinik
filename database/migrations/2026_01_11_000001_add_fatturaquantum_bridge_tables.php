<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table): void {
            $table->boolean('fq_enabled')->default(true)->after('bank_feed_provider');
            $table->string('fq_driver', 24)->default('mock')->after('fq_enabled');
            $table->string('fq_web_url', 255)->default('http://localhost:5174')->after('fq_driver');
            $table->string('fq_api_url', 255)->default('http://localhost:4000')->after('fq_web_url');
            $table->text('fq_api_key')->nullable()->after('fq_api_url');
            $table->text('fq_webhook_secret')->nullable()->after('fq_api_key');
        });

        Schema::create('quantum_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 16)->default('active'); // active | passive
            $table->string('document_type', 16)->default('TD01'); // TD01 | TD24 | RIC-SAN
            $table->string('external_invoice_id', 80)->nullable();
            $table->string('invoice_number', 64);
            $table->string('counterparty_name', 160);
            $table->string('counterparty_vat', 32)->nullable();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->unsignedInteger('net_cents')->default(0);
            $table->unsignedInteger('vat_cents')->default(0);
            $table->unsignedInteger('gross_cents')->default(0);
            $table->string('sdi_status', 40)->default('synced');
            $table->boolean('is_paid')->default(false);
            $table->timestamp('paid_at')->nullable();
            $table->string('source_type', 32)->nullable(); // payment | purchase_order | manual
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'direction', 'issue_date']);
            $table->index(['clinic_id', 'source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quantum_invoices');

        Schema::table('clinics', function (Blueprint $table): void {
            $table->dropColumn([
                'fq_enabled',
                'fq_driver',
                'fq_web_url',
                'fq_api_url',
                'fq_api_key',
                'fq_webhook_secret',
            ]);
        });
    }
};
