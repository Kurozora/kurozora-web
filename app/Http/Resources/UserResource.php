<?php

namespace App\Http\Resources;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var User $resource
     */
    public $resource;

    /**
     * Whether to include the given session in the resource.
     *
     * @var bool $shouldIncludeSession
     */
    private bool $shouldIncludeSession = false;

    /**
     * Whether to include user's settings in the resource.
     *
     * @var bool $shouldIncludeSettings
     */
    private bool $shouldIncludeSettings = false;

    /** @var PersonalAccessToken $personalAccessToken */
    private PersonalAccessToken $personalAccessToken;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = UserResourceBasic::make($this->resource)
            ->includingSettings($this->shouldIncludeSettings)
            ->toArray($request);

        // Add additional data to the resource
        $relationships = [];

        if ($this->shouldIncludeSession) {
            $this->resource->loadMissing('patreonConnection');

            $resource['attributes'] = array_merge($resource['attributes'], [
                'email'            => $this->resource->email,
                'siwaIsEnabled'    => !empty($this->resource->siwa_id),
                'passkeyIsEnabled' => $this->resource->hasPasskeysEnabled(),
                'twoFactorIsEnabled' => $this->resource->hasEnabledTwoFactorAuthentication(),
                'patreonIsConnected' => $this->resource->patreonConnection !== null,
                'isActivePatron' => $this->resource->patreonConnection?->is_active_patron ?? false,
            ]);
            $relationships = array_merge($relationships, $this->getAccessTokensRelationship(), $this->getParentRelationship());
        }

        if ($this->shouldIncludeTimeout()) {
            $relationships = array_merge($relationships, $this->getTimeoutRelationship());
        }

        if (!empty($relationships)) {
            $resource = array_merge($resource, ['relationships' => $relationships]);
        }

        return $resource;
    }

    /**
     * Indicates whether the active timeout should be embedded.
     *
     * @return bool
     */
    protected function shouldIncludeTimeout(): bool
    {
        $authUser = auth()->user();

        if ($authUser === null) {
            return false;
        }

        if ($authUser->id === $this->resource->id) {
            return true;
        }

        return $authUser->can('moderate');
    }

    /**
     * Returns the active timeout relationship for the user.
     *
     * @return array
     */
    protected function getTimeoutRelationship(): array
    {
        $timeout = $this->resource->relationLoaded('activeTimeout')
            ? $this->resource->activeTimeout
            : $this->resource->timeouts()->active()->latest('id')->first();

        return [
            'timeout' => [
                'data' => $timeout !== null && $timeout->isActive()
                    ? TimeoutResource::collection([$timeout])
                    : [],
            ],
        ];
    }

    /**
     * Returns the access tokens relationship for the resource.
     *
     * @return array
     */
    protected function getAccessTokensRelationship(): array
    {
        return [
            'accessTokens' => [
                'data' => AccessTokenResource::collection([$this->personalAccessToken])
            ]
        ];
    }

    /**
     * Returns the parent relationship for the resource.
     *
     * @return array
     */
    protected function getParentRelationship(): array
    {
        $parent = match (true) {
            $this->resource->parent_id === null => null,
            $this->resource->relationLoaded('parent') => $this->resource->parent,
            default => $this->resource->parent()
                ->withProfileEagerLoad(auth()->user())
                ->first(),
        };

        return [
            'parent' => [
                'data' => $parent !== null
                    ? UserResourceBasic::collection([$parent])
                    : [],
            ],
        ];
    }

    /**
     * Enables including the given session in the resource.
     *
     * @param PersonalAccessToken $personalAccessToken
     * @return $this
     */
    public function includingAccessToken(PersonalAccessToken $personalAccessToken): self
    {
        $this->personalAccessToken = $personalAccessToken;
        $this->shouldIncludeSession = true;
        $this->shouldIncludeSettings = true;
        return $this;
    }
}
