<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PreviousSlug extends KModel
{
    // Table name
    const string TABLE_NAME = 'previous_slugs';
    protected $table = self::TABLE_NAME;

    /**
     * The name of the "updated at" column.
     *
     * @var string|null
     */
    const UPDATED_AT = null;

    /**
     * The entity the slug used to lead to.
     *
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Whether another entity of the same kind used the slug before.
     *
     * @param Model  $entity
     * @param string $slug
     *
     * @return bool
     */
    public static function isTakenByAnother(Model $entity, string $slug): bool
    {
        return static::where('model_type', '=', $entity->getMorphClass())
            ->where('slug', '=', $slug)
            ->when($entity->exists, function ($query) use ($entity) {
                $query->where('model_id', '!=', $entity->getKey());
            })
            ->exists();
    }

    /**
     * Keep the entity's old slug after it changed.
     *
     * @param Model  $entity
     * @param string $oldSlug
     * @param string $newSlug
     *
     * @return void
     */
    public static function recordChange(Model $entity, string $oldSlug, string $newSlug): void
    {
        static::where('model_type', '=', $entity->getMorphClass())
            ->where('model_id', '=', $entity->getKey())
            ->where('slug', '=', $newSlug)
            ->delete();

        static::updateOrCreate([
            'model_type' => $entity->getMorphClass(),
            'slug' => $oldSlug,
        ], [
            'model_id' => $entity->getKey(),
        ]);
    }
}
