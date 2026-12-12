<?php

namespace App\Http\Resources;

use App\Enums\ViewingDatePrecision;
use App\Models\UserWatchedEpisode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserWatchedEpisodeResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var UserWatchedEpisode $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $isDated = !$this->resource->date_precision->is(ViewingDatePrecision::Unknown);

        return [
            'id' => (string) $this->resource->id,
            'type' => 'viewings',
            'attributes' => [
                'watchedAt' => $isDated ? $this->resource->completed_at?->timestamp : null,
                'loggedAt' => $isDated ? null : $this->resource->completed_at?->timestamp,
                'datePrecision' => $this->resource->date_precision->value,
                'source' => $this->resource->source->value,
            ],
            'relationships' => [
                'episodes' => [
                    'data' => EpisodeResourceIdentity::collection([$this->resource->episode->public_id]),
                ],
            ],
        ];
    }
}
