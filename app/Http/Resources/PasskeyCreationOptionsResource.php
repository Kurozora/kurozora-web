<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialCreationOptions;

class PasskeyCreationOptionsResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var PublicKeyCredentialCreationOptions $resource
     */
    public $resource;

    /**
     * The relative link to the options.
     *
     * @var string $href
     */
    private string $href = '';

    /**
     * Sets the relative link to the options.
     *
     * @param string $href
     *
     * @return self
     */
    public function withHref(string $href): self
    {
        $this->href = $href;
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
        return [
            'type' => 'passkey-creation-options',
            'href' => $this->href,
            'attributes' => WebAuthn::toBrowserArray($this->resource),
        ];
    }
}
