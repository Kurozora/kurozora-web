<?php

namespace App\Http\Resources;

use App\Models\FieldLock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FieldLockResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var FieldLock $resource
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
            'id' => (string) $this->resource->id,
            'type' => 'locks',
            'href' => '',
        ];
    }
}
