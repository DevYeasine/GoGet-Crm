<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Nullable FK columns — constraints added once leads/clients tables exist
            $table->uuid('lead_id')->nullable()->index();
            $table->uuid('client_id')->nullable()->index();

            $table->enum('type', [
                'lead_created',
                'stage_change',
                'note',
                'appointment_created',
                'appointment_status_change',
                'task_completed',
                'filing_stage_change',
            ]);

            $table->text('description');
            $table->string('from_stage')->nullable();
            $table->string('to_stage')->nullable();
            $table->json('metadata')->nullable();

            $table->uuid('created_by');
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();

            $table->timestamps();

            // Composite indexes for common query patterns
            $table->index(['lead_id',   'created_at']);
            $table->index(['client_id', 'created_at']);
            $table->index(['created_by','created_at']);
            $table->index(['type',      'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
