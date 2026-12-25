<?php

namespace App\Observers;

use App\Enums\ContributionFieldLocation;
use App\Enums\ContributionKind;
use App\Models\Anime;
use App\Models\AnimeTranslation;
use App\Models\Chapter;
use App\Models\ChapterTranslation;
use App\Models\Character;
use App\Models\CharacterTranslation;
use App\Models\Episode;
use App\Models\EpisodeTranslation;
use App\Models\Game;
use App\Models\GameTranslation;
use App\Models\Genre;
use App\Models\GenreTranslation;
use App\Models\LiveAction;
use App\Models\LiveActionTranslation;
use App\Models\Manga;
use App\Models\MangaTranslation;
use App\Models\Platform;
use App\Models\PlatformTranslation;
use App\Models\Season;
use App\Models\SeasonTranslation;
use App\Models\Song;
use App\Models\SongTranslation;
use App\Models\Theme;
use App\Models\ThemeTranslation;
use App\Models\Volume;
use App\Models\VolumeTranslation;
use App\Services\ContributionService;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

class ContributionTranslationObserver
{
    /**
     * The entity each translation model belongs to.
     *
     * @var array
     */
    const array ENTITIES = [
        AnimeTranslation::class => Anime::class,
        SeasonTranslation::class => Season::class,
        EpisodeTranslation::class => Episode::class,
        MangaTranslation::class => Manga::class,
        VolumeTranslation::class => Volume::class,
        ChapterTranslation::class => Chapter::class,
        GameTranslation::class => Game::class,
        LiveActionTranslation::class => LiveAction::class,
        CharacterTranslation::class => Character::class,
        PlatformTranslation::class => Platform::class,
        SongTranslation::class => Song::class,
        GenreTranslation::class => Genre::class,
        ThemeTranslation::class => Theme::class,
    ];

    /**
     * The values each translation being saved had before the save.
     *
     * @var WeakMap|null
     */
    private static ?WeakMap $pendingSaves = null;

    /**
     * The previous values of the translation's fields that the save changes.
     *
     * @param Model $entity
     * @param Model $translation
     *
     * @return array
     */
    public static function changedValues(Model $entity, Model $translation): array
    {
        $locale = $translation->getAttribute($entity->getLocaleKey());
        $values = [];

        foreach ($entity::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Translation) {
                continue;
            }

            if ($translation->exists ? !$translation->isDirty($field->attribute) : $translation->getAttribute($field->attribute) === null) {
                continue;
            }

            $values['translations.' . $locale . '.' . $field->attribute] = $translation->exists ? $translation->getOriginal($field->attribute) : null;
        }

        return $values;
    }

    /**
     * Handle the translation "saving" event.
     *
     * @param Model $translation
     *
     * @return void
     */
    public function saving(Model $translation): void
    {
        if (ContributionObserver::isPaused() || ContributionObserver::holds($translation)) {
            return;
        }

        self::pendingSaves()[$translation] = self::changedValues($this->entity($translation), $translation);
    }

    /**
     * Handle the translation "saved" event.
     *
     * @param Model $translation
     *
     * @return void
     */
    public function saved(Model $translation): void
    {
        $previousValues = self::pendingSaves()[$translation] ?? [];
        unset(self::pendingSaves()[$translation]);

        if ($previousValues === [] || ContributionObserver::holds($translation)) {
            return;
        }

        $entity = $this->entity($translation);
        $values = [];

        foreach ($previousValues as $key => $oldValue) {
            $values[$key] = [$oldValue, $translation->getAttribute($entity::contributionField($key)->attribute)];
        }

        app(ContributionService::class)->recordApplied($entity, $values, ContributionObserver::author());
    }

    /**
     * Handle the translation "deleted" event.
     *
     * @param Model $translation
     *
     * @return void
     */
    public function deleted(Model $translation): void
    {
        if (ContributionObserver::isPaused() || ContributionObserver::wasAlreadyDeleted($translation)) {
            return;
        }

        $this->recordWholeTranslation($translation, true);
    }

    /**
     * Handle the translation "restored" event.
     *
     * @param Model $translation
     *
     * @return void
     */
    public function restored(Model $translation): void
    {
        if (ContributionObserver::isPaused()) {
            return;
        }

        $this->recordWholeTranslation($translation, false);
    }

    /**
     * Record every value of the translation as removed or added.
     *
     * @param Model $translation
     * @param bool  $isRemoved
     *
     * @return void
     */
    private function recordWholeTranslation(Model $translation, bool $isRemoved): void
    {
        $entity = $this->entity($translation);
        $locale = $translation->getAttribute($entity->getLocaleKey());
        $values = [];

        foreach ($entity::contributionFields() as $field) {
            if ($field->location !== ContributionFieldLocation::Translation) {
                continue;
            }

            $value = $translation->getAttribute($field->attribute);
            $values['translations.' . $locale . '.' . $field->attribute] = $isRemoved ? [$value, null] : [null, $value];
        }

        app(ContributionService::class)->recordApplied($entity, $values, ContributionObserver::author());
    }

    /**
     * A reference to the entity the translation belongs to.
     *
     * @param Model $translation
     *
     * @return Model
     */
    private function entity(Model $translation): Model
    {
        $entityClass = self::ENTITIES[$translation::class];
        $entity = new $entityClass;
        $entity->setAttribute($entity->getKeyName(), $translation->getAttribute($entity->getTranslationRelationKey()));

        return $entity;
    }

    /**
     * The values of translations being saved.
     *
     * @return WeakMap
     */
    private static function pendingSaves(): WeakMap
    {
        return self::$pendingSaves ??= new WeakMap;
    }
}
