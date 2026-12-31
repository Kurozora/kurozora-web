<?php

namespace App\Enums;

use App\Models\Season;
use App\Models\User;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static ShareCardKind Anime()
 * @method static ShareCardKind Manga()
 * @method static ShareCardKind Game()
 * @method static ShareCardKind LiveAction()
 * @method static ShareCardKind Character()
 * @method static ShareCardKind Person()
 * @method static ShareCardKind Studio()
 * @method static ShareCardKind User()
 * @method static ShareCardKind Song()
 * @method static ShareCardKind Library()
 * @method static ShareCardKind Episode()
 * @method static ShareCardKind Season()
 */
final class ShareCardKind extends Enum
{
    const int Anime = SidebarPinKind::Anime;
    const int Manga = SidebarPinKind::Manga;
    const int Game = SidebarPinKind::Game;
    const int Character = SidebarPinKind::Character;
    const int Person = SidebarPinKind::Person;
    const int Studio = SidebarPinKind::Studio;
    const int User = SidebarPinKind::User;
    const int Song = SidebarPinKind::Song;
    const int Library = SidebarPinKind::Library;
    const int Episode = SidebarPinKind::Episode;
    const int Season = 13;
    const int LiveAction = SidebarPinKind::LiveAction;

    /**
     * Returns the kind of the given page.
     *
     * @param Model $model
     *
     * @return static
     */
    public static function fromModel(Model $model): static
    {
        return $model instanceof Season
            ? self::Season()
            : self::fromValue(SidebarPinKind::fromModel($model)->value);
    }

    /**
     * Returns the kind clients know by the given name.
     *
     * @param string $clientName
     *
     * @return static|null
     */
    public static function fromClientName(string $clientName): ?static
    {
        return array_find(self::getInstances(), fn (ShareCardKind $kind) => $kind->clientName() === $clientName);
    }

    /**
     * Returns the names clients use for the kinds.
     *
     * @return string[]
     */
    public static function clientNames(): array
    {
        return array_values(array_map(fn (ShareCardKind $kind) => $kind->clientName(), self::getInstances()));
    }

    /**
     * Returns the name clients use for the kind.
     *
     * @return string
     */
    public function clientName(): string
    {
        return strtolower($this->key);
    }

    /**
     * Returns the model class of the kind.
     *
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this->value) {
            self::Season => Season::class,
            self::Library => User::class,
            default => SidebarPinKind::fromValue($this->value)->modelClass(),
        };
    }

    /**
     * Returns the column that identifies the page in its address.
     *
     * @return string
     */
    public function keyColumn(): string
    {
        return match ($this->value) {
            self::Season => 'public_id',
            self::Library => SidebarPinKind::User()->keyColumn(),
            default => SidebarPinKind::fromValue($this->value)->keyColumn(),
        };
    }

    /**
     * Returns the column that identifies the page in the API.
     *
     * @return string
     */
    public function clientIDColumn(): string
    {
        return in_array($this->value, [self::Season, self::Episode], true) ? 'public_id' : 'id';
    }

    /**
     * Returns the relations a card of the kind is made from.
     *
     * @return string[]
     */
    public function relations(): array
    {
        return match ($this->value) {
            self::Anime, self::Manga, self::Game, self::LiveAction => ['media', 'translation', 'mediaStat'],
            self::Season => ['media', 'translation', 'anime.media', 'anime.translation'],
            self::Episode => ['media', 'translation', 'mediaStat', 'season', 'anime.media', 'anime.translation'],
            self::Character => ['media', 'translation'],
            self::Person, self::Studio => ['media', 'mediaStat'],
            default => ['media'],
        };
    }

    /**
     * Returns the page with the given key.
     *
     * @param string $key
     *
     * @return Model
     */
    public function find(string $key): Model
    {
        return $this->modelClass()::where($this->keyColumn(), '=', $key)->firstOrFail();
    }
}
