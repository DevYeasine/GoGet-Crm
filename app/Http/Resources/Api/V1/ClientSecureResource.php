<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Restricted to admin / accounting — includes decrypted sensitive fields.
 * Laravel's 'encrypted' cast transparently decrypts on property access.
 */
class ClientSecureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'legal_name'               => $this->legal_name,
            'operating_name'           => $this->operating_name,
            'business_number'          => $this->business_number,
            'email'                    => $this->email,
            'phone'                    => $this->phone,
            'address'                  => $this->address,
            'city'                     => $this->city,
            'province'                 => $this->province,
            'postal_code'              => $this->postal_code,
            'country'                  => $this->country,
            'status'                   => $this->status,
            'assigned_to'              => $this->assigned_to,
            'assigned_user'            => $this->whenLoaded('assignedUser', fn () => [
                'id'   => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),
            // Decrypted sensitive fields
            'safe_tax_number'           => $this->getRawDecrypted('safe_tax_number'),
            'safe_incorporation_number' => $this->getRawDecrypted('safe_incorporation_number'),
            'safe_credentials'          => $this->getRawDecrypted('safe_credentials'),
            'notes'                    => $this->notes,
            'created_at'               => $this->created_at?->toISOString(),
            'updated_at'               => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Returns the decrypted value, or null if not set / decryption fails.
     */
    private function getRawDecrypted(string $field): ?string
    {
        try {
            return $this->{$field};
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return null;
        }
    }
}
