<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\SuggestionResource;
use App\Models\ContributionChange;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Illuminate\Http\JsonResponse;

class SuggestionController extends Controller
{
    /**
     * Returns the values importers report for fields people changed.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $suggestions = ContributionChange::openSuggestions()
            ->with(['contribution.importRun'])
            ->orderBy('id')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $suggestions->nextPageUrl() ?? '');
        $formatter = ContributionFormatter::forSuggestions($suggestions->getCollection());

        return JSONResult::success([
            'data' => $suggestions->getCollection()
                ->map(fn (ContributionChange $suggestion) => new SuggestionResource($suggestion, $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Applies the importer's value as the signed-in staff member's change.
     *
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function accept(ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        $contributionService->acceptSuggestion($contributionChange, auth()->user());

        return JSONResult::success();
    }

    /**
     * Closes the importer's suggestion without applying it.
     *
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function dismiss(ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        $contributionService->dismissSuggestion($contributionChange, auth()->user());

        return JSONResult::success();
    }
}
