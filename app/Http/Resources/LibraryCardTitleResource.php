<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryCardTitleResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Anime|Manga|Game|LiveAction $resource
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
        $rating = $this->resource->mediaRatings->first()?->rating;
        [$type, $url] = match ($this->resource::class) {
            Manga::class => ['literatures', route('api.manga.view', $this->resource, false)],
            Game::class => ['games', route('api.games.view', $this->resource, false)],
            LiveAction::class => ['live-action', route('api.live-action.view', $this->resource, false)],
            default => ['shows', route('api.anime.view', $this->resource, false)],
        };

        return [
            'id' => (string) $this->resource->id,
            'type' => $type,
            'href' => $url,
            'attributes' => [
                'title' => $this->resource->title,
                'poster' => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Poster)),
                'status' => $this->resource->library->first()?->status,
                'rating' => $rating === null ? null : (float) $rating,
            ],
        ];
    }
}
