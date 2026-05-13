<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filing_pipelines', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('client_id');
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();

            $table->enum('filing_type', ['T2', 'T4', 'GST/HST', 'PST', 'WSIB']);

            $table->enum('current_stage', [
                'Not Started',
                'Document Collection',
                'In Review',
                'Manager Approval',
                'Filed',
                'Completed',
                'Rejected',
            ])->default('Not Started');

            // Append-only audit trail: [{stage, changed_at, changed_by, notes}]
            $table->json('stage_history')->nullable();

            $table->boolean('manager_approved')->default(false);
            $table->dateTime('manager_approved_at')->nullable();
            $table->uuid('manager_approved_by')->nullable();
            $table->foreign('manager_approved_by')->references('id')->on('users')->nullOnDelete();

            $table->date('due_date')->nullable();
            $table->date('filed_date')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('client_id');
            $table->index('filing_type');
            $table->index('current_stage');
            $table->index('due_date');
            $table->index(['client_id', 'filing_type']);
            $table->index(['current_stage', 'due_date']); // compliance alert scans
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('filing_pipelines');
    }
};
