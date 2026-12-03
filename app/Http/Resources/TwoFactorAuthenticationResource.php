<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TwoFactorAuthenticationResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var User $resource
     */
    public $resource;

    /**
     * Whether to include the setup key in the resource.
     *
     * @var bool $shouldIncludeSetupKey
     */
    private bool $shouldIncludeSetupKey = false;

    /**
     * Whether to include the recovery codes in the resource.
     *
     * @var bool $shouldIncludeRecoveryCodes
     */
    private bool $shouldIncludeRecoveryCodes = false;

    /**
     * Includes the setup key and its authenticator link.
     *
     * @return self
     */
    public function includingSetupKey(): self
    {
        $this->shouldIncludeSetupKey = true;
        return $this;
    }

    /**
     * Includes the recovery codes.
     *
     * @return self
     */
    public function includingRecoveryCodes(): self
    {
        $this->shouldIncludeRecoveryCodes = true;
        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $attributes = [
            'isEnabled' => $this->resource->hasEnabledTwoFactorAuthentication(),
        ];

        if ($this->shouldIncludeSetupKey) {
            $attributes['setupKey'] = (string) decrypt($this->resource->two_factor_secret);
            $attributes['setupURL'] = $this->resource->twoFactorQrCodeUrl();
        }

        if ($this->shouldIncludeRecoveryCodes) {
            $attributes['recoveryCodes'] = $this->resource->recoveryCodes();
        }

        return [
            'type' => 'two-factor-authentication',
            'attributes' => $attributes,
        ];
    }
}
