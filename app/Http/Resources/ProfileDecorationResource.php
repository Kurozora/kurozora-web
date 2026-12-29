<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\ProfileDecoration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileDecorationResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var ProfileDecoration $resource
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
        $staticArtwork = $this->resource->getFirstMedia(MediaCollection::Static);

        return [
            'id' => (string) $this->resource->id,
            'type' => 'profile-decorations',
            'attributes' => [
                'kind' => $this->resource->kind->value,
                'name' => $this->resource->name,
                'isPremium' => (bool) $this->resource->is_premium,
                'artwork' => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Artwork)),
                'staticArtwork' => $staticArtwork ? MediaResource::make($staticArtwork) : null,
            ],
        ];
    }
}
