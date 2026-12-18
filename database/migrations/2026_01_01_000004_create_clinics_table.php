<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone_landline', 32)->nullable();
            $table->string('ai_virtual_phone', 32)->nullable()->index();
            $table->string('address')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->string('timezone', 64)->default('Europe/Rome');
            $table->json('opening_hours')->nullable();
            $table->json('ai_settings')->nullable();
            $table->unsignedSmallInteger('recording_retention_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
