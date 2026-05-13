<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('invoice_id');
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();

            $table->decimal('amount', 10, 2);

            $table->enum('payment_method', ['bank_transfer', 'credit_card', 'cash', 'cheque']);

            $table->string('transaction_id')->nullable();
            $table->timestamp('received_date');

            $table->uuid('received_by');
            $table->foreign('received_by')->references('id')->on('users')->cascadeOnDelete();

            $table->timestamps();

            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
