<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ChangeStatus;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Models\Episode;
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
     * Returns the applied contributions of an entry, newest first.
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
                'user.media',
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
