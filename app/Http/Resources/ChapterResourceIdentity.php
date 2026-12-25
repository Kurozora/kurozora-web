<?php

namespace App\Http\Resources;

use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapterResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Chapter $resource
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
            'id' => (string) ($this->resource instanceof Chapter ? $this->resource->public_id : $this->resource),
            'type' => 'chapters',
            'href' => route('api.chapters.details', $this->resource, false),
        ];
    }
}
