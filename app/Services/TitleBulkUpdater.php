<?php

namespace App\Services;

use App\Models\Anime;
use App\Models\MediaStudio;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class TitleBulkUpdater
{
    /**
     * Set the attributes of many titles of a kind at once and record each change.
     *
     * @param string      $modelClass
     * @param Collection  $titleIDs
     * @param array       $attributes
     * @param User        $editor
     * @param string|null $note
     *
     * @return int The number of titles that changed.
     * @throws AuthorizationException
     * @throws Throwable
     */
    public function update(string $modelClass, Collection $titleIDs, array $attributes, User $editor, ?string $note): int
    {
        if (!$editor->can('edit-catalog')) {
            throw new AuthorizationException(__('You can’t do this.'));
        }

        return DB::transaction(function () use ($modelClass, $titleIDs, $attributes, $editor, $note) {
            /** @var Model $model */
            $model = new $modelClass;
            $columns = array_keys($attributes);
            $titles = $modelClass::withoutGlobalScopes()
                ->whereKey($titleIDs)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->get(array_merge([$model->getKeyName()], $columns))
                ->filter(fn (Model $title) => collect($attributes)->contains(fn (mixed $value, string $column) => $title->getAttribute($column) != $value));

            if ($titles->isEmpty()) {
                return 0;
            }

            $changedIDs = $titles->modelKeys();
            $modelClass::withoutGlobalScopes()
                ->whereKey($changedIDs)
                ->update($attributes);

            $contributionService = app(ContributionService::class);

            foreach ($titles as $title) {
                $values = [];

                foreach ($columns as $column) {
                    if ($modelClass::contributionField($column) !== null) {
                        $values[$column] = [
                            $title->contributionValueOf($column, $title->getAttribute($column)),
                            $title->contributionValueOf($column, $attributes[$column]),
                        ];
                    }
                }

                $contributionService->recordApplied($title, $values, $editor)?->update(['note' => $note]);
            }

            if ($model instanceof Anime && array_key_exists('tv_rating_id', $attributes)) {
                AnimeTVRatingPropagator::bulkHandle(collect($changedIDs), (int) $attributes['tv_rating_id']);
            }

            if (array_key_exists('tv_rating_id', $attributes) || array_key_exists('is_nsfw', $attributes)) {
                Studio::refreshTVRatings(
                    MediaStudio::where('model_type', '=', $model->getMorphClass())
                        ->whereIn('model_id', $changedIDs)
                        ->pluck('studio_id')
                );
            }

            return count($changedIDs);
        });
    }
}
