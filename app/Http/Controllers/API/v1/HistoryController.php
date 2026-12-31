<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Character;
use App\Models\Contribution;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Support\ContributionFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class HistoryController extends Controller
{
    /**
     * Returns the history of a season.
     *
     * @param GetPaginatedRequest $request
     * @param Season              $season
     *
     * @return JsonResponse
     */
    public function season(GetPaginatedRequest $request, Season $season): JsonResponse
    {
        return $this->history($request, $season);
    }

    /**
     * Returns the history of an episode.
     *
     * @param GetPaginatedRequest $request
     * @param Episode             $episode
     *
     * @return JsonResponse
     */
    public function episode(GetPaginatedRequest $request, Episode $episode): JsonResponse
    {
        return $this->history($request, $episode);
    }

    /**
     * Returns the applied contributions of a manga, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Manga               $manga
     *
     * @return JsonResponse
     */
    public function manga(GetPaginatedRequest $request, Manga $manga): JsonResponse
    {
        return $this->history($request, $manga);
    }

    /**
     * Returns the applied contributions of a game, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Game                $game
     *
     * @return JsonResponse
     */
    public function game(GetPaginatedRequest $request, Game $game): JsonResponse
    {
        return $this->history($request, $game);
    }

    /**
     * Returns the applied contributions of a live action title, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param LiveAction          $liveAction
     *
     * @return JsonResponse
     */
    public function liveAction(GetPaginatedRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->history($request, $liveAction);
    }

    /**
     * Returns the applied contributions of a person, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Person              $person
     *
     * @return JsonResponse
     */
    public function person(GetPaginatedRequest $request, Person $person): JsonResponse
    {
        return $this->history($request, $person);
    }

    /**
     * Returns the applied contributions of a character, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Character           $character
     *
     * @return JsonResponse
     */
    public function character(GetPaginatedRequest $request, Character $character): JsonResponse
    {
        return $this->history($request, $character);
    }

    /**
     * Returns the applied contributions of an entry, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Model               $entry
     *
     * @return JsonResponse
     */
    public function entry(GetPaginatedRequest $request, Model $entry): JsonResponse
    {
        return $this->history($request, $entry);
    }

    /**
     * Returns the applied changes of an entry, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param Model               $entry
     *
     * @return JsonResponse
     */
    private function history(GetPaginatedRequest $request, Model $entry): JsonResponse
    {
        $data = $request->validated();

        $contributions = Contribution::where('model_type', '=', $entry->getMorphClass())
            ->where('model_id', '=', $entry->getKey())
            ->whereIn('status', [ContributionStatus::Applied, ContributionStatus::PartlyApplied])
            ->with([
                ...Contribution::authorEagerLoads(),
                'importRun',
                'fieldChanges' => function ($query) {
                    $query->where('status', '=', ChangeStatus::Applied);
                },
            ])
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);
        $contributions->getCollection()
            ->filter(fn (Contribution $contribution) => $contribution->kind->is(ContributionKind::Delete))
            ->load('titleDuplicates');

        $nextPageURL = str_replace($request->root(), '', $contributions->nextPageUrl() ?? '');
        $formatter = new ContributionFormatter($contributions->getCollection());

        return JSONResult::success([
            'data' => $contributions->getCollection()
                ->map(fn (Contribution $contribution) => new ContributionResource($contribution, $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
