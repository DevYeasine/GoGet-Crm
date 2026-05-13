<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_drafts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('client_id')->nullable();
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();

            $table->uuid('filing_pipeline_id')->nullable();
            $table->foreign('filing_pipeline_id')->references('id')->on('filing_pipelines')->nullOnDelete();

            $table->string('task_id')->nullable();

            $table->string('subject');
            $table->text('body');

            $table->enum('status', ['draft', 'sent', 'cancelled'])->default('draft');
            $table->timestamp('sent_at')->nullable();

            $table->uuid('sent_by')->nullable();
            $table->foreign('sent_by')->references('id')->on('users')->nullOnDelete();

            $table->string('recipient_email');
            $table->json('cc_emails')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('client_id');
            $table->index(['status', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_drafts');
    }
};
