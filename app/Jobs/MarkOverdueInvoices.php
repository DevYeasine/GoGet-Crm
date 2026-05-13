<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class MarkOverdueInvoices implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        // Unpaid invoices whose due date has passed → overdue.
        // Partially-paid past-due invoices retain 'partially_paid' per the status priority rules.
        Invoice::where('due_date', '<', now()->startOfDay())
            ->where('payment_status', Invoice::STATUS_UNPAID)
            ->update(['payment_status' => Invoice::STATUS_OVERDUE]);
    }
}
