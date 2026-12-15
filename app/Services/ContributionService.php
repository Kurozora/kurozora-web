<?php

namespace App\Services;

use App\Enums\ChangeOperation;
use App\Enums\ChangeStatus;
use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionKind;
use App\Enums\ContributionReviewOutcome;
use App\Enums\ContributionRisk;
use App\Enums\ContributionStatus;
use App\Enums\ContributorTier;
use App\Enums\Importer;
use App\Enums\LockScope;
use App\Enums\ReviewVote;
use App\Enums\StaffActionKind;
use App\Enums\StaffLimit;
use App\Exceptions\ContributionConflictException;
use App\Exceptions\UserTimedOutException;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\ContributionSource;
use App\Models\FieldLock;
use App\Models\ImportRun;
use App\Models\StaffAction;
use App\Models\User;
use App\Notifications\ContributionReviewed;
use App\Observers\ContributionObserver;
use App\Support\ContributionSourceClassifier;
use App\Support\OwnerAlert;
use App\Support\StaffRateLimit;
use Astrotomic\Translatable\Locales;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class ContributionService
{
    /**
     * The number of times anyone can submit changes in a minute.
     *
     * @var int
     */
    const int SUBMISSIONS_PER_MINUTE = 10;

    /**
     * The number of days after which a change that went live without review counts as good.
     *
     * @var int
     */
    const int STOOD_AFTER_DAYS = 14;

    /**
     * The number of days a change waits for review before it expires.
     *
     * @var int
     */
    const int PENDING_EXPIRES_AFTER_DAYS = 30;

    /**
     * The number of changes above which only the owner can roll a user back.
     *
     * @var int
     */
    const int ROLLBACK_OWNER_LIMIT = 50;

    /**
     * The share of bad changes, over the last 100 decided, at which a user stops being Trusted.
     *
     * @var float
     */
    const float TRUSTED_BAD_RATE = 1 / 20;

    /**
     * The share of bad changes, over the last 50 decided, at which a user drops back to Newcomer.
     *
     * @var float
     */
    const float CONTRIBUTOR_BAD_RATE = 1 / 5;

    /**
     * The number of rejected or reverted changes a source needs before reviewers are warned about it.
     *
     * @var int
     */
    const int UNRELIABLE_SOURCE_MINIMUM = 3;

    /**
     * The share of a source's changes rejected or reverted from which reviewers are warned.
     *
     * @var float
     */
    const float UNRELIABLE_SOURCE_SHARE = 0.5;

    /**
     * Record a change to the entity that was made without going through the service.
     *
     * @param Model     $entity
     * @param array     $values The old and new value of each changed field.
     * @param User|null $author
     * @param int       $kind
     *
     * @return Contribution|null
     */
    public function recordApplied(Model $entity, array $values, ?User $author, int $kind = ContributionKind::Update): ?Contribution
    {
        $run = ImportRun::current();
        $changes = $this->changeRows($entity, $values);

        if (empty($changes) && $kind === ContributionKind::Update) {
            return null;
        }

        return DB::transaction(function () use ($entity, $changes, $author, $kind, $run) {
            $contribution = $this->createContribution($entity, $kind, ContributionStatus::Applied, $run === null ? $author : null, $run);
            $this->insertChanges($contribution, $changes, ChangeStatus::Applied);

            if ($run === null && $author !== null && $kind === ContributionKind::Update) {
                $this->lockChangedFields($contribution);
            }

            return $contribution;
        });
    }

    /**
     * Apply what an importer reports about the entity within the rules for importers.
     *
     * @param Model $entity
     * @param array $attributes
     * @param int   $importer
     *
     * @return array
     */
    public function import(Model $entity, array $attributes, int $importer): array
    {
        return $this->importMany([[$entity, $attributes]], $importer)[0];
    }

    /**
     * Apply what an importer reports about several entities within the rules for importers.
     *
     * @param array $reports Each entity with the attributes reported for it.
     * @param int   $importer
     *
     * @return array
     */
    public function importMany(array $reports, int $importer): array
    {
        if (empty($reports)) {
            return [];
        }

        $run = ImportRun::current();
        $isDryRun = $run?->is_dry_run ?? false;
        $isForced = $run?->is_forced ?? false;
        $splitReports = [];
        $entitiesNeedingTranslations = [];

        foreach ($reports as $index => [$entity, $attributes]) {
            $splitReports[$index] = $this->splitAttributes($entity, $attributes);

            if (array_any(array_keys($splitReports[$index][0]), fn (string $key) => str_starts_with($key, 'translations.'))) {
                $entitiesNeedingTranslations[] = $entity;
            }
        }

        if (!empty($entitiesNeedingTranslations)) {
            new EloquentCollection($entitiesNeedingTranslations)->loadMissing('translations');
        }

        $locksByEntity = $this->importerLocks(array_column($reports, 0));
        $totalCounts = ['applied' => 0, 'unchanged' => 0, 'refused' => 0, 'locked' => 0, 'suggested' => 0];
        $results = [];

        foreach ($reports as $index => [$entity]) {
            [$reportedValues, $otherAttributes] = $splitReports[$index];
            $plan = $this->planImport($entity, $reportedValues, $locksByEntity[$entity->getMorphClass() . ':' . $entity->getKey()] ?? collect(), $importer, $isForced, $run !== null);

            if (!$isDryRun) {
                $this->writeImport($entity, $otherAttributes, $plan, $importer, $run);
            }

            foreach ($plan['counts'] as $outcome => $count) {
                $totalCounts[$outcome] += $count;
            }

            $results[$index] = ['counts' => $plan['counts'], 'applied' => $plan['applied'], 'suggested' => $plan['suggested']];
        }

        $run?->addToStats($totalCounts);

        return $results;
    }

    /**
     * The lines a dry run prints for what an import would do to one entity.
     *
     * @param array $result
     *
     * @return array
     */
    public static function dryRunLines(array $result): array
    {
        $lines = [];

        foreach (['applied' => 'Would change', 'suggested' => 'Would suggest'] as $outcome => $verb) {
            foreach ($result[$outcome] as $key => [$oldValue, $newValue]) {
                $lines[] = $verb . ' ' . $key . ': ' . json_encode($oldValue, JSON_UNESCAPED_UNICODE) . ' → ' . json_encode($newValue, JSON_UNESCAPED_UNICODE);
            }
        }

        return $lines;
    }

    /**
     * Save what the plan applies, suggests and notes for one entity.
     *
     * @param Model          $entity
     * @param array          $otherAttributes
     * @param array          $plan
     * @param int            $importer
     * @param ImportRun|null $run
     *
     * @return void
     */
    private function writeImport(Model $entity, array $otherAttributes, array $plan, int $importer, ?ImportRun $run): void
    {
        ['applied' => $applied, 'suggested' => $suggested, 'changedLocks' => $changedLocks] = $plan;

        DB::transaction(function () use ($entity, $otherAttributes, $applied, $suggested, $changedLocks, $importer, $run) {
            if (!empty($applied) || !empty($otherAttributes)) {
                foreach ($otherAttributes as $attribute => $value) {
                    $entity->setAttribute($attribute, $value);
                }

                foreach ($applied as $key => [, $newValue]) {
                    $this->setFieldValue($entity, $key, $newValue);
                }

                ContributionObserver::withoutRecording(fn () => $entity->save());
            }

            if (!empty($applied)) {
                $contribution = $this->createContribution($entity, ContributionKind::Update, ContributionStatus::Applied, null, $run);
                $this->insertChanges($contribution, $this->changeRows($entity, $applied), ChangeStatus::Applied);
            }

            if (!empty($suggested)) {
                $this->supersedeSuggestions($entity, array_keys($suggested), $importer);

                $contribution = $this->createContribution($entity, ContributionKind::Update, ContributionStatus::Pending, null, $run);
                $this->insertChanges($contribution, $this->changeRows($entity, $suggested), ChangeStatus::Pending);
            }

            foreach ($changedLocks as $lock) {
                $lock->save();
            }
        });
    }

    /**
     * Set the fields still holding their expected values on behalf of an import run.
     *
     * @param Model     $entity
     * @param array     $values The expected and new value of each field.
     * @param ImportRun $run
     * @param int       $kind
     * @param int|null  $revertsContributionID
     *
     * @return array The fields left alone.
     */
    public function setFieldsForRun(Model $entity, array $values, ImportRun $run, int $kind, ?int $revertsContributionID = null): array
    {
        return DB::transaction(function () use ($entity, $values, $run, $kind, $revertsContributionID) {
            $entity = $entity->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($entity->getKey())
                ->load('translations');
            $setValues = [];
            $skippedKeys = [];

            foreach ($values as $key => [$expectedValue, $newValue]) {
                $field = $entity::contributionField($key);
                $currentValue = $field->normalize($entity->contributionValue($key));

                if (!$this->isSameValue($currentValue, $field->normalize($expectedValue))) {
                    $skippedKeys[] = $key;
                    continue;
                }

                $this->setFieldValue($entity, $key, $newValue);
                $setValues[$key] = $currentValue;
            }

            if (empty($setValues)) {
                return $skippedKeys;
            }

            ContributionObserver::withoutRecording(fn () => $entity->save());

            $changedValues = [];

            foreach ($setValues as $key => $previousValue) {
                $changedValues[$key] = [$previousValue, $entity->contributionValue($key)];
            }

            $contribution = $this->createContribution($entity, $kind, ContributionStatus::Applied, null, $run, ['reverts_contribution_id' => $revertsContributionID]);
            $this->insertChanges($contribution, $this->changeRows($entity, $changedValues), ChangeStatus::Applied);

            return $skippedKeys;
        });
    }

    /**
     * Soft delete the entity on behalf of an import run.
     *
     * @param Model     $entity
     * @param ImportRun $run
     * @param int|null  $revertsContributionID
     *
     * @return void
     */
    public function deleteForRun(Model $entity, ImportRun $run, ?int $revertsContributionID = null): void
    {
        DB::transaction(function () use ($entity, $run, $revertsContributionID) {
            $entity = $entity->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($entity->getKey());

            ContributionObserver::withoutRecording(fn () => $entity->delete());

            $this->createContribution($entity, ContributionKind::Delete, ContributionStatus::Applied, null, $run, ['reverts_contribution_id' => $revertsContributionID]);
        });
    }

    /**
     * Restore the soft deleted entity on behalf of an import run.
     *
     * @param Model     $entity
     * @param ImportRun $run
     * @param int|null  $revertsContributionID
     *
     * @return void
     */
    public function restoreForRun(Model $entity, ImportRun $run, ?int $revertsContributionID = null): void
    {
        DB::transaction(function () use ($entity, $run, $revertsContributionID) {
            $entity = $entity->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($entity->getKey());

            ContributionObserver::withoutRecording(fn () => $entity->restore());

            $this->createContribution($entity, ContributionKind::Restore, ContributionStatus::Applied, null, $run, ['reverts_contribution_id' => $revertsContributionID]);
        });
    }

    /**
     * Apply someone's changes to the entity, or keep them for review.
     *
     * @param Model       $entity
     * @param array       $values The seen and new value of each field.
     * @param User        $author
     * @param string|null $note
     * @param string|null $sourceURL
     *
     * @return Contribution|null
     * @throws ValidationException
     * @throws ContributionConflictException
     * @throws AuthorizationException
     * @throws UserTimedOutException
     * @throws TooManyRequestsHttpException
     */
    public function submit(Model $entity, array $values, User $author, ?string $note = null, ?string $sourceURL = null): ?Contribution
    {
        $isLive = $author->can('edit-catalog');
        $timeout = $author->activeTimeout()->first();

        if ($timeout?->isActive()) {
            throw new UserTimedOutException($timeout, __('You can’t suggest changes while you’re in a timeout.'));
        }

        if (!$isLive && !$author->canContribute()) {
            throw new AuthorizationException(__('Confirm your email address to suggest changes.'));
        }

        $changedValues = [];

        foreach ($values as $key => [$seenValue, $newValue]) {
            $field = $entity::contributionField($key)
                ?? throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');
            $seenValue = $this->blankToNull($field->normalize($seenValue));
            $newValue = $this->blankToNull($field->normalize($newValue));

            if (!$this->isSameValue($seenValue, $newValue)) {
                $changedValues[$key] = [$seenValue, $newValue];
            }
        }

        if (empty($changedValues)) {
            return null;
        }

        $rateLimitKey = 'contribution-submissions:' . $author->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::SUBMISSIONS_PER_MINUTE)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re suggesting changes too quickly. Try again in a minute.'));
        }

        RateLimiter::hit($rateLimitKey);

        $this->validateValues($entity, array_map(fn (array $value) => $value[1], $changedValues));

        return DB::transaction(function () use ($entity, $changedValues, $author, $note, $sourceURL) {
            $entity = $entity->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($entity->getKey())
                ->load('translations');
            $currentValues = [];

            foreach ($changedValues as $key => [$seenValue]) {
                $currentValue = $entity::contributionField($key)->normalize($entity->contributionValue($key));

                if (!$this->isSameValue($currentValue, $seenValue)) {
                    $currentValues[$key] = $currentValue;
                }
            }

            if (!empty($currentValues)) {
                throw new ContributionConflictException($currentValues, __('Someone changed this since you opened it. Check the new values and save again.'));
            }

            $contributorLocks = $this->contributorLocks($entity);
            $liveValues = [];
            $pendingValues = [];

            foreach ($changedValues as $key => [$seenValue, $newValue]) {
                $risk = $entity::contributionField($key)->riskFor($seenValue, $newValue);

                if ($this->goesLive($key, $risk, $author, $contributorLocks)) {
                    $liveValues[$key] = [$seenValue, $newValue];
                } else {
                    $pendingValues[$key] = [$seenValue, $newValue];
                }
            }

            $replacedChanges = ContributionChange::awaitingReview()
                ->where('model_type', '=', $entity->getMorphClass())
                ->where('model_id', '=', $entity->getKey())
                ->whereIn('field', array_keys($changedValues))
                ->whereRelation('contribution', 'user_id', '=', $author->id)
                ->lockForUpdate()
                ->get(['id', 'contribution_id']);

            if (!empty($pendingValues)) {
                $this->ensurePendingCapAllows($author, count($pendingValues) - $replacedChanges->count());
            }

            if (blank($sourceURL) && collect($pendingValues)->contains(fn (array $value, string $key) => $this->needsSource($entity::contributionField($key)->riskFor($value[0], $value[1])))) {
                throw ValidationException::withMessages([
                    'sourceURL' => __('Add a source for changes to titles, dates, and details. Descriptions and taglines can go without one.'),
                ]);
            }

            if ($replacedChanges->isNotEmpty()) {
                ContributionChange::whereKey($replacedChanges->pluck('id'))
                    ->update(['status' => ChangeStatus::Superseded]);
            }

            foreach ($liveValues as $key => [, $newValue]) {
                $this->setFieldValue($entity, $key, $newValue);
            }

            if (!empty($liveValues)) {
                ContributionObserver::withoutRecording(fn () => $entity->save());
            }

            $recordedValues = [];

            foreach ($liveValues as $key => [$seenValue]) {
                $recordedValues[$key] = [$seenValue, $entity->contributionValue($key)];
            }

            $contribution = $this->createContribution($entity, ContributionKind::Update, empty($liveValues) ? ContributionStatus::Pending : ContributionStatus::Applied, $author, null, [
                'note' => $note,
                'source_url' => $sourceURL,
            ]);
            $this->insertChanges($contribution, $this->changeRows($entity, $recordedValues), ChangeStatus::Applied);
            $this->insertChanges($contribution, $this->changeRows($entity, $pendingValues), ChangeStatus::Pending);

            if (!empty($liveValues)) {
                $this->lockChangedFields($contribution, ContributionChange::where('contribution_id', '=', $contribution->id)
                    ->where('status', '=', ChangeStatus::Applied)
                    ->pluck('id')
                    ->all());
            }

            $this->settleContributions([$contribution->id, ...$replacedChanges->pluck('contribution_id')->unique()->values()->all()]);

            return $contribution;
        });
    }

    /**
     * Whether a change of the risk to the field goes live without review for the author.
     *
     * @param string     $key
     * @param int        $risk
     * @param User       $author
     * @param Collection $contributorLocks
     *
     * @return bool
     */
    public function goesLive(string $key, int $risk, User $author, Collection $contributorLocks): bool
    {
        if ($author->can('edit-catalog')) {
            return true;
        }

        if ($contributorLocks->contains(fn (FieldLock $lock) => $lock->field === null || $lock->field === $key)) {
            return false;
        }

        $maxLiveRisk = $author->effectiveContributorTier()->maxLiveRisk();

        return $maxLiveRisk !== null && $risk <= $maxLiveRisk;
    }

    /**
     * Whether a change of the risk needs a source when it waits for review.
     *
     * @param int $risk
     *
     * @return bool
     */
    public function needsSource(int $risk): bool
    {
        return $risk >= ContributionRisk::Medium;
    }

    /**
     * The entity's active locks that make contributors' changes wait for review.
     *
     * @param Model $entity
     *
     * @return EloquentCollection
     */
    public function contributorLocks(Model $entity): EloquentCollection
    {
        return FieldLock::where('model_type', '=', $entity->getMorphClass())
            ->where('model_id', '=', $entity->getKey())
            ->whereNull('released_at')
            ->whereRaw('(blocks & ?) <> 0', [LockScope::Contributors])
            ->get(['id', 'field']);
    }

    /**
     * Validate new values of the entity's fields.
     *
     * @param Model $entity
     * @param array $newValues
     *
     * @return void
     * @throws ValidationException
     */
    public function validateValues(Model $entity, array $newValues): void
    {
        $rules = [];
        $attributeNames = [];
        $missingTitleKeys = [];
        $locales = app(Locales::class);

        foreach ($newValues as $key => $value) {
            $field = $entity::contributionField($key)
                ?? throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');
            $rules += $field->validationRules($entity, $key);
            $attributeNames[$key] = $field->name;

            if ($field->location !== ContributionFieldLocation::Translation) {
                continue;
            }

            $locale = explode('.', $key)[1];
            $titleKey = 'translations.' . $locale . '.title';

            if (!$locales->has($locale)) {
                $missingTitleKeys[$key] = __('This language isn’t supported.');
            } else if ($entity->translate($locale, false) === null && blank($newValues[$titleKey] ?? null)) {
                $missingTitleKeys[$titleKey] = __('Add a title in this language first.');
            }
        }

        Validator::make(Arr::undot($newValues), $rules, [], $attributeNames)
            ->after(function ($validator) use ($missingTitleKeys) {
                foreach ($missingTitleKeys as $key => $message) {
                    $validator->errors()->add($key, $message);
                }
            })
            ->validate();
    }

    /**
     * Set a change's field back to the value it replaced.
     *
     * @param ContributionChange $change
     * @param User               $reviewer
     * @param string             $note
     *
     * @return Contribution
     * @throws ConflictHttpException
     * @throws TooManyRequestsHttpException
     */
    public function revertChange(ContributionChange $change, User $reviewer, string $note): Contribution
    {
        StaffRateLimit::hit($reviewer, StaffLimit::Reverts);

        return $this->revertAppliedChange($change, $reviewer, $note, true);
    }

    /**
     * Set an applied change's field back to the value it replaced.
     *
     * @param ContributionChange $change
     * @param User               $reviewer
     * @param string             $note
     * @param bool               $notifiesAuthor
     *
     * @return Contribution
     * @throws ConflictHttpException
     */
    private function revertAppliedChange(ContributionChange $change, User $reviewer, string $note, bool $notifiesAuthor): Contribution
    {
        return DB::transaction(function () use ($change, $reviewer, $note, $notifiesAuthor) {
            $entity = $this->entityReference($change)
                ->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($change->model_id)
                ->load('translations');
            $change = ContributionChange::lockForUpdate()->findOrFail($change->id);

            if ($change->status->isNot(ChangeStatus::Applied) || $change->reverted_by_change_id !== null) {
                throw new ConflictHttpException(__('This change was already reverted.'));
            }

            $field = $entity::contributionField($change->field)
                ?? throw new ConflictHttpException(__('This field can’t be edited anymore.'));
            $currentValue = $field->normalize($entity->contributionValue($change->field));
            $isChangedSince = ContributionChange::where('model_type', '=', $change->model_type)
                ->where('model_id', '=', $change->model_id)
                ->where('field', '=', $change->field)
                ->where('status', '=', ChangeStatus::Applied)
                ->where(function ($query) use ($change) {
                    $query->where('applied_at', '>', $change->applied_at)
                        ->orWhere(function ($query) use ($change) {
                            $query->where('applied_at', '=', $change->applied_at)
                                ->where('id', '>', $change->id);
                        });
                })
                ->exists();

            if ($isChangedSince || !$this->isSameValue($currentValue, $field->normalize($change->new_value))) {
                throw new ConflictHttpException(__('This field changed since, so the change can’t be reverted. Edit the field instead.'));
            }

            $previousValue = $this->blankToNull($change->old_value);

            if ($previousValue === null && $field->isRequired($entity)) {
                throw new ConflictHttpException(__('This field can’t be empty, so the change can’t be reverted. Edit the field instead.'));
            }

            $this->setFieldValue($entity, $change->field, $previousValue);
            ContributionObserver::withoutRecording(fn () => $entity->save());

            $contribution = $this->createContribution($entity, ContributionKind::Revert, ContributionStatus::Applied, $reviewer, null, [
                'note' => $note,
                'reverts_contribution_id' => $change->contribution_id,
            ]);
            $this->insertChanges($contribution, $this->changeRows($entity, [
                $change->field => [$currentValue, $entity->contributionValue($change->field)],
            ]), ChangeStatus::Applied);

            ContributionChange::whereKey($change->id)->update([
                'reverted_by_change_id' => ContributionChange::where('contribution_id', '=', $contribution->id)->value('id'),
            ]);
            $this->lockChangedFields($contribution);

            $revertedAuthorID = Contribution::whereKey($change->contribution_id)->value('user_id');

            if ($revertedAuthorID !== null) {
                $this->recomputeContributorTier($revertedAuthorID);

                if ($revertedAuthorID !== $reviewer->id) {
                    $this->recordSourceOutcome(Contribution::findOrFail($change->contribution_id), 'reverted_count', 1);
                }

                if ($notifiesAuthor && $revertedAuthorID !== $reviewer->id) {
                    User::find($revertedAuthorID)?->notify(new ContributionReviewed(ContributionReviewOutcome::Reverted, $entity->title, 1));
                }
            }

            StaffAction::record(StaffActionKind::RevertChange, $entity, $reviewer, [
                'field' => $change->field,
                'contribution_change_id' => $change->id,
            ]);

            return $contribution;
        });
    }

    /**
     * Apply pending changes from one contribution after review.
     *
     * @param Collection $changes
     * @param User       $reviewer
     * @param bool       $isConflictConfirmed Whether to replace values that changed since the changes were suggested.
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     * @throws ContributionConflictException
     * @throws TooManyRequestsHttpException
     * @throws ValidationException
     */
    public function approveChanges(Collection $changes, User $reviewer, bool $isConflictConfirmed = false): void
    {
        foreach ($changes as $change) {
            StaffRateLimit::hit($reviewer, StaffLimit::Approvals);
        }

        $this->applyApprovedChanges($changes, $reviewer, $isConflictConfirmed, true);
    }

    /**
     * Apply pending changes that community review approved.
     *
     * @param Collection $changes
     * @param User       $decidingReviewer The reviewer whose vote settled the changes.
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     * @throws ContributionConflictException
     * @throws ValidationException
     */
    public function approveChangesByCommunity(Collection $changes, User $decidingReviewer): void
    {
        $this->applyApprovedChanges($changes, $decidingReviewer, false, false);
    }

    /**
     * Apply pending changes from one contribution.
     *
     * @param Collection $changes
     * @param User       $reviewer
     * @param bool       $isConflictConfirmed
     * @param bool       $isStaffReview
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     * @throws ContributionConflictException
     * @throws ValidationException
     */
    private function applyApprovedChanges(Collection $changes, User $reviewer, bool $isConflictConfirmed, bool $isStaffReview): void
    {
        $firstChange = $changes->first() ?? throw new InvalidArgumentException('There are no changes to approve.');

        DB::transaction(function () use ($changes, $firstChange, $reviewer, $isConflictConfirmed, $isStaffReview) {
            $entity = $this->entityReference($firstChange)
                ->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($firstChange->model_id)
                ->load('translations');
            $changes = $this->lockReviewableChanges($changes, $reviewer);
            $currentValues = [];
            $changedSince = [];

            foreach ($changes as $change) {
                $field = $entity::contributionField($change->field)
                    ?? throw new ConflictHttpException(__('This field can’t be edited anymore.'));
                $currentValues[$change->id] = $field->normalize($entity->contributionValue($change->field));

                if (!$this->isSameValue($currentValues[$change->id], $field->normalize($change->old_value))) {
                    $changedSince[$change->field] = $currentValues[$change->id];
                }
            }

            if (!empty($changedSince) && !$isConflictConfirmed) {
                throw new ContributionConflictException($changedSince, __('This field changed since the change was suggested. Check the current value, then approve again to replace it.'));
            }

            $appliedChanges = $changes->reject(fn (ContributionChange $change) => $this->isSameValue($currentValues[$change->id], $change->new_value));
            $this->validateValues($entity, $appliedChanges->mapWithKeys(fn (ContributionChange $change) => [$change->field => $change->new_value])->all());

            foreach ($appliedChanges as $change) {
                $this->setFieldValue($entity, $change->field, $change->new_value);
            }

            if ($appliedChanges->isNotEmpty()) {
                ContributionObserver::withoutRecording(fn () => $entity->save());
            }

            $reviewedAt = now();

            foreach ($changes as $change) {
                $isApplied = $appliedChanges->contains('id', $change->id);

                ContributionChange::whereKey($change->id)->update($isApplied ? [
                    'old_value' => $this->encodeValue($currentValues[$change->id]),
                    'risk' => $entity::contributionField($change->field)->riskFor($currentValues[$change->id], $change->new_value),
                    'status' => ChangeStatus::Applied,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => $reviewedAt,
                    'applied_at' => $reviewedAt,
                ] : [
                    'status' => ChangeStatus::Superseded,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => $reviewedAt,
                ]);
            }

            $authorID = $changes->first()->contribution->user_id;
            $this->lockChangedFields($changes->first()->contribution, $appliedChanges->pluck('id')->all());
            $this->settleContributions([$firstChange->contribution_id]);

            if ($appliedChanges->isNotEmpty()) {
                User::whereKey($authorID)
                    ->where('is_contributor', '=', false)
                    ->update(['is_contributor' => true]);
                User::find($authorID)?->notify(new ContributionReviewed(ContributionReviewOutcome::Approved, $entity->title, $appliedChanges->count()));
            }

            $this->recomputeContributorTier($authorID);
            $this->recordSourceOutcome($changes->first()->contribution, 'accepted_count', $appliedChanges->count());
            app(CommunityReviewService::class)->settleVotes($appliedChanges->pluck('id')->all(), ReviewVote::Approve);

            if ($isStaffReview) {
                StaffAction::record(StaffActionKind::ApproveChange, $entity, $reviewer, [
                    'contribution_change_ids' => $changes->pluck('id')->all(),
                ]);
            }
        });
    }

    /**
     * Close pending changes from one contribution without applying them.
     *
     * @param Collection $changes
     * @param User       $reviewer
     * @param string     $note
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     */
    public function rejectChanges(Collection $changes, User $reviewer, string $note): void
    {
        $this->applyRejectedChanges($changes, $reviewer, $note, true);
    }

    /**
     * Close pending changes that community review rejected.
     *
     * @param Collection $changes
     * @param User       $decidingReviewer The reviewer whose vote settled the changes.
     * @param string     $note
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     */
    public function rejectChangesByCommunity(Collection $changes, User $decidingReviewer, string $note): void
    {
        $this->applyRejectedChanges($changes, $decidingReviewer, $note, false);
    }

    /**
     * Close pending changes from one contribution without applying them.
     *
     * @param Collection $changes
     * @param User       $reviewer
     * @param string     $note
     * @param bool       $isStaffReview
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     */
    private function applyRejectedChanges(Collection $changes, User $reviewer, string $note, bool $isStaffReview): void
    {
        $firstChange = $changes->first() ?? throw new InvalidArgumentException('There are no changes to reject.');

        DB::transaction(function () use ($changes, $firstChange, $reviewer, $note, $isStaffReview) {
            $changes = $this->lockReviewableChanges($changes, $reviewer);

            ContributionChange::whereKey($changes->pluck('id'))->update([
                'status' => ChangeStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);

            $this->settleContributions([$firstChange->contribution_id]);
            $this->recomputeContributorTier($changes->first()->contribution->user_id);
            $this->recordSourceOutcome($changes->first()->contribution, 'rejected_count', $changes->count());
            app(CommunityReviewService::class)->settleVotes($changes->pluck('id')->all(), ReviewVote::Reject);

            $entity = $this->entityReference($firstChange)
                ->newQueryWithoutScopes()
                ->with('translations')
                ->find($firstChange->model_id);
            User::find($changes->first()->contribution->user_id)?->notify(new ContributionReviewed(ContributionReviewOutcome::Rejected, (string) $entity?->title, $changes->count(), $note));

            if ($isStaffReview) {
                StaffAction::record(StaffActionKind::RejectChange, $this->entityReference($firstChange), $reviewer, [
                    'contribution_change_ids' => $changes->pluck('id')->all(),
                ]);
            }
        });
    }

    /**
     * Take back a change waiting for review.
     *
     * @param ContributionChange $change
     * @param User               $author
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     */
    public function withdrawChange(ContributionChange $change, User $author): void
    {
        DB::transaction(function () use ($change, $author) {
            $change = ContributionChange::with('contribution')
                ->lockForUpdate()
                ->findOrFail($change->id);

            if ($change->contribution->user_id !== $author->id) {
                throw new AuthorizationException(__('You can only withdraw your own changes.'));
            }

            if ($change->status->isNot(ChangeStatus::Pending)) {
                throw new ConflictHttpException(__('This change was already reviewed or withdrawn.'));
            }

            ContributionChange::whereKey($change->id)->update(['status' => ChangeStatus::Withdrawn]);
            $this->settleContributions([$change->contribution_id]);
        });
    }

    /**
     * The contribution's changes waiting for review.
     *
     * @param Contribution $contribution
     * @param array|null   $changeIDs The changes to pick, or every pending change when null.
     *
     * @return EloquentCollection
     * @throws ConflictHttpException
     */
    public function pendingChanges(Contribution $contribution, ?array $changeIDs = null): EloquentCollection
    {
        $changes = ContributionChange::where('contribution_id', '=', $contribution->id)
            ->where('status', '=', ChangeStatus::Pending)
            ->when($changeIDs !== null, fn ($query) => $query->whereKey($changeIDs))
            ->get();

        if ($changes->isEmpty() || ($changeIDs !== null && $changes->count() !== count(array_unique($changeIDs)))) {
            throw new ConflictHttpException(__('This change was already reviewed or withdrawn.'));
        }

        return $changes;
    }

    /**
     * Refuse new pending changes that would take the author past their tier's cap.
     *
     * @param User $author
     * @param int  $addedCount
     *
     * @return void
     * @throws TooManyRequestsHttpException
     */
    private function ensurePendingCapAllows(User $author, int $addedCount): void
    {
        $pendingCap = $author->can('edit-catalog') ? null : $author->effectiveContributorTier()->pendingCap();

        if ($pendingCap === null || $addedCount <= 0) {
            return;
        }

        $pendingCount = ContributionChange::awaitingReview()
            ->whereRelation('contribution', 'user_id', '=', $author->id)
            ->count();

        if ($pendingCount + $addedCount > $pendingCap) {
            throw new TooManyRequestsHttpException(null, trans_choice('You have :count change waiting for review. Suggest more once some are reviewed.|You have :count changes waiting for review. Suggest more once some are reviewed.', $pendingCount));
        }
    }

    /**
     * Work out the author's tier from their editing record.
     *
     * @param int $userID
     *
     * @return void
     */
    public function recomputeContributorTier(int $userID): void
    {
        $user = User::find($userID);

        if ($user === null) {
            return;
        }

        $record = $this->contributorRecord($user);
        $tier = match (true) {
            $record['accepted'] >= ContributorTier::Trusted()->minimumAcceptedChanges() && $record['badRate100'] < self::TRUSTED_BAD_RATE => ContributorTier::Trusted,
            $record['accepted'] >= ContributorTier::Contributor()->minimumAcceptedChanges() && $record['badRate50'] < self::CONTRIBUTOR_BAD_RATE => ContributorTier::Contributor,
            default => ContributorTier::Newcomer,
        };

        if (($user->contributor_tier?->value ?? ContributorTier::Newcomer) !== $tier) {
            $user->forceFill(['contributor_tier' => $tier])->saveQuietly();
        }
    }

    /**
     * Count decided changes against the domain of the contribution's source.
     *
     * @param Contribution $contribution
     * @param string       $column The `contribution_sources` count to raise.
     * @param int          $count
     *
     * @return void
     */
    private function recordSourceOutcome(Contribution $contribution, string $column, int $count): void
    {
        $domain = ContributionSourceClassifier::domain($contribution->source_url);

        if ($domain === null || $count <= 0 || $contribution->user_id === null || !in_array($column, ['accepted_count', 'rejected_count', 'reverted_count'], true)) {
            return;
        }

        ContributionSource::upsert([[
            'domain' => $domain,
            $column => $count,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['domain'], [
            $column => DB::raw($column . ' + ' . $count),
            'updated_at' => now(),
        ]);
    }

    /**
     * The domains among the given ones whose changes were often rejected or reverted.
     *
     * @param string[] $domains
     *
     * @return array Keyed by domain.
     */
    public function unreliableSources(array $domains): array
    {
        if (empty($domains)) {
            return [];
        }

        return ContributionSource::whereIn('domain', array_values(array_unique($domains)))
            ->get()
            ->filter(function (ContributionSource $source) {
                $badCount = $source->rejected_count + $source->reverted_count;

                return $badCount >= self::UNRELIABLE_SOURCE_MINIMUM
                    && $badCount / max(1, $badCount + $source->accepted_count) >= self::UNRELIABLE_SOURCE_SHARE;
            })
            ->mapWithKeys(fn (ContributionSource $source) => [$source->domain => [
                'bad' => $source->rejected_count + $source->reverted_count,
                'decided' => $source->rejected_count + $source->reverted_count + $source->accepted_count,
            ]])
            ->all();
    }

    /**
     * Where the user stands in the tiers and what the next one needs.
     *
     * @param User $user
     *
     * @return array
     */
    public function contributorProgress(User $user): array
    {
        $record = $this->contributorRecord($user);
        $tier = $user->effectiveContributorTier();
        $nextTier = match ($tier->value) {
            ContributorTier::Newcomer => ContributorTier::Contributor(),
            ContributorTier::Contributor => ContributorTier::Trusted(),
            default => null,
        };
        $accountDays = (int) floor($user->created_at?->diffInDays(now()) ?? 0);

        return [
            'tier' => $tier,
            'accepted' => $record['accepted'],
            'nextTier' => $nextTier,
            'acceptedNeeded' => $nextTier === null ? 0 : max(0, $nextTier->minimumAcceptedChanges() - $record['accepted']),
            'daysNeeded' => $nextTier === null ? 0 : max(0, $nextTier->minimumAccountDays() - $accountDays),
            'isBadRateTooHigh' => match ($nextTier?->value) {
                ContributorTier::Trusted => $record['badRate100'] >= self::TRUSTED_BAD_RATE,
                ContributorTier::Contributor => $record['badRate50'] >= self::CONTRIBUTOR_BAD_RATE,
                default => false,
            },
            'progress' => $nextTier === null ? 1 : min(1, $record['accepted'] / max(1, $nextTier->minimumAcceptedChanges())),
        ];
    }

    /**
     * The number of accepted and of rejected or reverted changes by each author.
     *
     * @param int[] $userIDs
     *
     * @return array Keyed by user ID.
     */
    public function authorRecords(array $userIDs): array
    {
        if (empty($userIDs)) {
            return [];
        }

        return DB::table(ContributionChange::TABLE_NAME . ' as changes')
            ->join(Contribution::TABLE_NAME . ' as contributions', 'contributions.id', '=', 'changes.contribution_id')
            ->whereIn('contributions.user_id', $userIDs)
            ->whereNull('contributions.import_run_id')
            ->groupBy('contributions.user_id')
            ->selectRaw('contributions.user_id, SUM(changes.status = ? AND changes.reviewed_by IS NOT NULL AND changes.reverted_by_change_id IS NULL) AS accepted, SUM(changes.status = ? OR changes.reverted_by_change_id IS NOT NULL) AS bad', [ChangeStatus::Applied, ChangeStatus::Rejected])
            ->get()
            ->mapWithKeys(fn (object $record) => [(int) $record->user_id => [
                'accepted' => (int) $record->accepted,
                'bad' => (int) $record->bad,
            ]])
            ->all();
    }

    /**
     * The user's editing record since their last reset to Newcomer.
     *
     * @param User $user
     *
     * @return array The accepted count, and the bad rate over the last 100 and last 50 decided changes.
     */
    public function contributorRecord(User $user): array
    {
        $resetAt = StaffAction::where('action', '=', StaffActionKind::ResetContributorTier)
            ->where('subject_type', '=', $user->getMorphClass())
            ->where('subject_id', '=', $user->id)
            ->max('created_at');
        $changesTable = ContributionChange::TABLE_NAME;
        $contributionsTable = Contribution::TABLE_NAME;
        $stoodBefore = now()->subDays(self::STOOD_AFTER_DAYS);
        $userChanges = fn () => DB::table($changesTable . ' as changes')
            ->join($contributionsTable . ' as contributions', 'contributions.id', '=', 'changes.contribution_id')
            ->where('contributions.user_id', '=', $user->id)
            ->whereNull('contributions.import_run_id')
            ->where('contributions.kind', '!=', ContributionKind::Revert)
            ->when($resetAt !== null, fn ($query) => $query->where('changes.created_at', '>', $resetAt));
        $decidedChanges = $userChanges()
            ->leftJoin($changesTable . ' as reverts', 'reverts.id', '=', 'changes.reverted_by_change_id')
            ->leftJoin($contributionsTable . ' as revert_contributions', 'revert_contributions.id', '=', 'reverts.contribution_id')
            ->where(function ($query) use ($stoodBefore) {
                $query->where('changes.status', '=', ChangeStatus::Rejected)
                    ->orWhere(function ($query) use ($stoodBefore) {
                        $query->where('changes.status', '=', ChangeStatus::Applied)
                            ->where(function ($query) use ($stoodBefore) {
                                $query->whereNotNull('changes.reviewed_by')
                                    ->orWhereNotNull('changes.reverted_by_change_id')
                                    ->orWhere('changes.applied_at', '<=', $stoodBefore);
                            });
                    });
            })
            ->orderByRaw('COALESCE(changes.reviewed_at, changes.applied_at) DESC')
            ->limit(100)
            ->get(['changes.status', 'changes.reviewed_by', 'changes.reverted_by_change_id', 'revert_contributions.user_id as reverter_id']);

        $outcomes = $decidedChanges->map(fn (object $change) => match (true) {
            $change->reverted_by_change_id !== null && (int) $change->reverter_id !== $user->id => 'bad',
            (int) $change->status === ChangeStatus::Rejected => 'bad',
            $change->reviewed_by !== null => 'accepted',
            default => 'stood',
        });
        $badRate = fn (int $count) => $outcomes->take($count)->isEmpty()
            ? 0
            : $outcomes->take($count)->filter(fn (string $outcome) => $outcome === 'bad')->count() / $outcomes->take($count)->count();

        return [
            'accepted' => $userChanges()
                ->where('changes.status', '=', ChangeStatus::Applied)
                ->whereNotNull('changes.reviewed_by')
                ->whereNull('changes.reverted_by_change_id')
                ->count(),
            'badRate100' => $badRate(100),
            'badRate50' => $badRate(50),
        ];
    }

    /**
     * Close the changes that waited too long for review, and tell their authors.
     *
     * @return int The number of expired changes.
     */
    public function expirePendingChanges(): int
    {
        $expiredCount = 0;

        ContributionChange::awaitingReview()
            ->where('created_at', '<', now()->subDays(self::PENDING_EXPIRES_AFTER_DAYS))
            ->with('contribution')
            ->chunkById(500, function (EloquentCollection $changes) use (&$expiredCount) {
                DB::transaction(function () use ($changes, &$expiredCount) {
                    $expiredCount += ContributionChange::whereKey($changes->pluck('id'))
                        ->where('status', '=', ChangeStatus::Pending)
                        ->update(['status' => ChangeStatus::Expired]);

                    $this->settleContributions($changes->pluck('contribution_id')->unique()->values()->all());

                    foreach ($changes->groupBy('contribution_id') as $changesOfContribution) {
                        $change = $changesOfContribution->first();
                        $entity = $this->entityReference($change)
                            ->newQueryWithoutScopes()
                            ->with('translations')
                            ->find($change->model_id);

                        User::find($change->contribution->user_id)?->notify(new ContributionReviewed(ContributionReviewOutcome::Expired, (string) $entity?->title, $changesOfContribution->count()));
                    }
                });
            });

        return $expiredCount;
    }

    /**
     * The applied changes a rollback of the user since the time would revert, newest first.
     *
     * @param User   $user
     * @param Carbon $since
     *
     * @return EloquentCollection
     */
    public function rollbackChanges(User $user, Carbon $since): EloquentCollection
    {
        return ContributionChange::where('status', '=', ChangeStatus::Applied)
            ->whereNull('reverted_by_change_id')
            ->where('applied_at', '>=', $since)
            ->whereHas('contribution', function ($query) use ($user) {
                $query->where('user_id', '=', $user->id)
                    ->whereNull('import_run_id');
            })
            ->with('contribution')
            ->orderByDesc('applied_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Revert a user's applied changes since the time and withdraw their pending ones.
     *
     * @param User   $user
     * @param Carbon $since
     * @param User   $staffMember
     * @param string $note
     *
     * @return EloquentCollection The changes left in place because a later change touched their field.
     * @throws AuthorizationException
     */
    public function rollbackUser(User $user, Carbon $since, User $staffMember, string $note): EloquentCollection
    {
        $changes = $this->rollbackChanges($user, $since);
        $this->ensureMayRollBack($user, $changes->count(), $staffMember, 'edit-catalog');

        return $this->rollBack($user, $changes, $since, $staffMember, $note, StaffActionKind::RollbackUser);
    }

    /**
     * Roll a user back and put them in a timeout in one step.
     *
     * @param User   $user
     * @param Carbon $since
     * @param User   $staffMember
     * @param string $note
     * @param int    $duration
     * @param int    $reasonKey
     *
     * @return EloquentCollection The changes left in place because a later change touched their field.
     * @throws AuthorizationException
     */
    public function freezeUser(User $user, Carbon $since, User $staffMember, string $note, int $duration, int $reasonKey): EloquentCollection
    {
        $changes = $this->rollbackChanges($user, $since);
        $this->ensureMayRollBack($user, $changes->count(), $staffMember, 'administer');

        app(TimeoutService::class)->issue($user, $staffMember, $duration, $reasonKey, $note);

        return $this->rollBack($user, $changes, $since, $staffMember, $note, StaffActionKind::FreezeUser);
    }

    /**
     * Refuse a rollback or freeze the staff member may not run.
     *
     * @param User   $user
     * @param int    $changeCount
     * @param User   $staffMember
     * @param string $ability
     *
     * @return void
     * @throws AuthorizationException
     */
    private function ensureMayRollBack(User $user, int $changeCount, User $staffMember, string $ability): void
    {
        if (!$staffMember->can($ability)) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        if ($staffMember->isSuperAdmin()) {
            return;
        }

        if ($user->holdsUserRoles()) {
            throw new AuthorizationException(__('Only the owner can roll back a staff member.'));
        }

        if ($changeCount > self::ROLLBACK_OWNER_LIMIT) {
            throw new AuthorizationException(trans_choice('{1} Only the owner can roll back more than :count change.|[2,*] Only the owner can roll back more than :count changes.', self::ROLLBACK_OWNER_LIMIT));
        }
    }

    /**
     * Revert the changes newest first, withdraw the user's pending changes, and record it.
     *
     * @param User               $user
     * @param EloquentCollection $changes
     * @param Carbon             $since
     * @param User               $staffMember
     * @param string             $note
     * @param int                $action
     *
     * @return EloquentCollection The changes left in place because a later change touched their field.
     */
    private function rollBack(User $user, EloquentCollection $changes, Carbon $since, User $staffMember, string $note, int $action): EloquentCollection
    {
        $skippedChanges = new EloquentCollection();

        foreach ($changes as $change) {
            try {
                $this->revertAppliedChange($change, $staffMember, $note, false);
            } catch (ConflictHttpException) {
                $skippedChanges->push($change);
            }
        }

        $withdrawnCount = DB::transaction(function () use ($user) {
            $pendingChanges = ContributionChange::awaitingReview()
                ->whereRelation('contribution', 'user_id', '=', $user->id)
                ->lockForUpdate()
                ->get(['id', 'contribution_id']);

            ContributionChange::whereKey($pendingChanges->pluck('id'))
                ->update(['status' => ChangeStatus::Withdrawn]);
            $this->settleContributions($pendingChanges->pluck('contribution_id')->unique()->values()->all());

            return $pendingChanges->count();
        });

        $this->recomputeContributorTier($user->id);

        $details = [
            'since' => $since->toIso8601String(),
            'reverted' => $changes->count() - $skippedChanges->count(),
            'skipped' => $skippedChanges->count(),
            'withdrawn' => $withdrawnCount,
        ];
        StaffAction::record($action, $user, $staffMember, $details);
        OwnerAlert::sendNow($action === StaffActionKind::FreezeUser ? 'Contributor frozen.' : 'Contributions rolled back.', $details + [
            'user' => $user->username,
            'by' => $staffMember->username,
        ]);

        return $skippedChanges;
    }

    /**
     * Send a user back to the Newcomer tier.
     *
     * @param User $user
     * @param User $moderator
     *
     * @return void
     * @throws AuthorizationException
     */
    public function resetContributorTier(User $user, User $moderator): void
    {
        if ($user->holdsUserRoles()) {
            throw new AuthorizationException(__('Staff members don’t have a contributor tier.'));
        }

        DB::transaction(function () use ($user, $moderator) {
            $user->forceFill(['contributor_tier' => ContributorTier::Newcomer])->saveQuietly();

            StaffAction::record(StaffActionKind::ResetContributorTier, $user, $moderator);
        });
    }

    /**
     * Lock pending changes from one contribution that the reviewer may decide on.
     *
     * @param Collection $changes
     * @param User       $reviewer
     *
     * @return EloquentCollection
     * @throws AuthorizationException
     * @throws ConflictHttpException
     */
    private function lockReviewableChanges(Collection $changes, User $reviewer): EloquentCollection
    {
        $changes = ContributionChange::with('contribution')
            ->whereKey($changes->pluck('id'))
            ->lockForUpdate()
            ->get();

        if ($changes->pluck('contribution_id')->unique()->count() !== 1) {
            throw new InvalidArgumentException('Changes are reviewed one contribution at a time.');
        }

        foreach ($changes as $change) {
            if ($change->contribution->user_id === null || $change->contribution->import_run_id !== null) {
                throw new ConflictHttpException(__('This change isn’t waiting for review.'));
            }

            if ($change->contribution->user_id === $reviewer->id) {
                throw new AuthorizationException(__('You can’t review your own changes.'));
            }

            if ($change->status->isNot(ChangeStatus::Pending)) {
                throw new ConflictHttpException(__('This change was already reviewed or withdrawn.'));
            }
        }

        return $changes;
    }

    /**
     * Lock a field of the entity, or the whole entity, against importers, contributors or both.
     *
     * @param Model       $entity
     * @param string|null $field
     * @param int         $blocks
     * @param string      $reason
     * @param User        $staffMember
     *
     * @return FieldLock
     * @throws ConflictHttpException
     * @throws TooManyRequestsHttpException
     */
    public function lock(Model $entity, ?string $field, int $blocks, string $reason, User $staffMember): FieldLock
    {
        if ($field !== null && $entity::contributionField($field) === null) {
            throw new InvalidArgumentException('No contribution field is registered for ' . $field . '.');
        }

        if ($field === null) {
            StaffRateLimit::hit($staffMember, StaffLimit::WholeEntityLocks);
        }

        $lock = DB::transaction(function () use ($entity, $field, $blocks, $reason, $staffMember) {
            $isLocked = FieldLock::where('model_type', '=', $entity->getMorphClass())
                ->where('model_id', '=', $entity->getKey())
                ->where('field', '=', $field)
                ->whereNull('released_at')
                ->whereRaw('(blocks & ?) = ?', [$blocks, $blocks])
                ->lockForUpdate()
                ->exists();

            if ($isLocked) {
                throw new ConflictHttpException(__('This is already locked.'));
            }

            $lock = FieldLock::create([
                'model_type' => $entity->getMorphClass(),
                'model_id' => $entity->getKey(),
                'field' => $field,
                'blocks' => $blocks,
                'locked_by' => $staffMember->id,
                'reason' => $reason,
            ]);

            StaffAction::record(StaffActionKind::LockField, $entity, $staffMember, [
                'field' => $field,
                'blocks' => $blocks,
                'field_lock_id' => $lock->id,
            ]);

            return $lock;
        });

        if ($field === null) {
            OwnerAlert::send('A whole title was locked.', [
                'title' => class_basename($entity) . ' ' . $entity->getKey(),
                'blocks' => $blocks,
                'reason' => $reason,
                'locked_by' => $staffMember->username . ' (ID: ' . $staffMember->id . ')',
            ]);
        }

        return $lock;
    }

    /**
     * Release a lock.
     *
     * @param FieldLock $lock
     * @param User      $staffMember
     *
     * @return void
     * @throws ConflictHttpException
     */
    public function releaseLock(FieldLock $lock, User $staffMember): void
    {
        DB::transaction(function () use ($lock, $staffMember) {
            $lock = FieldLock::lockForUpdate()->findOrFail($lock->id);

            if ($lock->released_at !== null) {
                throw new ConflictHttpException(__('This lock was already released.'));
            }

            $lock->update([
                'released_by' => $staffMember->id,
                'released_at' => now(),
            ]);

            $modelClass = Relation::getMorphedModel($lock->model_type) ?? $lock->model_type;
            $entity = new $modelClass;
            $entity->setAttribute($entity->getKeyName(), $lock->model_id);

            StaffAction::record(StaffActionKind::ReleaseLock, $entity, $staffMember, [
                'field' => $lock->field,
                'field_lock_id' => $lock->id,
            ]);
        });
    }

    /**
     * Apply an importer's suggestion as the reviewer's own change.
     *
     * @param ContributionChange $suggestion
     * @param User               $reviewer
     *
     * @return void
     * @throws ConflictHttpException
     * @throws TooManyRequestsHttpException
     */
    public function acceptSuggestion(ContributionChange $suggestion, User $reviewer): void
    {
        StaffRateLimit::hit($reviewer, StaffLimit::Approvals);

        DB::transaction(function () use ($suggestion, $reviewer) {
            $entity = $this->entityReference($suggestion)
                ->newQueryWithoutScopes()
                ->lockForUpdate()
                ->findOrFail($suggestion->model_id);
            $suggestion = $this->lockSuggestion($suggestion);
            $suggestedContribution = $suggestion->contribution;
            $entity->load('translations');
            $field = $entity::contributionField($suggestion->field);
            $currentValue = $field->normalize($entity->contributionValue($suggestion->field));

            if ($this->isSameValue($currentValue, $suggestion->new_value)) {
                ContributionChange::whereKey($suggestion->id)->update([
                    'status' => ChangeStatus::Superseded,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(),
                ]);
            } else {
                $this->setFieldValue($entity, $suggestion->field, $suggestion->new_value);
                ContributionObserver::withoutRecording(fn () => $entity->save());

                $contribution = $this->createContribution($entity, ContributionKind::Update, ContributionStatus::Applied, $reviewer, $suggestedContribution->importRun);
                ContributionChange::whereKey($suggestion->id)->update([
                    'contribution_id' => $contribution->id,
                    'old_value' => $this->encodeValue($currentValue),
                    'risk' => $field->riskFor($currentValue, $suggestion->new_value),
                    'status' => ChangeStatus::Applied,
                    'reviewed_by' => $reviewer->id,
                    'reviewed_at' => $contribution->created_at,
                    'applied_at' => $contribution->created_at,
                ]);
            }

            $this->settleSuggestions([$suggestedContribution->id]);

            StaffAction::record(StaffActionKind::AcceptSuggestion, $entity, $reviewer, [
                'field' => $suggestion->field,
                'contribution_change_id' => $suggestion->id,
            ]);
        });
    }

    /**
     * Close an importer's suggestion without applying it.
     *
     * @param ContributionChange $suggestion
     * @param User               $reviewer
     *
     * @return void
     * @throws ConflictHttpException
     */
    public function dismissSuggestion(ContributionChange $suggestion, User $reviewer): void
    {
        DB::transaction(function () use ($suggestion, $reviewer) {
            $suggestion = $this->lockSuggestion($suggestion);

            ContributionChange::whereKey($suggestion->id)->update([
                'status' => ChangeStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);

            $this->settleSuggestions([$suggestion->contribution_id]);

            StaffAction::record(StaffActionKind::DismissSuggestion, $this->entityReference($suggestion), $reviewer, [
                'field' => $suggestion->field,
                'contribution_change_id' => $suggestion->id,
            ]);
        });
    }

    /**
     * Lock an open suggestion for review.
     *
     * @param ContributionChange $suggestion
     *
     * @return ContributionChange
     * @throws ConflictHttpException
     */
    private function lockSuggestion(ContributionChange $suggestion): ContributionChange
    {
        $suggestion = ContributionChange::lockForUpdate()->findOrFail($suggestion->id);
        $suggestion->load('contribution.importRun');

        if ($suggestion->status->isNot(ChangeStatus::Pending) || $suggestion->contribution->import_run_id === null) {
            throw new ConflictHttpException(__('This suggestion was already accepted or dismissed.'));
        }

        return $suggestion;
    }

    /**
     * A reference to the model the change was made to.
     *
     * @param ContributionChange $change
     *
     * @return Model
     */
    private function entityReference(ContributionChange $change): Model
    {
        $modelClass = Relation::getMorphedModel($change->model_type) ?? $change->model_type;
        $entity = new $modelClass;
        $entity->setAttribute($entity->getKeyName(), $change->model_id);

        return $entity;
    }

    /**
     * Decide what happens to each value an importer reports.
     *
     * @param Model      $entity
     * @param array      $reportedValues
     * @param Collection $locks
     * @param int        $importer
     * @param bool       $isForced
     * @param bool       $canSuggest
     *
     * @return array
     */
    private function planImport(Model $entity, array $reportedValues, Collection $locks, int $importer, bool $isForced, bool $canSuggest): array
    {
        $counts = ['applied' => 0, 'unchanged' => 0, 'refused' => 0, 'locked' => 0, 'suggested' => 0];
        $applied = [];
        $suggested = [];
        $changedLocks = [];

        foreach ($reportedValues as $key => $newValue) {
            $field = $entity::contributionField($key);
            $oldValue = $field->normalize($entity->contributionValue($key));
            $newValue = $field->normalize($newValue);

            if ($this->isSameValue($oldValue, $newValue)) {
                $counts['unchanged']++;
                continue;
            }

            if ($field->isEmpty($newValue) && !$field->isEmpty($oldValue)) {
                $counts['refused']++;
                continue;
            }

            $lock = $locks[$key] ?? $locks[''] ?? null;

            if ($lock !== null && !$isForced) {
                $counts['locked']++;

                if ($this->noteUpstreamValue($lock, $importer, $key, $newValue) && $canSuggest) {
                    $suggested[$key] = [$oldValue, $newValue];
                    $counts['suggested']++;
                }

                if ($lock->isDirty('upstream_values')) {
                    $changedLocks[spl_object_id($lock)] = $lock;
                }

                continue;
            }

            $applied[$key] = [$oldValue, $newValue];
            $counts['applied']++;
        }

        return ['counts' => $counts, 'applied' => $applied, 'suggested' => $suggested, 'changedLocks' => $changedLocks];
    }

    /**
     * Split importer attributes into registered field values and everything else.
     *
     * @param Model $entity
     * @param array $attributes
     *
     * @return array
     */
    private function splitAttributes(Model $entity, array $attributes): array
    {
        $locales = app(Locales::class);
        $currentLocale = $entity->getDefaultLocale() ?? $locales->current();
        $reportedValues = [];
        $otherAttributes = [];

        foreach ($attributes as $key => $value) {
            if (is_array($value) && $locales->has($key)) {
                foreach ($value as $attribute => $translatedValue) {
                    $reportedValues['translations.' . $key . '.' . $attribute] = $translatedValue;
                }

                continue;
            }

            if ($entity->isTranslationAttribute($key)) {
                $reportedValues['translations.' . $currentLocale . '.' . $key] = $value;
                continue;
            }

            if ($entity::contributionField($key) === null) {
                $otherAttributes[$key] = $value;
                continue;
            }

            $reportedValues[$key] = $entity->contributionValueOf($key, $value);
        }

        foreach (array_keys($reportedValues) as $key) {
            if ($entity::contributionField($key) === null) {
                throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');
            }
        }

        return [$reportedValues, $otherAttributes];
    }

    /**
     * Set the field's value on the entity without saving it.
     *
     * @param Model  $entity
     * @param string $key
     * @param mixed  $value
     *
     * @return void
     */
    private function setFieldValue(Model $entity, string $key, mixed $value): void
    {
        $field = $entity::contributionField($key);

        if ($field->location === ContributionFieldLocation::Translation) {
            $entity->translateOrNew(explode('.', $key)[1])->setAttribute($field->attribute, $value);
            return;
        }

        $entity->setAttribute($field->attribute, $value);
    }

    /**
     * The active locks against importers on each entity keyed by morph class and ID.
     *
     * @param Model[] $entities
     *
     * @return array
     */
    private function importerLocks(array $entities): array
    {
        $locksByEntity = [];

        foreach (collect($entities)->groupBy(fn (Model $entity) => $entity->getMorphClass()) as $morphClass => $group) {
            $locks = FieldLock::where('model_type', '=', $morphClass)
                ->whereIn('model_id', $group->map(fn (Model $entity) => $entity->getKey())->unique()->values())
                ->whereNull('released_at')
                ->whereRaw('(blocks & ?) <> 0', [LockScope::Importers])
                ->with('contributionChange:id,old_value')
                ->get();

            foreach ($locks->groupBy('model_id') as $modelID => $entityLocks) {
                $locksByEntity[$morphClass . ':' . $modelID] = $entityLocks->keyBy(fn (FieldLock $lock) => $lock->field ?? '');
            }
        }

        return $locksByEntity;
    }

    /**
     * Note what the importer reports for a locked field and whether to suggest it.
     *
     * @param FieldLock $lock
     * @param int       $importer
     * @param string    $key
     * @param mixed     $newValue
     *
     * @return bool
     */
    private function noteUpstreamValue(FieldLock $lock, int $importer, string $key, mixed $newValue): bool
    {
        $importerKey = Importer::getKey($importer);
        $upstreamValues = $lock->upstream_values ?? [];
        $hasPreviousValue = array_key_exists($key, $upstreamValues[$importerKey] ?? []);

        if ($hasPreviousValue && $this->isSameValue($upstreamValues[$importerKey][$key], $newValue)) {
            return false;
        }

        $upstreamValues[$importerKey][$key] = $newValue;
        $lock->upstream_values = $upstreamValues;

        $replacedValue = $lock->field === $key ? $lock->contributionChange?->old_value : null;

        return $hasPreviousValue || $lock->contributionChange === null || !$this->isSameValue($replacedValue, $newValue);
    }

    /**
     * Close the importer's open suggestions for the fields.
     *
     * @param Model $entity
     * @param array $keys
     * @param int   $importer
     *
     * @return void
     */
    private function supersedeSuggestions(Model $entity, array $keys, int $importer): void
    {
        $openSuggestions = ContributionChange::where('model_type', '=', $entity->getMorphClass())
            ->where('model_id', '=', $entity->getKey())
            ->whereIn('field', $keys)
            ->where('status', '=', ChangeStatus::Pending)
            ->whereHas('contribution.importRun', function ($query) use ($importer) {
                $query->where('importer', '=', $importer);
            })
            ->get(['id', 'contribution_id']);

        if ($openSuggestions->isEmpty()) {
            return;
        }

        ContributionChange::whereKey($openSuggestions->pluck('id'))
            ->update(['status' => ChangeStatus::Superseded]);

        $this->settleSuggestions($openSuggestions->pluck('contribution_id')->unique()->values()->all());
    }

    /**
     * Update the status of importer suggestions and delete those left without changes.
     *
     * @param array $contributionIDs
     *
     * @return void
     */
    private function settleSuggestions(array $contributionIDs): void
    {
        $statusesByContribution = ContributionChange::whereIn('contribution_id', $contributionIDs)
            ->toBase()
            ->get(['contribution_id', 'status'])
            ->groupBy('contribution_id');

        foreach ($contributionIDs as $contributionID) {
            $statuses = $statusesByContribution->get($contributionID)?->map(fn (object $change) => (int) $change->status)->all() ?? [];

            if ($statuses === []) {
                Contribution::whereKey($contributionID)->delete();
                continue;
            }

            Contribution::whereKey($contributionID)->update([
                'status' => match (true) {
                    in_array(ChangeStatus::Pending, $statuses, true) => ContributionStatus::Pending,
                    in_array(ChangeStatus::Rejected, $statuses, true) => ContributionStatus::Rejected,
                    default => ContributionStatus::Withdrawn,
                },
            ]);
        }
    }

    /**
     * Update the status of people's contributions from their changes.
     *
     * @param array $contributionIDs
     *
     * @return void
     */
    private function settleContributions(array $contributionIDs): void
    {
        if (empty($contributionIDs)) {
            return;
        }

        $statusesByContribution = ContributionChange::whereIn('contribution_id', $contributionIDs)
            ->toBase()
            ->get(['contribution_id', 'status'])
            ->groupBy('contribution_id');

        foreach ($contributionIDs as $contributionID) {
            $statuses = $statusesByContribution->get($contributionID)?->map(fn (object $change) => (int) $change->status)->unique()->values()->all() ?? [];
            $isApplied = in_array(ChangeStatus::Applied, $statuses, true);

            Contribution::whereKey($contributionID)->update([
                'status' => match (true) {
                    $isApplied && count($statuses) === 1 => ContributionStatus::Applied,
                    $isApplied => ContributionStatus::PartlyApplied,
                    in_array(ChangeStatus::Pending, $statuses, true) => ContributionStatus::Pending,
                    in_array(ChangeStatus::Rejected, $statuses, true) => ContributionStatus::Rejected,
                    in_array(ChangeStatus::Expired, $statuses, true) => ContributionStatus::Expired,
                    default => ContributionStatus::Withdrawn,
                },
            ]);
        }
    }

    /**
     * Lock each field a person changed against importers.
     *
     * @param Contribution $contribution
     * @param array|null   $changeIDs The applied changes, when only some of the contribution's changes apply.
     *
     * @return void
     */
    private function lockChangedFields(Contribution $contribution, ?array $changeIDs = null): void
    {
        if ($changeIDs === []) {
            return;
        }

        $changes = ContributionChange::where('contribution_id', '=', $contribution->id)
            ->when($changeIDs !== null, fn ($query) => $query->whereKey($changeIDs))
            ->get(['id', 'field']);
        $lockedFields = FieldLock::where('model_type', '=', $contribution->model_type)
            ->where('model_id', '=', $contribution->model_id)
            ->whereIn('field', $changes->pluck('field'))
            ->whereNull('released_at')
            ->whereRaw('(blocks & ?) <> 0', [LockScope::Importers])
            ->pluck('field')
            ->all();
        $now = now();

        $locks = $changes->reject(fn (ContributionChange $change) => in_array($change->field, $lockedFields, true))
            ->map(fn (ContributionChange $change) => [
                'model_type' => $contribution->model_type,
                'model_id' => $contribution->model_id,
                'field' => $change->field,
                'blocks' => LockScope::Importers,
                'contribution_change_id' => $change->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        if (!empty($locks)) {
            FieldLock::insert($locks);
        }
    }

    /**
     * Create a contribution about the entity.
     *
     * @param Model          $entity
     * @param int            $kind
     * @param int            $status
     * @param User|null      $author
     * @param ImportRun|null $run
     * @param array          $attributes
     *
     * @return Contribution
     */
    private function createContribution(Model $entity, int $kind, int $status, ?User $author, ?ImportRun $run, array $attributes = []): Contribution
    {
        return Contribution::create([
            'user_id' => $author?->id,
            'import_run_id' => $run?->id,
            'model_type' => $entity->getMorphClass(),
            'model_id' => $entity->getKey(),
            'kind' => $kind,
            'status' => $status,
        ] + $attributes);
    }

    /**
     * Insert the contribution's changes in one statement.
     *
     * @param Contribution $contribution
     * @param array        $changes
     * @param int          $status
     *
     * @return void
     */
    private function insertChanges(Contribution $contribution, array $changes, int $status): void
    {
        if (empty($changes)) {
            return;
        }

        $createdAt = $contribution->created_at;

        ContributionChange::insert(array_map(fn (array $change) => $change + [
            'contribution_id' => $contribution->id,
            'model_type' => $contribution->model_type,
            'model_id' => $contribution->model_id,
            'status' => $status,
            'applied_at' => $status === ChangeStatus::Applied ? $createdAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ], $changes));
    }

    /**
     * The change rows for the values that differ.
     *
     * @param Model $entity
     * @param array $values
     *
     * @return array
     */
    private function changeRows(Model $entity, array $values): array
    {
        $changes = [];

        foreach ($values as $key => [$oldValue, $newValue]) {
            $field = $entity::contributionField($key)
                ?? throw new InvalidArgumentException('No contribution field is registered for ' . $key . '.');
            $oldValue = $field->normalize($oldValue);
            $newValue = $field->normalize($newValue);

            if ($this->isSameValue($oldValue, $newValue)) {
                continue;
            }

            $changes[] = [
                'field' => $key,
                'operation' => ChangeOperation::Set,
                'old_value' => $this->encodeValue($oldValue),
                'new_value' => $this->encodeValue($newValue),
                'risk' => $field->riskFor($oldValue, $newValue),
            ];
        }

        return $changes;
    }

    /**
     * Whether two values of a field are the same.
     *
     * @param mixed $oldValue
     * @param mixed $newValue
     *
     * @return bool
     */
    public function isSameValue(mixed $oldValue, mixed $newValue): bool
    {
        if (is_numeric($oldValue) && is_numeric($newValue)) {
            return (string) $oldValue === (string) $newValue;
        }

        return $this->blankToNull($oldValue) === $this->blankToNull($newValue);
    }

    /**
     * The value, with an empty string or list counted as no value.
     *
     * @param mixed $value
     *
     * @return mixed
     */
    private function blankToNull(mixed $value): mixed
    {
        return $value === '' || $value === [] ? null : $value;
    }

    /**
     * The value as stored in a JSON column.
     *
     * @param mixed $value
     *
     * @return string|null
     */
    private function encodeValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
