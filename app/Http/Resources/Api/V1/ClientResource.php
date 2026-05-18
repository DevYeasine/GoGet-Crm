<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                          => $this->id,

            // Identity
            'client_type'                 => $this->client_type,
            'individual_type'             => $this->individual_type,
            'business_type'               => $this->business_type,
            'legal_name'                  => $this->legal_name,
            'operating_name'              => $this->operating_name,
            'industry'                    => $this->industry,

            // Contact
            'primary_contact_name'        => $this->primary_contact_name,
            'contact_person_position'     => $this->contact_person_position,
            'contact_person_email'        => $this->contact_person_email,
            'contact_person_phone'        => $this->contact_person_phone,
            'primary_email'               => $this->primary_email,
            'primary_phone'               => $this->primary_phone,
            'email'                       => $this->primary_email,   // alias
            'phone'                       => $this->primary_phone,   // alias
            'website'                     => $this->website,
            'address'                     => $this->address,
            'city'                        => $this->city,
            'province'                    => $this->province,
            'postal_code'                 => $this->postal_code,
            'country'                     => $this->country,
            'preferred_contact_method'    => $this->preferred_contact_method,
            'preferred_office'            => $this->preferred_office,

            // Tax / business numbers
            'business_number'             => $this->business_number,
            'gst_hst_number'              => $this->gst_hst_number,
            'pst_number'                  => $this->pst_number,
            'payroll_number'              => $this->payroll_number,
            'corp_number_federal'         => $this->corp_number_federal,
            'corp_number_provincial'      => $this->corp_number_provincial,
            'fiscal_year_end'             => $this->fiscal_year_end,
            'incorporation_date'          => $this->incorporation_date?->toDateString(),
            'number_of_shareholders'      => $this->number_of_shareholders,
            'number_of_employees'         => $this->number_of_employees,

            // Financial
            'annual_revenue'              => $this->annual_revenue,
            'last_year_revenue'           => $this->last_year_revenue,
            'payroll_frequency'           => $this->payroll_frequency,
            'current_accounting_software' => $this->current_accounting_software,
            'previous_accountant'         => $this->previous_accountant,
            'outstanding_issues'          => $this->outstanding_issues,

            // Services & CRM
            'services_needed'             => $this->services_needed ?? [],
            'special_requirements'        => $this->special_requirements,
            'lead_source'                 => $this->lead_source,
            'referral_source'             => $this->referral_source,
            'urgency_level'               => $this->urgency_level,
            'desired_start_date'          => $this->desired_start_date?->toDateString(),
            'client_value_tier'           => $this->client_value_tier,
            'onboarding_checklist'        => $this->onboarding_checklist ?? [],

            // Status & assignment
            'status'                      => $this->status,
            'assigned_to'                 => $this->assigned_to,
            'assigned_user'               => $this->whenLoaded('assignedUser', fn () => [
                'id'   => $this->assignedUser->id,
                'name' => $this->assignedUser->name,
            ]),
            'converted_from_lead_id'      => $this->converted_from_lead_id,
            'converted_from_lead'         => $this->whenLoaded('convertedFromLead', fn () => [
                'id'   => $this->convertedFromLead->id,
                'name' => $this->convertedFromLead->name,
            ]),

            'notes'                       => $this->notes,

            'created_at'                  => $this->created_at?->toISOString(),
            'updated_at'                  => $this->updated_at?->toISOString(),
            'created_date'                => $this->created_at?->toISOString(),  // alias for frontend sort
        ];
    }
}
