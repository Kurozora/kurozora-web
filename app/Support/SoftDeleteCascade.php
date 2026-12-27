<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class SoftDeleteCascade
{
    /**
     * Delete a relation's rows with the model, and restore only the rows its delete hid.
     *
     * @param string  $modelClass
     * @param Closure $relation The relation of a given model.
     *
     * @return void
     */
    public static function register(string $modelClass, Closure $relation): void
    {
        if (!self::usesSoftDeletes($modelClass)) {
            // Returning a value stops the listeners that follow.
            $modelClass::deleting(function (Model $model) use ($relation) {
                $relation($model)->delete();
            });
            return;
        }

        $modelClass::forceDeleting(function (Model $model) use ($relation) {
            $relation($model)->forceDelete();
        });

        $modelClass::softDeleted(function (Model $model) use ($relation) {
            $related = $relation($model);

            if (self::usesSoftDeletes($related->getModel())) {
                $deletedAtColumn = $related->getModel()->getQualifiedDeletedAtColumn();
                $related->whereNull($deletedAtColumn)
                    ->update([$deletedAtColumn => $model->{$model->getDeletedAtColumn()}]);
            }
        });

        $modelClass::restoring(function (Model $model) use ($relation) {
            $related = $relation($model);

            if (self::usesSoftDeletes($related->getModel())) {
                $related->onlyTrashed()
                    ->where($related->getModel()->getQualifiedDeletedAtColumn(), '=', $model->{$model->getDeletedAtColumn()})
                    ->restore();
            }
        });
    }

    /**
     * Whether the model soft deletes.
     *
     * @param Model|string $model
     *
     * @return bool
     */
    private static function usesSoftDeletes(Model|string $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($model), true);
    }
}
