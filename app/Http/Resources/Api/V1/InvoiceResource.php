<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $invoiceDate = $this->invoice_date ?? $this->issue_date;

        return [
            'id'                    => $this->id,
            'invoice_number'        => $this->invoice_number,

            'client_id'             => $this->client_id,
            'client'                => $this->whenLoaded('client', fn () => [
                'id'           => $this->client->id,
                'legal_name'   => $this->client->legal_name,
                'name'         => $this->client->legal_name,
                'email'        => $this->client->primary_email,
                'primary_email'=> $this->client->primary_email,
            ]),

            'service_filing_id'     => $this->service_filing_id,

            // Date fields — return both names so frontend can use either
            'invoice_date'          => $invoiceDate?->toDateString(),
            'issue_date'            => $invoiceDate?->toDateString(),
            'due_date'              => $this->due_date?->toDateString(),

            'line_items'            => $this->line_items ?? [],

            'subtotal'              => (float) $this->subtotal,
            'tax_rate'              => (float) ($this->tax_rate ?? 0.05),
            'tax_amount'            => (float) $this->tax_amount,
            'total_amount'          => (float) $this->total_amount,
            'amount_paid'           => (float) $this->amount_paid,
            'balance_due'           => (float) $this->balance_due,

            // Frontend expects: 'Pending', 'Paid', 'Partial', 'Overdue'
            'payment_status'        => $this->payment_status ?? 'Pending',
            'payment_method'        => $this->payment_method,
            'payment_date'          => $this->payment_date?->toDateString(),
            'payment_received_date' => $this->payment_received_date?->toIso8601String(),

            'terms'                 => $this->terms,
            'notes'                 => $this->notes,

            'sent_to_client'        => (bool) $this->sent_to_client,
            'sent_date'             => $this->sent_date?->toIso8601String(),

            'created_by'            => $this->created_by,
            'payments'              => PaymentResource::collection($this->whenLoaded('payments')),

            'created_at'            => $this->created_at?->toIso8601String(),
            'updated_at'            => $this->updated_at?->toIso8601String(),
            'created_date'          => $this->created_at?->toIso8601String(),
        ];
    }
}
