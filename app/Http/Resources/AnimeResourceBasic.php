<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Anime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnimeResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Anime $resource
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
        $resource = AnimeResourceIdentity::make($this->resource)->toArray($request);
        $studio = $this->resource->studios;
        $studio = $studio->firstWhere('is_studio', '=', true) ?? $studio->first();
        $resource = array_merge($resource, [
            'attributes'    => [
                'anidbID'               => $this->resource->anidb_id,
                'anilistID'             => $this->resource->anilist_id,
                // TODO: Drop this cast once the next forced update ships.
                'animePlanetID'         => $this->resource->animeplanet_id !== null ? (string) $this->resource->animeplanet_id : null,
                'animePlanetSlug'       => $this->resource->animeplanet_slug,
                'anisearchID'           => $this->resource->anisearch_id,
                'imdbID'                => $this->resource->imdb_id,
                'kitsuID'               => $this->resource->kitsu_id,
                'malID'                 => $this->resource->mal_id,
                'notifyID'              => $this->resource->notify_id,
                'syoboiID'              => $this->resource->syoboi_id,
                'traktID'               => $this->resource->trakt_id,
                'tvdbID'                => $this->resource->tvdb_id,
                'slug'                  => $this->resource->slug,
                'videoUrl'              => $this->resource->video_url,
                'poster'                => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Poster)
                        ->sortBy('order_column')
                        ->first()
                ),
                'banner'                => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Banner)
                        ->sortBy('order_column')
                        ->first()
                ),
                'logo'                  => MediaResource::make(
                    $this->resource->media->where('collection_name', '=', MediaCollection::Logo)
                        ->sortBy('order_column')
                        ->first()
                ),
                'originalTitle'         => $this->resource->original_title,
                'title'                 => $this->resource->title,
                'synonymTitles'         => $this->resource->synonym_titles,
                'tagline'               => $this->resource->tagline,
                'synopsis'              => $this->resource->synopsis,
                'genres'                => $this->resource->genres->pluck('name'),
                'themes'                => $this->resource->themes->pluck('name'),
                'studio'                => $studio?->name,
                'languageSupport'       => LanguageSupportResource::make($this->resource),
                'countryOfOrigin'       => CountryResource::make($this->resource->countryOfOrigin),
                'tvRating'              => ['name' => $this->resource->tvRating->name, 'description' => $this->resource->tvRating->description],
                'type'                  => ['name' => $this->resource->mediaType->name, 'description' => $this->resource->mediaType->description],
                'source'                => ['name' => $this->resource->source->name, 'description' => $this->resource->source->description],
                'status'                => ['name' => $this->resource->status->name, 'description' => $this->resource->status->description, 'color' => $this->resource->status->color],
                'episodeCount'          => $this->resource->episode_count,
                'seasonCount'           => $this->resource->season_count,
                'stats'                 => MediaStatsResource::make($this->resource->mediaStat),
                'startedAt'             => $this->resource->started_at?->timestamp,
                'firstAired'            => $this->resource->started_at?->timestamp,
                'endedAt'               => $this->resource->ended_at?->timestamp,
                'lastAired'             => $this->resource->ended_at?->timestamp,
                'nextBroadcastAt'       => $this->resource->broadcast_date?->timestamp,
                'duration'              => $this->resource->duration_string,
                'durationCount'         => $this->resource->duration,
                'durationTotal'         => $this->resource->duration_total_string,
                'durationTotalCount'    => $this->resource->duration_total,
                'airSeason'             => $this->resource->air_season?->description,
                'airDay'                => $this->resource->local_air_day?->description,
                'isNSFW'                => (bool) $this->resource->is_nsfw,
                'copyright'             => $this->resource->copyright,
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
        $givenRating = $this->resource->mediaRatings->first();
        $library = $this->resource->relationLoaded('library')
            ? $this->resource->library->first()
            : $this->resource->pivot;

        // Return the array
        return [
            'library' => [
                'rating' => (float) $givenRating?->rating,
                'review' => $givenRating?->description,
                'status' => $library?->status,
                'rewatchCount' => $library?->rewatch_count,
                'isHidden' => (bool) $library?->is_hidden,
                'isFavorited' => (bool) $this->resource->isFavorited,
                'isReminded' => $this->resource->isReminded,
            ]
        ];
    }
}
