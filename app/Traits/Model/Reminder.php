<?php

namespace App\Traits\Model;

use App\Enums\UserLibraryKind;
use App\Models\UserReminder;
use App\Support\LibraryEdits;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;

trait Reminder
{
    /**
     * The user's reminded models.
     *
     * @return HasMany
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(UserReminder::class);
    }

    /**
     * The models reminded by the user.
     *
     * @param string $type
     *
     * @return MorphToMany
     */
    protected function remindedModels(string $type): MorphToMany
    {
        return $this->morphedByMany($type, 'remindable', UserReminder::TABLE_NAME)
            ->withTimestamps();
    }

    /**
     * Whether the user has reminded the given models.
     *
     * @param Model|Model[] $models
     *
     * @return bool
     */
    public function hasReminded(Model|array|Collection $models): bool
    {
        if ($models instanceof Model) {
            $models = collect([$models]);
        } else {
            $models = collect($models);
        }

        if ($models->isEmpty()) {
            return false;
        }

        $modelType = $models->first()->getMorphClass();
        $modelIDs = $models->pluck('id')->all();

        return ($this->relationLoaded('reminders') ? $this->reminders : $this->reminders())
                ->where('remindable_type', '=', $modelType)
                ->whereIn('remindable_id', $modelIDs)
                ->count() === count($modelIDs);
    }

    /**
     * Whether the user has not reminded the given models.
     *
     * @param Model|Model[] $models
     *
     * @return bool
     */
    public function hasNotReminded(Model|array|Collection $models): bool
    {
        return !$this->hasReminded($models);
    }

    /**
     * Reminds the given models.
     *
     * @param Model|Model[] $models
     * @param Carbon|null   $editedAt
     *
     * @return void
     */
    public function remind(Model|array|Collection $models, ?Carbon $editedAt = null): void
    {
        if ($models instanceof Model) {
            $models = collect([$models]);
        } else {
            $models = collect($models);
        }

        if ($models->isEmpty()) {
            return;
        }

        if ($this->relationLoaded('reminders')) {
            $this->unsetRelation('reminders');
        }

        $modelType = $models->first()->getMorphClass();
        $modelKeys = $models->map(fn($model) => $model->getKey());

        $this->remindedModels($modelType)
            ->syncWithoutDetaching($modelKeys->all());

        LibraryEdits::record($this->id, $modelType, $modelKeys->all(), UserReminder::TABLE_NAME, $editedAt);
    }

    /**
     * Un-remind the given models.
     *
     * @param Model|Model[] $models
     * @param Carbon|null   $editedAt
     *
     * @return bool
     */
    public function unremind(Model|array|Collection $models, ?Carbon $editedAt = null): bool
    {
        if ($models instanceof Model) {
            $models = collect([$models]);
        } else {
            $models = collect($models);
        }

        if ($models->isEmpty()) {
            return true;
        }

        if ($this->relationLoaded('reminders')) {
            $this->unsetRelation('reminders');
        }

        $modelType = $models->first()->getMorphClass();
        $modelKeys = $models->map(fn($model) => $model->getKey());

        $affected = (bool) $this->remindedModels($modelType)
            ->detach($modelKeys);

        LibraryEdits::record($this->id, $modelType, $modelKeys->all(), UserReminder::TABLE_NAME, $editedAt);

        return $affected;
    }

    /**
     * Clears the reminders of the given library kind.
     *
     * @param int|null $kind
     *
     * @return bool
     */
    public function clearReminders(?int $kind = null): bool
    {
        $affected = (bool) $this->reminders()
            ->when($kind !== null, function ($query) use ($kind) {
                UserLibraryKind::constrainMorph($query, $kind, 'remindable_type', 'remindable_id');
            })
            ->forceDelete();

        LibraryEdits::recordAll($this->id, $kind, UserReminder::TABLE_NAME);

        return $affected;
    }

    /**
     * Toggle remind status of the given models.
     *
     * @param Model|Model[] $models
     *
     * @return bool
     */
    public function toggleReminder(Model|array|Collection $models): bool
    {
        if ($this->hasReminded($models)) {
            $this->unremind($models);
            return false;
        } else {
            $this->remind($models);
            return true;
        }
    }

    /**
     * Eloquent builder scope that limits the query to the models of the specified type.
     *
     * @param string $type
     *
     * @return BelongsToMany
     */
    public function whereReminded(string $type): BelongsToMany
    {
        return $this->belongsToMany($type, UserReminder::class, 'user_id', 'remindable_id')
            ->where('remindable_type', '=', $type)
            ->withTimestamps();
    }
}
