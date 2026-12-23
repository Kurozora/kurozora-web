<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffRoleResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var User $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource;
        $staffAccountService = app(StaffAccountService::class);
        $roles = array_map(fn (UserRole $role) => $role->value, $user->role_flags?->getFlags() ?? []);

        return [
            'id' => (string) $user->id,
            'type' => 'staff-roles',
            'href' => '',
            'attributes' => [
                'roles' => $roles,
                'roleChoices' => collect($staffAccountService->grantableRoleNames())
                    ->map(fn (string $name, int $value) => [
                        'value' => $value,
                        'name' => $name,
                        'isOn' => in_array($value, $roles, true),
                    ])
                    ->values(),
                'state' => $staffAccountService->roleState($user),
                'isOwner' => $user->isSuperAdmin(),
                'hasSecondFactor' => $user->hasStaffSecondFactor(),
                'suspendedAt' => $user->roles_suspended_at?->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => UserResourceBasic::collection([$user]),
                ],
            ],
        ];
    }
}
