<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\Genre;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Recap;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Theme;
use App\Models\User;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static SidebarPinKind Anime()
 * @method static SidebarPinKind Manga()
 * @method static SidebarPinKind Game()
 * @method static SidebarPinKind Character()
 * @method static SidebarPinKind Person()
 * @method static SidebarPinKind Studio()
 * @method static SidebarPinKind User()
 * @method static SidebarPinKind Library()
 * @method static SidebarPinKind Song()
 * @method static SidebarPinKind Episode()
 * @method static SidebarPinKind Genre()
 * @method static SidebarPinKind Theme()
 * @method static SidebarPinKind Recap()
 * @method static SidebarPinKind LiveAction()
 */
final class SidebarPinKind extends Enum
{
    const int Anime = 0;
    const int Manga = 1;
    const int Game = 2;
    const int Character = 3;
    const int Person = 4;
    const int Studio = 5;
    const int User = 6;
    const int Library = 7;
    const int Song = 8;
    const int Episode = 9;
    const int Genre = 10;
    const int Theme = 11;
    const int Recap = 12;
    const int LiveAction = 14;

    /**
     * The kind of page a model has.
     *
     * @param Model $model
     *
     * @return static
     */
    public static function fromModel(Model $model): static
    {
        return self::fromValue(match ($model::class) {
            Manga::class => self::Manga,
            Game::class => self::Game,
            Character::class => self::Character,
            Person::class => self::Person,
            Studio::class => self::Studio,
            User::class => self::User,
            Song::class => self::Song,
            Episode::class => self::Episode,
            Genre::class => self::Genre,
            Theme::class => self::Theme,
            Recap::class => self::Recap,
            LiveAction::class => self::LiveAction,
            default => self::Anime,
        });
    }

    /**
     * The relations a new pin of the page is made from.
     *
     * @return array
     */
    public function relations(): array
    {
        return match ($this->value) {
            self::Anime, self::Manga, self::Game, self::LiveAction, self::Character => ['media', 'translation'],
            self::Episode => ['media', 'translation', 'anime.translation'],
            default => ['media'],
        };
    }

    /**
     * The model class of the pinned page.
     *
     * @return string|null
     */
    public function modelClass(): ?string
    {
        return match ($this->value) {
            self::Anime => Anime::class,
            self::Manga => Manga::class,
            self::Game => Game::class,
            self::Character => Character::class,
            self::Person => Person::class,
            self::Studio => Studio::class,
            self::User => User::class,
            self::Song => Song::class,
            self::Episode => Episode::class,
            self::Genre => Genre::class,
            self::Theme => Theme::class,
            self::LiveAction => LiveAction::class,
            default => null,
        };
    }

    /**
     * The column that identifies the page in its address.
     *
     * @return string
     */
    public function keyColumn(): string
    {
        return match ($this->value) {
            self::Song => 'id',
            self::Episode => 'public_id',
            self::Recap => 'year',
            default => 'slug',
        };
    }

    /**
     * The kind of library the pinned title belongs in.
     *
     * @return int|null
     */
    public function libraryKind(): ?int
    {
        return match ($this->value) {
            self::Anime => UserLibraryKind::Anime,
            self::Manga => UserLibraryKind::Manga,
            self::Game => UserLibraryKind::Game,
            self::LiveAction => UserLibraryKind::LiveAction,
            default => null,
        };
    }

    /**
     * The address of the pinned page.
     *
     * @param string $key
     *
     * @return string|null
     */
    public function url(string $key): ?string
    {
        return match ($this->value) {
            self::Anime => route('anime.details', $key, absolute: false),
            self::Manga => route('manga.details', $key, absolute: false),
            self::Game => route('games.details', $key, absolute: false),
            self::Character => route('characters.details', $key, absolute: false),
            self::Person => route('people.details', $key, absolute: false),
            self::Studio => route('studios.details', $key, absolute: false),
            self::User => route('profile.details', $key, absolute: false),
            self::Song => route('songs.details', $key, absolute: false),
            self::Episode => route('episodes.details', $key, absolute: false),
            self::Genre => route('genres.details', $key, absolute: false),
            self::Theme => route('themes.details', $key, absolute: false),
            self::Recap => route('recap.index', ['year' => $key], absolute: false),
            self::LiveAction => route('live-action.details', $key, absolute: false),
            default => null,
        };
    }

    /**
     * The label of the action that pins the page.
     *
     * @return string
     */
    public function pinLabel(): string
    {
        return match ($this->value) {
            self::Manga => __('Pin Manga'),
            self::Game => __('Pin Game'),
            self::Character => __('Pin Character'),
            self::Person => __('Pin Person'),
            self::Studio => __('Pin Studio'),
            self::User => __('Pin Profile'),
            self::Library => __('Pin Status'),
            self::Song => __('Pin Song'),
            self::Episode => __('Pin Episode'),
            self::Genre => __('Pin Genre'),
            self::Theme => __('Pin Theme'),
            self::Recap => __('Pin Re:CAP'),
            self::LiveAction => __('Pin Live Action'),
            default => __('Pin Anime'),
        };
    }

    /**
     * The label of the action that unpins the page.
     *
     * @return string
     */
    public function unpinLabel(): string
    {
        return match ($this->value) {
            self::Manga => __('Unpin Manga'),
            self::Game => __('Unpin Game'),
            self::Character => __('Unpin Character'),
            self::Person => __('Unpin Person'),
            self::Studio => __('Unpin Studio'),
            self::User => __('Unpin Profile'),
            self::Library => __('Unpin Status'),
            self::Song => __('Unpin Song'),
            self::Episode => __('Unpin Episode'),
            self::Genre => __('Unpin Genre'),
            self::Theme => __('Unpin Theme'),
            self::Recap => __('Unpin Re:CAP'),
            self::LiveAction => __('Unpin Live Action'),
            default => __('Unpin Anime'),
        };
    }
}
