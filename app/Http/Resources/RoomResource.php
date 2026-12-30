<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Room $resource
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
            'id' => $this->resource->public_id,
            'type' => 'rooms',
            'href' => route('api.rooms.details', $this->resource, false),
            'attributes' => [
                'name' => $this->resource->name(),
                'url' => route('rooms.details', $this->resource),
                'access' => $this->resource->access->value,
                'remote' => $this->resource->remote->value,
                'isLocked' => $this->resource->is_locked,
                'endedAt' => $this->resource->ended_at?->timestamp,
                'episodeNumber' => $this->resource->episode->number_total,
                'episodeTitle' => $this->resource->episode->title,
                'episodeLabel' => $this->resource->episodeLabel(),
                'episodeDuration' => $this->resource->episode->duration,
                'animeTitle' => $this->resource->episode->season?->anime?->title,
                'banner' => MediaResource::make(
                    $this->resource->episode->getFirstMedia(MediaCollection::Banner) ??
                    $this->resource->episode->season?->anime?->getFirstMedia(MediaCollection::Banner) ??
                    $this->resource->episode->season?->anime?->getFirstMedia(MediaCollection::Poster)
                ),
            ],
            'relationships' => [
                'users' => [
                    'data' => [UserResourceIdentity::make($this->resource->user)],
                ],
                'episodes' => [
                    'data' => [EpisodeResourceIdentity::make($this->resource->episode)],
                ],
            ],
        ];
    }
}
