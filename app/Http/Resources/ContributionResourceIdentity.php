<?php

namespace App\Http\Resources;

use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContributionResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Contribution $resource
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
            'type' => 'contributions',
            'href' => '',
        ];
    }
}
