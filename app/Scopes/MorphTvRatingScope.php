<?php

namespace App\Scopes;

use App\Models\Character;
use App\Models\MediaSong;
use App\Models\Person;
use App\Models\Song;
use App\Traits\Model\TvRated;
use File;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Jaybizzle\CrawlerDetect\CrawlerDetect;
use ReflectionClass;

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
            $builder->whereMorphRelation($this->getMorphTvRatingRelation(), $this->getMorphTvRatingTypes($model), $model->getQualifiedTvRatingColumn(), '<=', $preferredTvRating);

            // A media song never points at another media song. Querying
            // media songs here would apply this scope again, forever.
            if (!$model instanceof MediaSong) {
                $builder->orWhereHasMorph($this->getMorphTvRatingRelation(), [MediaSong::class], function (Builder $builder) use ($model, $preferredTvRating) {
                    $builder->whereMorphRelation($this->getMorphTvRatingRelation(), $this->getMorphTvRatingTypes($model), $model->getQualifiedTvRatingColumn(), '<=', $preferredTvRating);
                });
            }

            $builder->orWhereHasMorph($this->getMorphTvRatingRelation(), [Character::class, Person::class, Song::class]);
        }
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
     * The possible types of the morph relation.
     *
     * @return String[]
     */
    function getMorphTvRatingTypes(Model $model): array
    {
        $models = [];
        $modelsPath = app_path('Models');

        foreach (File::allFiles($modelsPath) as $file) {
            $className = 'App\\Models\\' . $file->getBasename('.php');

            if (class_exists($className) && $className !== $model::class) {
                $reflection = new ReflectionClass($className);

                if ($reflection->isSubclassOf(Model::class)) {
                    if (in_array(TvRated::class, $reflection->getTraitNames())) {
                        $models[] = $className;
                    }
                }
            }
        }

        return $models;
    }

    /**
     * The possible types of the morph relation.
     *
     * @return String[]
     */
    function getMorphMorphTvRatingTypes(Model $model): array
    {
        $models = [];
//        $modelsPath = app_path('Models');
//
//        foreach (File::allFiles($modelsPath) as $file) {
//            $className = 'App\\Models\\' . $file->getBasename('.php');
//
//            if (class_exists($className) && $className !== $model::class) {
//                $reflection = new ReflectionClass($className);
//
//                if ($reflection->isSubclassOf(Model::class)) {
//                    if (in_array(MorphTvRated::class, $reflection->getTraitNames())) {
//                        $models[] = $className;
//                    }
//                }
//            }
//        }

        return $models;
    }
}
