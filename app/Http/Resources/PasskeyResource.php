<?php

namespace App\Http\Resources;

use App\Models\Passkey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PasskeyResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Passkey $resource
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
        return [
            'id' => $this->resource->credential_id,
            'type' => 'passkeys',
            'href' => route('api.me.passkeys.index', [], false),
            'attributes' => [
                'name' => $this->resource->authenticator ?? $this->resource->name,
                'createdAt' => $this->resource->created_at?->timestamp,
                'lastUsedAt' => $this->resource->last_used_at?->timestamp,
            ],
        ];
    }
}
