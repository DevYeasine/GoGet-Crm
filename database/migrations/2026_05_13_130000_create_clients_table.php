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

            // Identity
            $table->enum('client_type', ['Business', 'Individual'])->default('Business');
            $table->string('individual_type')->nullable();   // Employed, Self-Employed
            $table->string('business_type')->nullable();     // Corporation, Sole Prop, etc.
            $table->string('legal_name');
            $table->string('operating_name')->nullable();
            $table->string('industry')->nullable();

            // Contact info
            $table->string('primary_contact_name')->nullable();
            $table->string('contact_person_position')->nullable();
            $table->string('contact_person_email')->nullable();
            $table->string('contact_person_phone', 30)->nullable();
            $table->string('primary_email')->nullable();
            $table->string('primary_phone', 30)->nullable();
            $table->string('website')->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 50)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('country', 100)->default('Canada');
            $table->string('preferred_contact_method')->nullable();
            $table->string('preferred_office')->nullable();

            // Business / Tax numbers
            $table->string('business_number', 50)->nullable();
            $table->string('gst_hst_number')->nullable();
            $table->string('pst_number')->nullable();
            $table->string('payroll_number')->nullable();
            $table->string('corp_number_federal')->nullable();
            $table->string('corp_number_provincial')->nullable();
            $table->string('fiscal_year_end', 10)->nullable();   // e.g. 12-31
            $table->date('incorporation_date')->nullable();
            $table->unsignedSmallInteger('number_of_shareholders')->nullable();
            $table->unsignedInteger('number_of_employees')->default(0);

            // Financial info
            $table->string('annual_revenue')->nullable();
            $table->string('last_year_revenue')->nullable();
            $table->string('payroll_frequency')->nullable();
            $table->string('current_accounting_software')->nullable();
            $table->string('previous_accountant')->nullable();
            $table->text('outstanding_issues')->nullable();

            // Services & CRM
            $table->json('services_needed')->nullable();
            $table->string('special_requirements')->nullable();
            $table->string('lead_source')->nullable();
            $table->string('referral_source')->nullable();
            $table->string('urgency_level')->nullable();
            $table->date('desired_start_date')->nullable();
            $table->string('client_value_tier')->nullable();
            $table->json('onboarding_checklist')->nullable();

            // Status & assignment
            $table->enum('status', ['Active', 'Inactive', 'Pending', 'Onboarding', 'Archived'])->default('Onboarding');
            $table->uuid('assigned_to')->nullable()->index();

            // Converted from lead
            $table->uuid('converted_from_lead_id')->nullable()->index();

            // Encrypted sensitive fields (stored as text via Laravel Crypt)
            $table->text('safe_tax_number')->nullable();
            $table->text('safe_incorporation_number')->nullable();
            $table->text('safe_credentials')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index(['status', 'assigned_to']);
            $table->index(['deleted_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
