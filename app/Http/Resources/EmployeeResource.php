<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'            => $this->uuid,
            'employee_number' => $this->employee_number,
            'username'        => $this->username,
            'name'            => $this->name,
            'email'           => $this->email,
            'phone'           => $this->phone,
            'position'        => $this->position,
            'department'      => $this->department,
            'is_active'       => $this->is_active,
            'roles'           => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')),
            'permissions'     => $this->whenLoaded('permissions', fn () => $this->getAllPermissions()->pluck('name')),
        ];
    }
}