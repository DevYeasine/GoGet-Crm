<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('client_id')->nullable();
            $table->foreign('client_id')->references('id')->on('clients')->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->string('appointment_type', 100)->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time');

            $table->json('assigned_to')->nullable(); // array of user emails / ids

            $table->enum('status', [
                'Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'No Show',
            ])->default('Scheduled');

            $table->boolean('reminder_sent')->default(false);
            $table->string('location')->nullable();
            $table->string('meeting_link')->nullable();

            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('client_id');
            $table->index('status');
            $table->index('start_time');
            $table->index(['status', 'start_time']);
            $table->index(['reminder_sent', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
