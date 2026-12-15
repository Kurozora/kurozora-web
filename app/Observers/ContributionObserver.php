<?php

namespace App\Observers;

use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionKind;
use App\Models\User;
use App\Services\ContributionService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

class ContributionObserver
{
    /**
     * The values each entity being saved had before the save.
     *
     * @var WeakMap|null
     */
    private static ?WeakMap $pendingSaves = null;

    /**
     * The translations being saved through their entity.
     *
     * @var WeakMap|null
     */
    private static ?WeakMap $heldTranslations = null;

    /**
     * The number of callbacks currently recording their own changes.
     *
     * @var int
     */
    private static int $pausedDepth = 0;

    /**
     * Run the callback without the safety net recording its saves.
     *
     * @param Closure $callback
     *
     * @return mixed
     */
    public static function withoutRecording(Closure $callback): mixed
    {
        self::$pausedDepth++;

        try {
            return $callback();
        } finally {
            self::$pausedDepth--;
        }
    }

    /**
     * Whether saves are being recorded by their caller.
     *
     * @return bool
     */
    public static function isPaused(): bool
    {
        return self::$pausedDepth > 0;
    }

    /**
     * Whether the translation is being saved through its entity.
     *
     * @param Model $translation
     *
     * @return bool
     */
    public static function holds(Model $translation): bool
    {
        return isset(self::heldTranslations()[$translation]);
    }

    /**
     * The staff member making the change.
     *
     * @return User|null
     */
    public static function author(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Whether the model is being permanently deleted after it was already soft deleted.
     *
     * @param Model $model
     *
     * @return bool
     */
    public static function wasAlreadyDeleted(Model $model): bool
    {
        return method_exists($model, 'isForceDeleting') && $model->isForceDeleting() && $model->trashed();
    }

    /**
     * Handle the entity "saving" event.
     *
     * @param Model $entity
     *
     * @return void
     */
    public function saving(Model $entity): void
    {
        if (self::isPaused()) {
            return;
        }

        $translations = [];

        if ($entity->relationLoaded('translations')) {
            foreach ($entity->translations as $translation) {
                $previousValues = ContributionTranslationObserver::changedValues($entity, $translation);

                if ($previousValues === []) {
                    continue;
                }

                self::heldTranslations()[$translation] = true;

                foreach ($previousValues as $key => $oldValue) {
                    $translations[$key] = [$oldValue, $translation];
                }
            }
        }

        self::pendingSaves()[$entity] = [
            'isCreating' => !$entity->exists,
            'translations' => $translations,
        ];
    }

    /**
     * Handle the entity "saved" event.
     *
     * @param Model $entity
     *
     * @return void
     */
    public function saved(Model $entity): void
    {
        $pendingSave = self::pendingSaves()[$entity] ?? null;

        if ($pendingSave === null) {
            return;
        }

        unset(self::pendingSaves()[$entity]);

        $values = [];

        foreach ($entity::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Column) {
                continue;
            }

            $oldValue = $pendingSave['isCreating'] ? null : $entity->contributionValueOf($field->attribute, $entity->getOriginal($field->attribute));
            $values[$field->key] = [$oldValue, $entity->contributionValueOf($field->attribute, $entity->getAttribute($field->attribute))];
        }

        foreach ($pendingSave['translations'] as $key => [$oldValue, $translation]) {
            unset(self::heldTranslations()[$translation]);

            $values[$key] = [$oldValue, $translation->getAttribute($entity::contributionField($key)->attribute)];
        }

        app(ContributionService::class)->recordApplied(
            $entity,
            $values,
            self::author(),
            $pendingSave['isCreating'] ? ContributionKind::Create : ContributionKind::Update
        );
    }

    /**
     * Handle the entity "deleted" event.
     *
     * @param Model $entity
     *
     * @return void
     */
    public function deleted(Model $entity): void
    {
        if (self::isPaused() || self::wasAlreadyDeleted($entity)) {
            return;
        }

        app(ContributionService::class)->recordApplied($entity, [], self::author(), ContributionKind::Delete);
    }

    /**
     * Handle the entity "restored" event.
     *
     * @param Model $entity
     *
     * @return void
     */
    public function restored(Model $entity): void
    {
        if (self::isPaused()) {
            return;
        }

        app(ContributionService::class)->recordApplied($entity, [], self::author(), ContributionKind::Restore);
    }

    /**
     * The values of entities being saved.
     *
     * @return WeakMap
     */
    private static function pendingSaves(): WeakMap
    {
        return self::$pendingSaves ??= new WeakMap;
    }

    /**
     * The translations being saved through their entity.
     *
     * @return WeakMap
     */
    private static function heldTranslations(): WeakMap
    {
        return self::$heldTranslations ??= new WeakMap;
    }
}
