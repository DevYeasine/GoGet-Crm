<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Contact info — frontend uses contact_name; name is the canonical column
            $table->string('name')->nullable();
            $table->string('contact_name', 255)->nullable(); // alias / display name
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('company_name')->nullable();
            $table->string('lead_type', 100)->nullable();   // 'Individual' | 'Business'

            // Pipeline stage — all values the frontend uses across Hot + Cold pipelines
            $table->string('stage', 100)->default('New Lead');

            $table->unsignedTinyInteger('probability')->default(0);
            $table->string('pipeline_type', 100)->default('Hot Lead'); // 'Hot Lead' | 'Cold Lead'

            // Assignment (nullable — frontend may omit)
            $table->uuid('assigned_to')->nullable();
            $table->foreign('assigned_to')->references('id')->on('users')->nullOnDelete();

            $table->uuid('converted_to_client_id')->nullable();
            $table->foreign('converted_to_client_id')->references('id')->on('clients')->nullOnDelete();

            // Source / categorisation
            $table->string('source', 100)->nullable();       // internal alias
            $table->string('lead_source', 100)->nullable();  // frontend-facing field
            $table->string('referral_source', 255)->nullable();

            // Services & value
            $table->json('services_interested')->nullable();
            $table->decimal('estimated_value', 12, 2)->nullable();
            $table->string('urgency', 100)->nullable();
            $table->date('next_follow_up')->nullable();

            // Freeform fields
            $table->text('notes')->nullable();
            $table->text('lost_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('stage');
            $table->index('assigned_to');
            $table->index('pipeline_type');
            $table->index(['stage', 'assigned_to']);
            $table->index(['deleted_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
