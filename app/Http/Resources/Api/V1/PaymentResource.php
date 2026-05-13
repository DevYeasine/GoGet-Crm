<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'invoice_id'     => $this->invoice_id,
            'amount'         => $this->amount,
            'payment_method' => $this->payment_method,
            'transaction_id' => $this->transaction_id,
            'received_date'  => $this->received_date?->toIso8601String(),
            'received_by'    => $this->received_by,
            'receiver'       => $this->whenLoaded('receiver', fn() => [
                'id'   => $this->receiver->id,
                'name' => $this->receiver->name,
            ]),
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
