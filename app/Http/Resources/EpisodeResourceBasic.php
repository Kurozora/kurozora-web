<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Enums\WatchStatus;
use App\Models\Episode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EpisodeResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Episode $resource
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
        $resource = EpisodeResourceIdentity::make($this->resource)->toArray($request);
        $resource = array_merge($resource, [
            'attributes' => [
                'poster' => MediaResource::make(
                    $this->resource->season->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first() ??
                    $this->resource->anime->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
                'banner' => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Banner)
                        ->sortBy('order_column')
                        ->first() ??
                    $this->resource->anime->media->where('collection_name', '=', MediaCollection::Banner)
                        ->sortBy('order_column')
                        ->first() ??
                    $this->resource->anime->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
                'number' => $this->resource->number,
                'numberTotal' => $this->resource->number_total,
                'seasonNumber' => $this->resource->season->number,
                'showTitle' => $this->resource->anime->title,
                'title' => $this->resource->title,
                'synopsis' => $this->resource->synopsis,
                'tvRating' => ['name' => $this->resource->tvRating->name, 'description' => $this->resource->tvRating->description],
                'previousEpisodeTitle' => $this->resource->previousEpisode?->title,
                'nextEpisodeTitle' => $this->resource->nextEpisode?->title,
                'duration' => $this->resource->duration_string,
                'durationCount' => $this->resource->duration,
                'openingStart' => $this->resource->opening_start,
                'openingEnd' => $this->resource->opening_end,
                'endingStart' => $this->resource->ending_start,
                'endingEnd' => $this->resource->ending_end,
                'recapStart' => $this->resource->recap_start,
                'recapEnd' => $this->resource->recap_end,
                'stats' => MediaStatsResource::make($this->resource->mediaStat),
                'videos' => VideoResource::collection($this->resource->videos),
                'fillerKind' => $this->resource->filler_kind->value,
                'isNsfw' => $this->resource->is_nsfw,
                'isPremiere' => $this->resource->is_premiere,
                'isFinale' => $this->resource->is_finale,
                'isSpecial' => $this->resource->is_special,
                'isVerified' => $this->resource->is_verified,
                'viewCount' => $this->resource->view_count,
                'startedAt' => $this->resource->started_at?->timestamp,
                'firstAired' => $this->resource->started_at?->timestamp,
                'endedAt' => $this->resource->ended_at?->timestamp,
            ]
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
        $anime = $this->resource->anime;
        $givenRating = $this->resource->mediaRatings->first();
        $watchStatus = WatchStatus::Disabled();

        if ($anime->isTracked) {
            $watchStatus = WatchStatus::fromBool($this->resource->isWatched);
        }

        // Return the array
        return array_merge([
            'givenRating' => (float) $givenRating?->rating,
            'givenReview' => $givenRating?->description,
            'isWatched' => $watchStatus->boolValue
        ], $this->getResumeDetails());
    }

    /**
     * Returns the details of the user's unfinished viewing.
     *
     * @return array
     */
    protected function getResumeDetails(): array
    {
        if (!$this->resource->relationLoaded('userWatchedEpisodes')) {
            return [];
        }

        $viewing = $this->resource->userWatchedEpisodes
            ->where('user_id', '=', auth()->id())
            ->whereNull('completed_at')
            ->first();

        return [
            'resumePosition' => $viewing?->position,
            'watchedFromURL' => $viewing?->watched_from_url,
            'watchedFromName' => $viewing?->provider?->name,
        ];
    }
}
