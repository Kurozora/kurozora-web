<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ChangeStatus;
use App\Exceptions\ContributionConflictException;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveContributionRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\RejectContributionRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Services\CommunityReviewService;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use App\Support\ContributionSourceClassifier;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReviewController extends Controller
{
    /**
     * Returns the contributions with changes waiting for review, oldest first.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $contributions = Contribution::whereIn('id', ContributionChange::where('status', '=', ChangeStatus::Pending)->select('contribution_id'))
            ->whereNull('import_run_id')
            ->whereNotNull('user_id')
            ->where('user_id', '!=', auth()->id())
            ->with([
                ...Contribution::authorEagerLoads(),
                'importRun',
                'fieldChanges' => function ($query) {
                    $query->where('status', '=', ChangeStatus::Pending);
                },
            ])
            ->orderBy('id')
            ->cursorPaginate($data['limit'] ?? 25);

        foreach ($contributions as $contribution) {
            $contribution->fieldChanges->each->setRelation('contribution', $contribution);
        }

        $nextPageURL = str_replace($request->root(), '', $contributions->nextPageUrl() ?? '');
        $formatter = ContributionFormatter::forChanges($contributions->getCollection()->flatMap->fieldChanges->values());
        $contributionService = app(ContributionService::class);
        $authorRecords = $contributionService->authorRecords($contributions->getCollection()->pluck('user_id')->unique()->values()->all());
        $voteSummaries = app(CommunityReviewService::class)->voteSummaries($contributions->getCollection()->flatMap->fieldChanges->pluck('id')->all());
        $unreliableSources = $contributionService->unreliableSources($contributions->getCollection()
            ->map(fn (Contribution $contribution) => ContributionSourceClassifier::domain($contribution->source_url))
            ->filter()
            ->all());

        return JSONResult::success([
            'data' => $contributions->getCollection()
                ->map(fn (Contribution $contribution) => new ContributionResource($contribution, $formatter, [
                    'authorRecord' => $authorRecords[$contribution->user_id] ?? null,
                    'voteSummaries' => $voteSummaries,
                    'sourceRecord' => $unreliableSources[ContributionSourceClassifier::domain($contribution->source_url)] ?? null,
                ]))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Applies the contribution's pending changes, or the ones picked.
     *
     * @param ApproveContributionRequest $request
     * @param Contribution               $contribution
     * @param ContributionService        $contributionService
     *
     * @return JsonResponse
     */
    public function approve(ApproveContributionRequest $request, Contribution $contribution, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $changes = $contributionService->pendingChanges($contribution, $data['changes'] ?? null);

        try {
            $contributionService->approveChanges($changes, auth()->user(), (bool) ($data['isConflictConfirmed'] ?? false));
        } catch (ContributionConflictException $exception) {
            $change = $changes->first();
            $modelClass = Relation::getMorphedModel($change->model_type) ?? $change->model_type;
            $entity = $modelClass::withoutGlobalScopes()
                ->with(method_exists($modelClass, 'translations') ? ['translations'] : [])
                ->findOrFail($change->model_id);
            $formatter = ContributionFormatter::forFields($entity, array_map(fn (mixed $value) => [$value], $exception->currentValues));
            $currentValues = collect($exception->currentValues)
                ->map(fn (mixed $value, string $key) => $formatter->fieldLabel($key) . ': ' . ($formatter->fieldValue($key, $value) ?? __('None')))
                ->implode("\n");

            throw new ConflictHttpException(__('These fields changed since the change was suggested. Approving replaces their current values.') . "\n\n" . $currentValues, $exception);
        }

        return JSONResult::success();
    }

    /**
     * Closes the contribution's pending changes, or the ones picked, without applying them.
     *
     * @param RejectContributionRequest $request
     * @param Contribution              $contribution
     * @param ContributionService       $contributionService
     *
     * @return JsonResponse
     */
    public function reject(RejectContributionRequest $request, Contribution $contribution, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $changes = $contributionService->pendingChanges($contribution, $data['changes'] ?? null);

        $contributionService->rejectChanges($changes, auth()->user(), trim($data['note']));

        return JSONResult::success();
    }
}
