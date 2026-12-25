<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\LibraryEmbed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryEmbedListResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var LibraryEmbed $resource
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
        $libraryEmbed = $this->resource;
        $titles = $libraryEmbed->titles();
        $userRatings = $libraryEmbed->userRatings($titles);
        $watchedEpisodeCounts = $libraryEmbed->watchedEpisodeCounts($titles);

        return [
            'title' => $libraryEmbed->libraryTitle(),
            'status' => __($libraryEmbed->statusDescription()),
            'url' => $libraryEmbed->libraryUrl(),
            'titles' => $titles->map(function (Model $title) use ($libraryEmbed, $userRatings, $watchedEpisodeCounts) {
                $attributes = [
                    'title' => $title->title,
                    'url' => $libraryEmbed->titleUrl($title),
                    'type' => $title->mediaType?->name,
                    'tagline' => $title->tagline ?: null,
                    'genres' => $title->genres->pluck('name')->values(),
                    'poster' => $title->getFirstMediaFullUrl(MediaCollection::Poster()),
                    'banner' => $title->getFirstMediaFullUrl(MediaCollection::Banner()),
                ];

                if ($watchedEpisodeCounts !== null) {
                    $attributes['progress'] = [
                        'watchedEpisodes' => (int) $watchedEpisodeCounts->get($title->id, 0),
                        'totalEpisodes' => $title->episode_count,
                    ];
                }

                if ($libraryEmbed->showsReadingProgress()) {
                    $userLibrary = $libraryEmbed->libraryEntry($title);
                    $attributes['progress'] = [
                        'chaptersRead' => $userLibrary?->chapters_read !== null ? (int) $userLibrary->chapters_read : null,
                        'volumesRead' => $userLibrary?->volumes_read !== null ? (int) $userLibrary->volumes_read : null,
                        'unit' => $userLibrary?->effectiveProgressUnit()?->value,
                        'totalChapters' => $title->chapter_count ?: null,
                        'totalVolumes' => $title->volume_count ?: null,
                    ];
                }

                if ($libraryEmbed->shows_rating) {
                    $rating = $userRatings->get($title->id);
                    $attributes['rating'] = $rating === null ? null : (float) $rating;
                }

                return $attributes;
            })->values(),
        ];
    }
}
