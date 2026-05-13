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

            $table->uuid('client_id');
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();

            $table->uuid('filing_pipeline_id')->nullable();
            $table->foreign('filing_pipeline_id')->references('id')->on('filing_pipelines')->nullOnDelete();

            $table->string('document_type', 100);
            $table->string('original_name');
            $table->string('file_url');          // S3 object key (private path)
            $table->unsignedBigInteger('file_size'); // bytes
            $table->string('mime_type', 100);

            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');

            $table->uuid('uploaded_by');
            $table->foreign('uploaded_by')->references('id')->on('users')->cascadeOnDelete();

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
