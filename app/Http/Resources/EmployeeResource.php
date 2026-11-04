<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An employee account as the API returns it. Only these fields are sent:
 * never the password, remember token, two-factor secrets or sign-in IP.
 * Expects `employeeProfile.manager` to be loaded.
 *
 * @mixin User
 */
class EmployeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->employeeProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $profile?->phone,
            'designation' => $profile?->designation,
            'department' => $profile?->department?->value,
            'employee_code' => $profile?->employee_code,
            'joined_on' => $profile?->joined_on?->toDateString(),
            'address' => $profile?->address,
            'manager' => $profile?->manager ? ['id' => $profile->manager->id, 'name' => $profile->manager->name] : null,
            'is_active' => $this->is_active,
            'must_change_password' => $this->mustChangePassword(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
