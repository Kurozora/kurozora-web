<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Enums\UserLibraryKind;
use App\Models\Manga;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LiteratureResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Manga $resource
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
        $resource = LiteratureResourceIdentity::make($this->resource)->toArray($request);
        $studio = $this->resource->studios;
        $studio = $studio->firstWhere('pivot.is_serializer', '=', true) ?? $studio->first();
        $resource = array_merge($resource, [
            'attributes'    => [
                'anidbID'               => $this->resource->anidb_id,
                'anilistID'             => $this->resource->anilist_id,
                // TODO: Drop this cast once the next forced update ships.
                'animePlanetID'         => $this->resource->animeplanet_id !== null ? (string) $this->resource->animeplanet_id : null,
                'animePlanetSlug'       => $this->resource->animeplanet_slug,
                'anisearchID'           => $this->resource->anisearch_id,
                'kitsuID'               => $this->resource->kitsu_id,
                'malID'                 => $this->resource->mal_id,
                'kind'                  => UserLibraryKind::fromTitle($this->resource),
                'slug'                  => $this->resource->slug,
                'poster'                => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Poster)),
                'banner'                => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Banner)),
                'logo'                  => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Logo)),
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
                'volumeCount'           => $this->resource->volume_count,
                'chapterCount'          => $this->resource->chapter_count,
                'pageCount'             => $this->resource->page_count,
                'stats'                 => MediaStatsResource::make($this->resource->mediaStat),
                'startedAt'             => $this->resource->started_at?->timestamp,
                'endedAt'               => $this->resource->ended_at?->timestamp,
                'nextPublicationAt'     => $this->resource->publication_date?->timestamp,
                'duration'              => $this->resource->duration_string,
                'durationCount'         => $this->resource->duration,
                'durationTotal'         => $this->resource->duration_total_string,
                'durationTotalCount'    => $this->resource->duration_total,
                'publicationSeason'     => $this->resource->publication_season?->description,
                'publicationDay'        => $this->resource->local_publication_day?->description,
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
                'chaptersRead' => $library?->chapters_read !== null ? (int) $library->chapters_read : null,
                'volumesRead' => $library?->volumes_read !== null ? (int) $library->volumes_read : null,
                'progressUnit' => $library ? $this->resource->defaultProgressUnit()->value : null,
                'lastReadAt' => $library?->last_read_at ? Carbon::parse($library->last_read_at)->timestamp : null,
                'isHidden' => (bool) $library?->is_hidden,
                'isFavorited' => (bool) $this->resource->isFavorited,
                'isReminded' => $this->resource->isReminded,
            ]
        ];
    }
}
