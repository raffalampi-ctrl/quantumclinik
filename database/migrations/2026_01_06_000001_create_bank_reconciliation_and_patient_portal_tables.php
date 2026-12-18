<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinics', function (Blueprint $table): void {
            $table->string('iban', 40)->nullable()->after('phone_landline');
            $table->string('stripe_connect_account_id', 120)->nullable()->after('iban');
            $table->boolean('stripe_connect_enabled')->default(false)->after('stripe_connect_account_id');
            $table->string('bank_feed_provider', 32)->default('csv_manual')->after('stripe_connect_enabled'); // csv_manual, fabrick, tink
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->string('portal_password')->nullable()->after('email');
            $table->boolean('portal_enabled')->default(false)->after('portal_password');
            $table->timestamp('portal_last_login_at')->nullable()->after('portal_enabled');
            $table->boolean('sts_opposition')->default(false)->after('privacy_accepted_at');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->boolean('is_traceable')->default(true)->after('method');
            $table->string('sts_status', 24)->default('ready')->after('is_traceable'); // ready, sent, opted_out, non_deductible
            $table->string('reconciliation_status', 24)->default('unreconciled')->after('sts_status'); // unreconciled, reconciled
            $table->timestamp('reconciled_at')->nullable()->after('reconciliation_status');
            $table->string('external_payment_id', 120)->nullable()->after('receipt_reference');
        });

        Schema::create('bank_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 32)->default('csv_import'); // csv_import, fabrick, tink, stripe_connect, mock
            $table->string('external_id', 120)->nullable();
            $table->date('booking_date')->index();
            $table->integer('amount_cents'); // importo netto accreditato in conto
            $table->unsignedInteger('fee_cents')->default(0); // commissioni POS / Stripe
            $table->string('channel', 32)->default('bank_transfer'); // bank_transfer, pos_batch, stripe, other
            $table->string('counterparty_name', 180)->nullable();
            $table->string('counterparty_iban', 40)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 24)->default('unmatched'); // unmatched, reconciled, ignored
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['clinic_id', 'status', 'booking_date']);
        });

        Schema::create('bank_transaction_payment', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bank_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('matched_amount_cents');
            $table->timestamps();

            $table->unique(['bank_transaction_id', 'payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transaction_payment');
        Schema::dropIfExists('bank_transactions');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'is_traceable',
                'sts_status',
                'reconciliation_status',
                'reconciled_at',
                'external_payment_id',
            ]);
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->dropColumn([
                'portal_password',
                'portal_enabled',
                'portal_last_login_at',
                'sts_opposition',
            ]);
        });

        Schema::table('clinics', function (Blueprint $table): void {
            $table->dropColumn([
                'iban',
                'stripe_connect_account_id',
                'stripe_connect_enabled',
                'bank_feed_provider',
            ]);
        });
    }
};
