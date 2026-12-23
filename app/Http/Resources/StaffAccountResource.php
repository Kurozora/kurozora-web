<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\StaffAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StaffAccountResource extends JsonResource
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
        $staffMember = auth()->user();
        $staffAccountService = app(StaffAccountService::class);
        $attributes = [
            'contributor' => $staffAccountService->contributorSummary($this->resource),
        ];
        $relationships = [
            'users' => [
                'data' => [UserResourceBasic::make($this->resource)->includingStaffDetails()],
            ],
        ];

        if ($staffMember?->can('moderate')) {
            $timeout = $staffAccountService->activeTimeout($this->resource);
            $attributes['timeoutBlocker'] = $staffAccountService->timeoutBlocker($this->resource, $staffMember);
            $relationships['timeouts'] = [
                'data' => $timeout !== null ? [TimeoutResource::make($timeout)->includingStaffDetails()] : [],
            ];
        }

        if ($staffMember?->can('administer')) {
            $attributes['account'] = [
                'biography' => $this->resource->biography,
                'subscribedAt' => $this->resource->subscribed_at?->timestamp,
                'flags' => collect($staffAccountService->accountFlagNames())
                    ->map(fn (string $name, string $key) => [
                        'key' => $key,
                        'name' => $name,
                        'isOn' => (bool) $this->resource->getAttribute($key),
                    ])
                    ->values(),
            ];
            $relationships['achievements'] = [
                'data' => AchievementResource::collection($staffAccountService->achievements($this->resource)),
            ];
            $relationships['grantableAchievements'] = [
                'data' => AchievementResource::collection($staffAccountService->grantableAchievements($this->resource)),
            ];
            $relationships['parents'] = [
                'data' => UserResourceBasic::collection($this->resource->parent()->withProfileEagerLoad($staffMember)->get()),
            ];
            $relationships['children'] = [
                'data' => UserResourceBasic::collection($this->resource->children()->withProfileEagerLoad($staffMember)->get()),
            ];
        }

        return [
            'id' => (string) $this->resource->id,
            'type' => 'staff-accounts',
            'attributes' => $attributes,
            'relationships' => $relationships,
        ];
    }
}
