<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('legal_name');
            $table->string('operating_name')->nullable();
            $table->string('business_number', 50)->unique();
            $table->string('email')->unique();
            $table->string('phone', 30);

            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 50)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('country', 100)->default('Canada');

            $table->enum('status', ['Active', 'Inactive', 'Pending'])->default('Pending');

            $table->uuid('assigned_to');
            $table->foreign('assigned_to')->references('id')->on('users')->cascadeOnDelete();

            // converted_from_lead_id FK added in 2026_05_13_130003 after leads table exists
            $table->uuid('converted_from_lead_id')->nullable()->index();

            // Encrypted at-rest via Laravel Crypt — stored as text blobs
            $table->text('safe_tax_number')->nullable();
            $table->text('safe_incorporation_number')->nullable();
            $table->text('safe_credentials')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('assigned_to');
            $table->index(['status', 'assigned_to']);
            $table->index(['deleted_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
