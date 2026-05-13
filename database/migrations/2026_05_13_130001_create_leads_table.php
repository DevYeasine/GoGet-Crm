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
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('company_name')->nullable();

            $table->enum('stage', [
                'New', 'Contacted', 'Qualified',
                'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost',
            ])->default('New');

            $table->unsignedTinyInteger('probability')->default(0);
            $table->string('pipeline_type', 100)->default('B2B');

            $table->uuid('assigned_to');
            $table->foreign('assigned_to')->references('id')->on('users')->cascadeOnDelete();

            $table->uuid('converted_to_client_id')->nullable();
            $table->foreign('converted_to_client_id')->references('id')->on('clients')->nullOnDelete();

            $table->string('source', 100)->nullable();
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
