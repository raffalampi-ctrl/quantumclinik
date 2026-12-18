<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->date('birth_date')->nullable();
            $table->string('fiscal_code', 32)->nullable()->index();
            $table->string('phone', 32)->nullable()->index();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->foreignId('preferred_doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('whatsapp_opt_in')->default(true);
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->string('billing_sdi_pec')->nullable();
            $table->unsignedSmallInteger('no_show_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'last_name', 'first_name']);
            $table->index(['clinic_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
