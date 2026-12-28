<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Enums\WatchStatus;
use App\Models\Season;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeasonResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Season $resource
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
        $resource = SeasonResourceIdentity::make($this->resource)->toArray($request);
        $resource = array_merge($resource, [
            'attributes' => [
                'poster' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first() ??
                    $this->resource->anime->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
                'number' => $this->resource->number,
                'title' => $this->resource->title,
                'synopsis' => $this->resource->synopsis,
                'episodeCount' => $this->resource->episodes_count,
                'ratingAverage' => round($this->resource->rating_average ?? 0, 1),
                'startedAt' => $this->resource->started_at?->timestamp,
                'firstAired' => $this->resource->started_at?->timestamp,
                'endedAt' => $this->resource->ended_at?->timestamp,
                'airSeason' => $this->resource->started_at === null ? null : season_of_year($this->resource->started_at)->description,
            ],
            'relationships' => [
                'shows' => [
                    'data' => AnimeResourceIdentity::collection([$this->resource->anime]),
                ],
            ],
        ]);

        if (auth()->check()) {
            $resource['attributes'] = array_merge($resource['attributes'], $this->getUserSpecificDetails());
        }

        return $resource;
    }

    /**
     * Returns the user-specific details for the resource.
     *
     * @return array
     */
    protected function getUserSpecificDetails(): array
    {
        $user = auth()->user();
        $anime = $this->resource->anime;

        // Get watch status
        $watchStatus = WatchStatus::Disabled();
        $watchedEpisodeCount = 0;
        if ($user->hasTracked($anime)) {
            $watchedEpisodeCount = $user->watchedEpisodeCount($this->resource);
            $watchStatus = WatchStatus::fromBool($watchedEpisodeCount === $this->resource->episodes()->withoutGlobalScopes()->count());
        }

        // Return the array
        return [
            'isWatched' => $watchStatus->boolValue,
            'watchedEpisodeCount' => $watchedEpisodeCount,
        ];
    }
}
