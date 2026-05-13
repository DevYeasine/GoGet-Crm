<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('invoice_number')->unique();

            $table->uuid('client_id');
            $table->foreign('client_id')->references('id')->on('clients')->cascadeOnDelete();

            $table->date('issue_date');
            $table->date('due_date');

            $table->json('line_items');

            $table->decimal('subtotal',      10, 2);
            $table->decimal('tax_amount',    10, 2)->default(0);
            $table->decimal('total_amount',  10, 2);
            $table->decimal('amount_paid',   10, 2)->default(0);
            $table->decimal('balance_due',   10, 2);

            $table->enum('payment_status', ['unpaid', 'partially_paid', 'paid', 'overdue'])->default('unpaid');
            $table->enum('payment_method', ['bank_transfer', 'credit_card', 'cash', 'cheque'])->nullable();
            $table->timestamp('payment_received_date')->nullable();

            $table->text('notes')->nullable();

            $table->boolean('sent_to_client')->default(false);
            $table->timestamp('sent_date')->nullable();

            $table->uuid('created_by');
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();

            $table->softDeletes();
            $table->timestamps();

            $table->index('client_id');
            $table->index('payment_status');
            $table->index('due_date');
            $table->index(['client_id', 'payment_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
