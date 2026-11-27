<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialRequestOptions;

class PasskeyOptionsResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var PublicKeyCredentialRequestOptions $resource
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
            'type' => 'passkey-options',
            'href' => route('api.me.passkeys.confirm.options', [], false),
            'attributes' => WebAuthn::toBrowserArray($this->resource),
        ];
    }
}
