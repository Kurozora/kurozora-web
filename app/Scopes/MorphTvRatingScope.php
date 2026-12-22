<?php

namespace App\Scopes;

use App\Traits\Model\MorphTvRated;
use App\Traits\Model\TvRated;
use File;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Illuminate\Support\Str;
use Jaybizzle\CrawlerDetect\CrawlerDetect;
use ReflectionMethod;
use ReflectionNamedType;

class MorphTvRatingScope extends TvRatingScope
{
    /**
     * @inheritDoc
     */
    public function apply(Builder $builder, Model $model): void
    {
        if ((new CrawlerDetect)->isCrawler()) {
            return;
        }

        $preferredTvRating = request()->tvRating();

        // Basically if Tv Rating exists
        if ($preferredTvRating > 0) {
            $this->whereMorphTvRating($builder, $model, $preferredTvRating);
        }
    }

    /**
     * Limits the query to rows whose related model fits the TV rating.
     *
     * @param Builder $builder
     * @param Model   $model
     * @param int     $preferredTvRating
     *
     * @return void
     */
    protected function whereMorphTvRating(Builder $builder, Model $model, int $preferredTvRating): void
    {
        $relation = $this->getMorphTvRatingRelation();

        $builder->where(function (Builder $builder) use ($relation, $model, $preferredTvRating) {
            $builder->whereMorphRelation($relation, $this->getMorphTvRatingTypes($model), $model->getQualifiedTvRatingColumn(), '<=', $preferredTvRating)
                ->orWhereHasMorph($relation, $this->getMorphMorphTvRatingTypes($model), function (Builder $builder) use ($preferredTvRating) {
                    $this->whereMorphTvRating($builder->withoutGlobalScope(static::class), $builder->getModel(), $preferredTvRating);
                })
                ->orWhereHasMorph($relation, $this->getMorphUnratedTypes($model));
        });
    }

    /**
     * The name of the morph relation.
     *
     * @return String
     */
    function getMorphTvRatingRelation(): string
    {
        return 'model';
    }

    /**
     * The types of the morph relation that have a TV rating.
     *
     * @return String[]
     */
    function getMorphTvRatingTypes(Model $model): array
    {
        return array_values(array_filter(
            $this->getMorphTypes($model::class),
            fn (string $type) => in_array(TvRated::class, class_uses_recursive($type))
        ));
    }

    /**
     * The types of the morph relation that take their TV rating from their own morph relation.
     *
     * @return String[]
     */
    function getMorphMorphTvRatingTypes(Model $model): array
    {
        return array_values(array_filter(
            $this->getMorphTypes($model::class),
            fn (string $type) => in_array(MorphTvRated::class, class_uses_recursive($type))
        ));
    }

    /**
     * The types of the morph relation without a TV rating.
     *
     * @return String[]
     */
    function getMorphUnratedTypes(Model $model): array
    {
        return array_values(array_diff(
            $this->getMorphTypes($model::class),
            $this->getMorphTvRatingTypes($model),
            $this->getMorphMorphTvRatingTypes($model)
        ));
    }

    /**
     * The models with a morph relation to the given model.
     *
     * @param string $modelClass
     *
     * @return String[]
     */
    protected function getMorphTypes(string $modelClass): array
    {
        return once(function () use ($modelClass) {
            $inverseRelation = Str::camel(Str::plural(class_basename($modelClass)));
            $types = [];

            foreach (File::allFiles(app_path('Models')) as $file) {
                $className = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

                if (!is_subclass_of($className, Model::class) || !method_exists($className, $inverseRelation)) {
                    continue;
                }

                $returnType = (new ReflectionMethod($className, $inverseRelation))->getReturnType();

                if ($returnType instanceof ReflectionNamedType && is_a($returnType->getName(), MorphOneOrMany::class, true)) {
                    $types[] = $className;
                }
            }

            return $types;
        });
    }
}
