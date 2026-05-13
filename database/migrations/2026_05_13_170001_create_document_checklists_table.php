<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_checklists', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('filing_pipeline_id');
            $table->foreign('filing_pipeline_id')->references('id')->on('filing_pipelines')->cascadeOnDelete();

            $table->string('item_name');
            $table->boolean('required')->default(true);
            $table->boolean('is_received')->default(false);

            $table->uuid('received_document_id')->nullable();
            $table->foreign('received_document_id')->references('id')->on('documents')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['filing_pipeline_id', 'sort_order']);
            $table->index(['filing_pipeline_id', 'is_received']);
            $table->unique(['filing_pipeline_id', 'item_name']); // one entry per item per pipeline
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_checklists');
    }
};
