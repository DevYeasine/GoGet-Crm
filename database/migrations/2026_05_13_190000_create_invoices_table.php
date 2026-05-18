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

            // Optional link to a service filing
            $table->uuid('service_filing_id')->nullable();

            // Frontend uses 'invoice_date'; 'issue_date' kept as alias column
            $table->date('invoice_date')->nullable();
            $table->date('issue_date')->nullable();   // alias / legacy
            $table->date('due_date')->nullable();

            $table->json('line_items')->nullable();

            $table->decimal('subtotal',      12, 2)->default(0);
            $table->decimal('tax_rate',       5, 4)->default(0.05);
            $table->decimal('tax_amount',    12, 2)->default(0);
            $table->decimal('total_amount',  12, 2)->default(0);
            $table->decimal('amount_paid',   12, 2)->default(0);
            $table->decimal('balance_due',   12, 2)->default(0);

            // Frontend uses: 'Pending', 'Paid', 'Partial', 'Overdue'
            $table->string('payment_status', 50)->default('Pending');
            $table->string('payment_method', 100)->nullable();
            $table->date('payment_date')->nullable();
            $table->timestamp('payment_received_date')->nullable();

            $table->string('terms', 100)->nullable();
            $table->text('notes')->nullable();

            $table->boolean('sent_to_client')->default(false);
            $table->timestamp('sent_date')->nullable();

            // created_by is nullable so frontend doesn't need to supply it
            $table->uuid('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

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
