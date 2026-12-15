<?php

namespace App\Http\Resources;

use App\Models\ContributionChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SuggestionResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var ContributionChange $resource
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
            'type' => 'suggestions',
            'href' => '',
        ];
    }
}
