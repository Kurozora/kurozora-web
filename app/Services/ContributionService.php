<?php

namespace App\Services;

use App\Enums\ChangeOperation;
use App\Enums\ChangeStatus;
use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\Importer;
use App\Enums\LockScope;
use App\Enums\StaffActionKind;
use App\Enums\StaffLimit;
use App\Exceptions\ContributionConflictException;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\ImportRun;
use App\Models\StaffAction;
use App\Models\User;
use App\Observers\ContributionObserver;
use App\Support\OwnerAlert;
use App\Support\StaffRateLimit;
use Astrotomic\Translatable\Locales;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class ContributionService
{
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
     * Apply a staff member's changes to the entity.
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
     */
    public function submit(Model $entity, array $values, User $author, ?string $note = null, ?string $sourceURL = null): ?Contribution
    {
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

            foreach ($changedValues as $key => [, $newValue]) {
                $this->setFieldValue($entity, $key, $newValue);
            }

            ContributionObserver::withoutRecording(fn () => $entity->save());

            $recordedValues = [];

            foreach ($changedValues as $key => [$seenValue]) {
                $recordedValues[$key] = [$seenValue, $entity->contributionValue($key)];
            }

            $contribution = $this->createContribution($entity, ContributionKind::Update, ContributionStatus::Applied, $author, null, [
                'note' => $note,
                'source_url' => $sourceURL,
            ]);
            $this->insertChanges($contribution, $this->changeRows($entity, $recordedValues), ChangeStatus::Applied);
            $this->lockChangedFields($contribution);

            return $contribution;
        });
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

        return DB::transaction(function () use ($change, $reviewer, $note) {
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
                ->where('id', '>', $change->id)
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

            StaffAction::record(StaffActionKind::RevertChange, $entity, $reviewer, [
                'field' => $change->field,
                'contribution_change_id' => $change->id,
            ]);

            return $contribution;
        });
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
     * Lock each field a person changed against importers.
     *
     * @param Contribution $contribution
     *
     * @return void
     */
    private function lockChangedFields(Contribution $contribution): void
    {
        $changes = ContributionChange::where('contribution_id', '=', $contribution->id)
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
