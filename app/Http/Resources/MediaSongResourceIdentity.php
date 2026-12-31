<?php

namespace App\Http\Resources;

use App\Models\Game;
use App\Models\LiveAction;
use App\Models\MediaSong;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaSongResourceIdentity extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var MediaSong $resource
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
        $url = match ($this->resource->model->getMorphClass()) {
            Game::class => route('api.games.songs', $this->resource->model, false),
            LiveAction::class => route('api.live-action.songs', $this->resource->model, false),
            default => route('api.anime.songs', $this->resource->model, false),
        };

        return [
            'id' => (string) $this->resource->id,
            'type' => 'media-songs',
            'href' => $url,
        ];
    }
}
