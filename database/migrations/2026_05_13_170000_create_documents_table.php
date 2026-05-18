<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('client_id')->nullable();
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();

            $table->uuid('filing_pipeline_id')->nullable();
            $table->foreign('filing_pipeline_id')->references('id')->on('filing_pipelines')->nullOnDelete();

            $table->string('document_type', 100)->nullable();
            $table->string('original_name');
            $table->string('file_url')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 100)->nullable();

            $table->string('status', 50)->default('Pending Review');

            $table->uuid('uploaded_by')->nullable();
            $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();

            $table->json('metadata')->nullable();
            $table->json('tags')->nullable();

            $table->timestamps();
            // Hard-delete by design (S3 + DB row removed together); no softDeletes.

            $table->index('client_id');
            $table->index('filing_pipeline_id');
            $table->index('document_type');
            $table->index('status');
            $table->index(['client_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
