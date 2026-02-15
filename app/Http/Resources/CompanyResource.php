<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'     => $this->uuid,
            'name'     => $this->name,
            'slug'     => $this->slug,
            'rfc'      => $this->rfc,
            'address'  => $this->address,
            'phone'    => $this->phone,
            'email'    => $this->email,
            'logo_url' => $this->logo_url,
            'is_owner' => (bool) $this->whenPivotLoaded('company_user', fn () => $this->pivot->is_owner),
        ];
    }
}