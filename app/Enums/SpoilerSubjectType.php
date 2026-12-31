<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use BenSampo\Enum\Enum;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static SpoilerSubjectType Anime()
 * @method static SpoilerSubjectType Manga()
 * @method static SpoilerSubjectType Game()
 * @method static SpoilerSubjectType Episode()
 * @method static SpoilerSubjectType LiveAction()
 */
final class SpoilerSubjectType extends Enum
{
    const string Anime = 'anime';
    const string Manga = 'manga';
    const string Game = 'game';
    const string Episode = 'episode';
    const string LiveAction = 'live-action';

    /**
     * Returns the type of the given model.
     *
     * @param Model $model
     *
     * @return SpoilerSubjectType
     */
    public static function fromModel(Model $model): SpoilerSubjectType
    {
        return match ($model::class) {
            Anime::class => self::Anime(),
            Manga::class => self::Manga(),
            Game::class => self::Game(),
            Episode::class => self::Episode(),
            LiveAction::class => self::LiveAction(),
        };
    }

    /**
     * Returns the model class of the type.
     *
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this->value) {
            self::Anime => Anime::class,
            self::Manga => Manga::class,
            self::Game => Game::class,
            self::Episode => Episode::class,
            self::LiveAction => LiveAction::class,
        };
    }

    /**
     * Returns the name of the type.
     *
     * @return string
     */
    public function title(): string
    {
        return match ($this->value) {
            self::Anime => __('Anime'),
            self::Manga => __('Manga'),
            self::Game => __('Game'),
            self::Episode => __('Episode'),
            self::LiveAction => __('Live Action'),
        };
    }
}
