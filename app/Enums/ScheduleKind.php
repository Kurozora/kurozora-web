<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;

/**
 * @method static ScheduleKind Anime()
 * @method static ScheduleKind Manga()
 * @method static ScheduleKind Game()
 * @method static ScheduleKind LiveAction()
 * @method static ScheduleKind Novel()
 */
final class ScheduleKind extends Enum
{
    const int Anime = 0;
    const int Manga = 1;
    const int Game = 2;
    const int LiveAction = 3;
    const int Novel = 5;

    /**
     * The kind scheduled under the given query type.
     *
     * @param string $type
     *
     * @return self
     */
    public static function fromType(string $type): self
    {
        return self::fromValue(match (strtolower($type)) {
            'game' => self::Game,
            'manga' => self::Manga,
            'novels' => self::Novel,
            'live-action' => self::LiveAction,
            default => self::Anime,
        });
    }

    /**
     * The query type of the kind.
     *
     * @return string
     */
    public function type(): string
    {
        return match ($this->value) {
            self::Game => 'game',
            self::Manga => 'manga',
            self::Novel => 'novels',
            self::LiveAction => 'live-action',
            default => 'anime',
        };
    }

    /**
     * The name of the kind.
     *
     * @return string
     */
    public function name(): string
    {
        return match ($this->value) {
            self::Game => __('Game'),
            self::Manga => __('Manga'),
            self::Novel => __('Novels'),
            self::LiveAction => __('Live Action'),
            default => __('Anime'),
        };
    }

    /**
     * The address of the kind's schedule.
     *
     * @return string
     */
    public function url(): string
    {
        return $this->value === self::Anime ? route('schedule') : route('schedule', ['type' => $this->type()]);
    }
}
