<?php

namespace App\Livewire\Staff;

use App\Enums\ChangeStatus;
use App\Enums\MediaCollection;
use App\Exceptions\ContributionConflictException;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\User;
use App\Services\CommunityReviewService;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use App\Support\ContributionSourceClassifier;
use App\Support\EntryPresentation;
use App\Support\StaffSubjectSearch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ReviewQueue extends Component
{
    use WithPagination;

    /**
     * The contribution being rejected or approved over a changed value.
     *
     * @var int|null $contributionID
     */
    #[Locked]
    public ?int $contributionID = null;

    /**
     * The changes being rejected or approved over a changed value.
     *
     * @var int[] $changeIDs
     */
    #[Locked]
    public array $changeIDs = [];

    /**
     * The name and current value of each field that changed since it was suggested.
     *
     * @var array $changedSince
     */
    #[Locked]
    public array $changedSince = [];

    /**
     * Whether the reviewer is writing why the changes are rejected.
     *
     * @var bool $isRejecting
     */
    public bool $isRejecting = false;

    /**
     * Whether the reviewer is confirming to replace values that changed since they were suggested.
     *
     * @var bool $isConfirmingReplace
     */
    public bool $isConfirmingReplace = false;

    /**
     * Why the changes are rejected, for the author.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Apply a contribution's pending changes, or one of them.
     *
     * @param ContributionService $contributionService
     * @param int                 $contributionID
     * @param int|null            $changeID
     *
     * @return void
     */
    public function approve(ContributionService $contributionService, int $contributionID, ?int $changeID = null): void
    {
        $this->approveChanges($contributionService, $contributionID, $changeID === null ? [] : [$changeID], false);
    }

    /**
     * Apply the changes over the values that changed since they were suggested.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    public function confirmReplace(ContributionService $contributionService): void
    {
        $this->approveChanges($contributionService, $this->contributionID, $this->changeIDs, true);
    }

    /**
     * Ask why a contribution's pending changes, or one of them, are rejected.
     *
     * @param int      $contributionID
     * @param int|null $changeID
     *
     * @return void
     */
    public function startRejecting(int $contributionID, ?int $changeID = null): void
    {
        $this->resetErrorBag();
        $this->contributionID = $contributionID;
        $this->changeIDs = $changeID === null ? [] : [$changeID];
        $this->note = '';
        $this->isRejecting = true;
    }

    /**
     * Close the changes being rejected without applying them.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function reject(ContributionService $contributionService): void
    {
        $reviewer = $this->reviewer();

        Validator::make(['note' => $this->note], [
            'note' => ['required', 'string', 'max:1000'],
        ], [], ['note' => __('reason')])->validate();

        try {
            $contributionService->rejectChanges($this->changes($contributionService), $reviewer, trim($this->note));
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->finish();
    }

    /**
     * Stop rejecting or confirming.
     *
     * @return void
     */
    public function cancel(): void
    {
        $this->finish();
    }

    /**
     * Apply the changes once they're checked against the current values.
     *
     * @param ContributionService $contributionService
     * @param int|null            $contributionID
     * @param int[]               $changeIDs
     * @param bool                $isConflictConfirmed
     *
     * @return void
     */
    private function approveChanges(ContributionService $contributionService, ?int $contributionID, array $changeIDs, bool $isConflictConfirmed): void
    {
        $reviewer = $this->reviewer();
        $this->resetErrorBag();
        $this->contributionID = $contributionID;
        $this->changeIDs = $changeIDs;

        try {
            $changes = $this->changes($contributionService);
            $contributionService->approveChanges($changes, $reviewer, $isConflictConfirmed);
        } catch (ContributionConflictException $exception) {
            $formatter = ContributionFormatter::forFields($this->entity($changes->first()), array_map(fn (mixed $value) => [$value], $exception->currentValues));

            $this->changeIDs = $changes->pluck('id')->all();
            $this->changedSince = collect($exception->currentValues)
                ->map(fn (mixed $value, string $key) => [
                    'name' => $formatter->fieldLabel($key),
                    'value' => $formatter->fieldValue($key, $value) ?? __('None'),
                ])
                ->values()
                ->all();
            $this->isConfirmingReplace = true;
            return;
        } catch (ValidationException $exception) {
            $this->finish();
            $this->addError('queue', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException|HttpException $exception) {
            $this->finish();
            $this->addError('queue', $exception->getMessage());
            return;
        }

        $this->finish();
    }

    /**
     * The changes being acted on.
     *
     * @param ContributionService $contributionService
     *
     * @return Collection
     */
    private function changes(ContributionService $contributionService): Collection
    {
        $contribution = Contribution::findOrFail($this->contributionID);

        return $contributionService->pendingChanges($contribution, empty($this->changeIDs) ? null : $this->changeIDs);
    }

    /**
     * The entity the change was made to.
     *
     * @param ContributionChange $change
     *
     * @return Model
     */
    private function entity(ContributionChange $change): Model
    {
        $modelClass = Relation::getMorphedModel($change->model_type) ?? $change->model_type;

        return $modelClass::withoutGlobalScopes()
            ->with(method_exists($modelClass, 'translations') ? ['translations'] : [])
            ->findOrFail($change->model_id);
    }

    /**
     * The signed-in reviewer.
     *
     * @return User
     */
    private function reviewer(): User
    {
        $reviewer = auth()->user();
        abort_unless($reviewer?->can('edit-catalog'), 403);

        return $reviewer;
    }

    /**
     * Close the dialogs and forget the changes acted on.
     *
     * @return void
     */
    private function finish(): void
    {
        $this->isRejecting = false;
        $this->isConfirmingReplace = false;
        $this->contributionID = null;
        $this->changeIDs = [];
        $this->changedSince = [];
        $this->note = '';
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $contributions = Contribution::query()
            ->select(Contribution::TABLE_NAME . '.*')
            ->join(User::TABLE_NAME, User::TABLE_NAME . '.id', '=', Contribution::TABLE_NAME . '.user_id')
            ->whereIn(Contribution::TABLE_NAME . '.id', ContributionChange::where('status', '=', ChangeStatus::Pending)->select('contribution_id'))
            ->whereNull(Contribution::TABLE_NAME . '.import_run_id')
            ->where(Contribution::TABLE_NAME . '.user_id', '!=', auth()->id())
            ->with([
                'user' => fn ($query) => $query->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'fieldChanges' => function ($query) {
                    $query->where('status', '=', ChangeStatus::Pending);
                },
            ])
            ->orderByRaw('DATE(' . Contribution::TABLE_NAME . '.created_at)')
            ->orderByDesc(User::TABLE_NAME . '.reputation_count')
            ->orderBy(Contribution::TABLE_NAME . '.id')
            ->paginate(25);

        foreach ($contributions as $contribution) {
            $contribution->fieldChanges->each->setRelation('contribution', $contribution);
        }

        $changes = $contributions->getCollection()->flatMap->fieldChanges->values();
        $formatter = ContributionFormatter::forChanges($changes);
        $contributionService = app(ContributionService::class);

        return view('livewire.staff.review-queue', [
            'contributions' => $contributions,
            'entryRows' => StaffSubjectSearch::rows($contributions->getCollection()
                ->filter(fn (Contribution $contribution) => $contribution->model_id !== null && class_exists(Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type))
                ->map(fn (Contribution $contribution) => [Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type, (int) $contribution->model_id])
                ->unique(fn (array $pair) => implode(':', $pair))
                ->values()
                ->all()),
            'formatter' => $formatter,
            'authorRecords' => $contributionService->authorRecords($contributions->getCollection()->pluck('user_id')->unique()->values()->all()),
            'voteSummaries' => app(CommunityReviewService::class)->voteSummaries($changes->pluck('id')->all()),
            'unreliableSources' => $contributionService->unreliableSources($contributions->getCollection()
                ->map(fn (Contribution $contribution) => ContributionSourceClassifier::domain($contribution->source_url))
                ->filter()
                ->all()),
            'changedSinceIDs' => $changes
                ->reject(fn (ContributionChange $change) => $contributionService->isSameValue($formatter->currentValue($change), $change->old_value))
                ->pluck('id')
                ->all(),
        ]);
    }
}
