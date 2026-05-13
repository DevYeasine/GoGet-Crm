<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'invoice_number'         => $this->invoice_number,
            'client_id'              => $this->client_id,
            'client'                 => $this->whenLoaded('client', fn() => [
                'id'    => $this->client->id,
                'name'  => $this->client->name,
                'email' => $this->client->email,
            ]),
            'issue_date'             => $this->issue_date?->toDateString(),
            'due_date'               => $this->due_date?->toDateString(),
            'line_items'             => $this->line_items,
            'subtotal'               => $this->subtotal,
            'tax_amount'             => $this->tax_amount,
            'total_amount'           => $this->total_amount,
            'amount_paid'            => $this->amount_paid,
            'balance_due'            => $this->balance_due,
            'payment_status'         => $this->payment_status,
            'payment_method'         => $this->payment_method,
            'payment_received_date'  => $this->payment_received_date?->toIso8601String(),
            'notes'                  => $this->notes,
            'sent_to_client'         => $this->sent_to_client,
            'sent_date'              => $this->sent_date?->toIso8601String(),
            'created_by'             => $this->created_by,
            'payments'               => PaymentResource::collection($this->whenLoaded('payments')),
            'created_at'             => $this->created_at?->toIso8601String(),
            'updated_at'             => $this->updated_at?->toIso8601String(),
        ];
    }
}
