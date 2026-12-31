<?php

namespace App\Http\Resources;

use App\Models\Character;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\MediaStaff;
use App\Models\Person;
use App\Models\Recap;
use App\Models\Studio;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecapItemResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Recap $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resource = RecapItemResourceIdentity::make($this->resource)->toArray($request);
        $resource = array_merge($resource, [
            'attributes' => [
                'year' => $this->resource->year,
                'month' => $this->resource->month,
                'type' => match ($this->resource->type) {
                    Game::class => 'games',
                    Manga::class => 'literatures',
                    LiveAction::class => 'liveActions',
                    Genre::class => 'genres',
                    Theme::class => 'themes',
                    Studio::class => 'studios',
                    Character::class => 'characters',
                    Person::class => 'voices',
                    MediaStaff::class => 'creators',
                    default => 'shows'
                },
                'totalSeriesCount' => $this->resource->total_series_count,
                'totalPartsCount' => round_to_nearest_quarter($this->resource->total_parts_count),
                'totalPartsDuration' => round_to_nearest_quarter($this->resource->total_parts_duration / 60),
                'topPercentile' => round($this->resource->top_percentile / 0.05) * 0.05,
            ]
        ]);
        return $resource;
    }
}
