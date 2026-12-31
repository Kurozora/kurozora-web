<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Song;
use App\Models\Studio;
use App\Models\User;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static MentionableType User()
 * @method static MentionableType Anime()
 * @method static MentionableType Manga()
 * @method static MentionableType Game()
 * @method static MentionableType Character()
 * @method static MentionableType Person()
 * @method static MentionableType Studio()
 * @method static MentionableType Song()
 * @method static MentionableType LiveAction()
 */
final class MentionableType extends Enum
{
    const int User      = 1;
    const int Anime     = 2;
    const int Manga     = 3;
    const int Game      = 4;
    const int Character = 5;
    const int Person    = 6;
    const int Studio    = 7;
    const int Song      = 8;
    const int LiveAction = 9;

    /**
     * Returns the type matching the given wire key, case-insensitively.
     *
     * @param string $key
     *
     * @return MentionableType|null
     */
    public static function fromWireKey(string $key): ?MentionableType
    {
        foreach (self::getInstances() as $instance) {
            if (strcasecmp($instance->key, $key) === 0) {
                return $instance;
            }
        }

        return null;
    }

    /**
     * Returns the type matching the given model class.
     *
     * @param string $modelClass
     *
     * @return MentionableType|null
     */
    public static function fromModelClass(string $modelClass): ?MentionableType
    {
        foreach (self::getInstances() as $instance) {
            if ($instance->model() === $modelClass) {
                return $instance;
            }
        }

        return null;
    }

    /**
     * Returns the model class for the type.
     *
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this->value) {
            self::User => User::class,
            self::Anime => Anime::class,
            self::Manga => Manga::class,
            self::Game => Game::class,
            self::Character => Character::class,
            self::Person => Person::class,
            self::Studio => Studio::class,
            self::Song => Song::class,
            self::LiveAction => LiveAction::class,
        };
    }

    /**
     * Returns the URL of the given mentioned model.
     *
     * @param Model $model
     *
     * @return string
     */
    public function url(Model $model): string
    {
        return match ($this->value) {
            self::User => route('profile.details', $model->slug),
            self::Anime => route('anime.details', $model->slug),
            self::Manga => route('manga.details', $model->slug),
            self::Game => route('games.details', $model->slug),
            self::Character => route('characters.details', $model->slug),
            self::Person => route('people.details', $model->slug),
            self::Studio => route('studios.details', $model->slug),
            self::Song => route('songs.details', $model->slug),
            self::LiveAction => route('live-action.details', $model->slug),
        };
    }

    /**
     * Returns the SVG symbol key representing the type.
     *
     * @return string
     */
    public function icon(): string
    {
        return match ($this->value) {
            self::User => 'person_fill',
            self::Anime => 'tv',
            self::Manga => 'book',
            self::Game => 'gamecontroller',
            self::Character => 'totoro',
            self::Person => 'person',
            self::Studio => 'building_2',
            self::Song => 'music_note',
            self::LiveAction => 'film',
        };
    }

    /**
     * Returns the full URL of the image representing the given mentioned model.
     *
     * @param Model $model
     *
     * @return string
     */
    public function image(Model $model): string
    {
        return match ($this->value) {
            self::User => $model->getFirstMediaFullUrl(MediaCollection::Profile())
                ?? asset('images/placeholders/user_profile.webp'),
            self::Anime, self::Manga, self::Game, self::LiveAction => $model->getFirstMediaFullUrl(MediaCollection::Poster())
                ?? asset('images/placeholders/anime_poster.webp'),
            self::Character, self::Person => $model->getFirstMediaFullUrl(MediaCollection::Profile())
                ?? asset('images/placeholders/person_poster.webp'),
            self::Studio => $model->getFirstMediaFullUrl(MediaCollection::Banner())
                ?? $model->getFirstMediaFullUrl(MediaCollection::Profile())
                ?? asset('images/placeholders/studio_profile.webp'),
            self::Song => $model->getFirstMediaFullUrl(MediaCollection::Artwork())
                ?? asset('images/placeholders/music_album.webp'),
        };
    }

    /**
     * Returns the display name of the given mentioned model.
     *
     * @param Model $model
     *
     * @return string
     */
    public function displayName(Model $model): string
    {
        return match ($this->value) {
            self::User => $model->username,
            self::Person => $model->full_name,
            self::Character, self::Studio => $model->name,
            default => $model->title,
        };
    }

    /**
     * Returns the display name out of a Meilisearch hit for the type, without touching the database.
     *
     * @param array $document
     *
     * @return string|null
     */
    public function displayNameFromDocument(array $document): ?string
    {
        return match ($this->value) {
            self::User => $document['username'] ?? null,
            self::Person => $document['full_name'] ?? null,
            self::Character, self::Studio => $document['name'] ?? null,
            default => $document['title'] ?? null,
        };
    }
}
