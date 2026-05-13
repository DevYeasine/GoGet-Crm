<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('client_id');
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();

            $table->uuid('filing_pipeline_id')->nullable();
            $table->foreign('filing_pipeline_id')->references('id')->on('filing_pipelines')->nullOnDelete();

            $table->enum('type', ['missing_info', 'approaching_deadline', 'overdue', 'risk', 'manual']);
            $table->enum('severity', ['low', 'medium', 'high', 'critical']);

            $table->string('title');
            $table->text('description');
            $table->date('due_date')->nullable();

            $table->enum('status', ['active', 'acknowledged', 'resolved', 'dismissed'])->default('active');

            $table->uuid('acknowledged_by')->nullable();
            $table->foreign('acknowledged_by')->references('id')->on('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();

            $table->uuid('resolved_by')->nullable();
            $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();

            $table->string('triggered_by'); // job class name or user description

            $table->timestamps();

            $table->index('client_id');
            $table->index('status');
            $table->index('severity');
            $table->index('filing_pipeline_id');
            $table->index(['status', 'severity']);         // active+critical queries
            $table->index(['client_id', 'status']);        // compliance summary
            $table->index(['type', 'status']);             // deduplication checks in jobs
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_alerts');
    }
};
