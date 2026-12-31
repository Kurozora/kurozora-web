<?php

namespace App\Http\Resources;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Services\ProfileShowcaseService;
use App\Services\TasteMatchService;
use App\Support\ClientKinds;
use App\Traits\ReferencesTitles;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileShowcaseResource extends JsonResource
{
    use ReferencesTitles;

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
        $canShow = ClientKinds::canShow(...);
        $favorites = $this->resource->favorites()->filter($canShow)->values();
        $highestRated = $favorites->isEmpty() ? $this->resource->highestRated()->filter($canShow)->values() : collect();
        $inProgress = $this->resource->inProgress(ClientKinds::of($request));
        $tasteMatch = new TasteMatchService($user, $request->user());
        $inCommon = $tasteMatch->hasMatch() ? $tasteMatch->shelf()->filter($canShow)->values() : collect();
        $titles = $favorites->concat($highestRated)->concat($inProgress['titles'])->concat($inCommon);

        return [
            'id' => (string) $user->id,
            'type' => 'profile-showcases',
            'href' => route('api.users.showcase', $user, false),
            'attributes' => [
                'favorites' => $this->references($favorites),
                'highestRated' => $this->references($highestRated),
                'inProgressKind' => $inProgress['kind'],
                'inProgress' => $inProgress['titles']->map(fn (Anime|Manga|Game|LiveAction $title) => [
                    ...$this->reference($title),
                    'watchedCount' => (int) ($inProgress['watchedCounts'][$title->id] ?? 0),
                ])->values(),
                'tracking' => $this->tracking(),
                'inCommon' => $tasteMatch->hasMatch() ? [
                    'count' => $tasteMatch->count(),
                    'alikeCount' => $tasteMatch->alikeCount(),
                    'titles' => $this->references($inCommon),
                ] : null,
            ],
            'relationships' => [
                ...$this->titleRelationships($titles),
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
            ->only(ClientKinds::of())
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
}
