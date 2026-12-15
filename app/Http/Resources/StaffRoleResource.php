<?php

namespace App\Http\Resources;

use App\Models\User;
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

        return [
            'id' => (string) $user->id,
            'type' => 'staff-roles',
            'href' => '',
            'attributes' => [
                'roles' => array_map(fn ($role) => $role->value, $user->role_flags?->getFlags() ?? []),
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
