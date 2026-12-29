<?php

namespace App\Http\Resources;

use App\Models\Anime;
use App\Models\Game;
use App\Models\Manga;
use App\Services\ProfileShowcaseService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class ProfileShowcaseResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var ProfileShowcaseService $resource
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
        $user = $this->resource->user();
        $favorites = $this->resource->favorites();
        $highestRated = $favorites->isEmpty() ? $this->resource->highestRated() : collect();
        $inProgress = $this->resource->inProgress();
        $titles = $favorites->concat($highestRated)->concat($inProgress['titles']);

        return [
            'id' => (string) $user->id,
            'type' => 'profile-showcases',
            'href' => route('api.users.showcase', $user, false),
            'attributes' => [
                'favorites' => $this->references($favorites),
                'highestRated' => $this->references($highestRated),
                'inProgressKind' => $inProgress['kind'],
                'inProgress' => $inProgress['titles']->map(fn (Anime|Manga|Game $title) => [
                    ...$this->reference($title),
                    'watchedCount' => (int) ($inProgress['watchedCounts'][$title->id] ?? 0),
                ])->values(),
                'tracking' => $this->tracking(),
            ],
            'relationships' => [
                'shows' => [
                    'data' => AnimeResourceBasic::collection($this->titles($titles, Anime::class)),
                ],
                'literatures' => [
                    'data' => LiteratureResourceBasic::collection($this->titles($titles, Manga::class)),
                ],
                'games' => [
                    'data' => GameResourceBasic::collection($this->titles($titles, Game::class)),
                ],
                'achievements' => [
                    'data' => AchievementResource::collection($this->resource->achievements()),
                ],
            ],
        ];
    }

    /**
     * Returns the totals of each library kind.
     *
     * @return array
     */
    protected function tracking(): array
    {
        return collect($this->resource->tracking())
            ->map(fn (array $totals, int $kind) => [
                ...$totals,
                'kind' => $kind,
                'statuses' => collect($totals['statuses'])
                    ->map(fn (int $count, int $status) => ['status' => $status, 'count' => $count])
                    ->values(),
            ])
            ->values()
            ->all();
    }

    /**
     * Returns the titles of the given type without repeats.
     *
     * @param Collection $titles
     * @param string     $type
     *
     * @return Collection
     */
    protected function titles(Collection $titles, string $type): Collection
    {
        return $titles->whereInstanceOf($type)
            ->unique('id')
            ->values();
    }

    /**
     * Returns what tells the given titles apart in the relationships.
     *
     * @param Collection $titles
     *
     * @return Collection
     */
    protected function references(Collection $titles): Collection
    {
        return $titles->map(fn (Anime|Manga|Game $title) => $this->reference($title));
    }

    /**
     * Returns what tells the title apart in the relationships.
     *
     * @param Anime|Manga|Game $title
     *
     * @return array
     */
    protected function reference(Anime|Manga|Game $title): array
    {
        return [
            'kind' => ProfileShowcaseService::kind($title),
            'id' => (string) $title->id,
        ];
    }
}
