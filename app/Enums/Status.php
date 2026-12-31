<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static Status AnimeToBeAnnounced()
 * @method static Status AnimeNotAiringYet()
 * @method static Status AnimeCurrentlyAiring()
 * @method static Status AnimeFinishedAiring()
 * @method static Status AnimeOnHiatus()
 * @method static Status MangaToBeAnnounced()
 * @method static Status MangaNotPublishedYet()
 * @method static Status MangaCurrentlyPublishing()
 * @method static Status MangaFinishedPublishing()
 * @method static Status MangaOnHiatus()
 * @method static Status MangaDiscontinued()
 * @method static Status GameToBeAnnounced()
 * @method static Status GameNotPublishedYet()
 * @method static Status GameCurrentlyPublishing()
 * @method static Status GameFinishedPublishing()
 * @method static Status GameOnHiatus()
 * @method static Status GameDiscontinued()
 * @method static Status AnimeDiscontinued()
 * @method static Status LiveActionToBeAnnounced()
 * @method static Status LiveActionNotAiringYet()
 * @method static Status LiveActionCurrentlyAiring()
 * @method static Status LiveActionFinishedAiring()
 * @method static Status LiveActionOnHiatus()
 * @method static Status LiveActionDiscontinued()
 */
final class Status extends Enum
{
    const int AnimeToBeAnnounced = 1;
    const int AnimeNotAiringYet = 2;
    const int AnimeCurrentlyAiring = 3;
    const int AnimeFinishedAiring = 4;
    const int AnimeOnHiatus = 5;
    const int MangaToBeAnnounced = 6;
    const int MangaNotPublishedYet = 7;
    const int MangaCurrentlyPublishing = 8;
    const int MangaFinishedPublishing = 9;
    const int MangaOnHiatus = 10;
    const int MangaDiscontinued = 11;
    const int GameToBeAnnounced = 12;
    const int GameNotPublishedYet = 13;
    const int GameCurrentlyPublishing = 14;
    const int GameFinishedPublishing = 15;
    const int GameOnHiatus = 16;
    const int GameDiscontinued = 17;
    const int AnimeDiscontinued = 18;
    const int LiveActionToBeAnnounced = 19;
    const int LiveActionNotAiringYet = 20;
    const int LiveActionCurrentlyAiring = 21;
    const int LiveActionFinishedAiring = 22;
    const int LiveActionOnHiatus = 23;
    const int LiveActionDiscontinued = 24;

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * The kind of title the status belongs to.
     *
     * @var string
     */
    public string $type;

    /**
     * The hex color of the status.
     *
     * @var string
     */
    public string $color;

    /**
     * Construct an Enum instance.
     *
     * @param mixed $enumValue
     * @return void
     * @throws InvalidEnumMemberException
     */
    public function __construct(mixed $enumValue)
    {
        parent::__construct($enumValue);

        $this->name = Status::getName($enumValue);
        $this->type = Status::getType($enumValue);
        $this->color = Status::getColor($enumValue);
    }

    /**
     * Get the display name for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getName(mixed $value): string
    {
        return match ((int) $value) {
            self::AnimeToBeAnnounced, self::MangaToBeAnnounced, self::GameToBeAnnounced, self::LiveActionToBeAnnounced => 'To Be Announced',
            self::AnimeNotAiringYet, self::LiveActionNotAiringYet => 'Not Airing Yet',
            self::AnimeCurrentlyAiring, self::LiveActionCurrentlyAiring => 'Currently Airing',
            self::AnimeFinishedAiring, self::LiveActionFinishedAiring => 'Finished Airing',
            self::AnimeOnHiatus, self::MangaOnHiatus, self::GameOnHiatus, self::LiveActionOnHiatus => 'On Hiatus',
            self::MangaNotPublishedYet, self::GameNotPublishedYet => 'Not Published Yet',
            self::MangaCurrentlyPublishing, self::GameCurrentlyPublishing => 'Currently Publishing',
            self::MangaFinishedPublishing, self::GameFinishedPublishing => 'Finished Publishing',
            self::MangaDiscontinued, self::GameDiscontinued, self::AnimeDiscontinued, self::LiveActionDiscontinued => 'Discontinued',
        };
    }

    /**
     * Get the kind of title an enum value belongs to.
     *
     * @param mixed $value
     * @return string
     */
    public static function getType(mixed $value): string
    {
        return match ((int) $value) {
            self::AnimeToBeAnnounced, self::AnimeNotAiringYet, self::AnimeCurrentlyAiring, self::AnimeFinishedAiring, self::AnimeOnHiatus, self::AnimeDiscontinued => 'anime',
            self::MangaToBeAnnounced, self::MangaNotPublishedYet, self::MangaCurrentlyPublishing, self::MangaFinishedPublishing, self::MangaOnHiatus, self::MangaDiscontinued => 'manga',
            self::GameToBeAnnounced, self::GameNotPublishedYet, self::GameCurrentlyPublishing, self::GameFinishedPublishing, self::GameOnHiatus, self::GameDiscontinued => 'game',
            self::LiveActionToBeAnnounced, self::LiveActionNotAiringYet, self::LiveActionCurrentlyAiring, self::LiveActionFinishedAiring, self::LiveActionOnHiatus, self::LiveActionDiscontinued => 'live-action',
        };
    }

    /**
     * Get the hex color for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getColor(mixed $value): string
    {
        return match ((int) $value) {
            self::AnimeToBeAnnounced, self::MangaToBeAnnounced, self::GameToBeAnnounced, self::LiveActionToBeAnnounced => '#4338ca',
            self::AnimeNotAiringYet, self::MangaNotPublishedYet, self::GameNotPublishedYet, self::LiveActionNotAiringYet => '#f59f0b',
            self::AnimeCurrentlyAiring, self::MangaCurrentlyPublishing, self::GameCurrentlyPublishing, self::LiveActionCurrentlyAiring => '#22c55e',
            self::AnimeFinishedAiring, self::MangaFinishedPublishing, self::GameFinishedPublishing, self::LiveActionFinishedAiring => '#ef4444',
            self::AnimeOnHiatus, self::MangaOnHiatus, self::GameOnHiatus, self::LiveActionOnHiatus => '#71717a',
            self::MangaDiscontinued, self::GameDiscontinued, self::AnimeDiscontinued, self::LiveActionDiscontinued => '#000000',
        };
    }

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return match ((int) $value) {
            self::AnimeToBeAnnounced, self::MangaToBeAnnounced, self::GameToBeAnnounced, self::LiveActionToBeAnnounced => __('No official release date has been announced.'),
            self::AnimeNotAiringYet, self::LiveActionNotAiringYet => __('To premiere on the announced date.'),
            self::AnimeCurrentlyAiring, self::LiveActionCurrentlyAiring => __('The series is currently ongoing.'),
            self::AnimeFinishedAiring, self::LiveActionFinishedAiring => __('The series has come to an end.'),
            self::AnimeOnHiatus, self::LiveActionOnHiatus => __('The series is on a break for a while.'),
            self::MangaNotPublishedYet, self::GameNotPublishedYet => __('Will start publishing on the announced date.'),
            self::MangaCurrentlyPublishing, self::GameCurrentlyPublishing => __('Publishing is ongoing.'),
            self::MangaFinishedPublishing, self::GameFinishedPublishing => __('Publishing has come to an end.'),
            self::MangaOnHiatus, self::GameOnHiatus => __('Publishing is on a break for a while.'),
            self::MangaDiscontinued, self::GameDiscontinued => __('Publishing has been stopped permanently.'),
            self::AnimeDiscontinued, self::LiveActionDiscontinued => __('Releasing has been stopped permanently.'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum member of the kind with the given display name.
     *
     * @param string $name
     * @param string $type
     * @return Status|null
     */
    public static function fromName(string $name, string $type): ?Status
    {
        $value = array_search(mb_strtolower(trim($name)), array_map('mb_strtolower', self::names($type)), true);

        return $value === false ? null : Status::fromValue($value);
    }

    /**
     * The display names of a kind keyed by value.
     *
     * @param string $type
     * @return array
     */
    public static function names(string $type): array
    {
        return collect(self::getValues())
            ->filter(fn (int $value) => self::getType($value) === $type)
            ->mapWithKeys(fn (int $value) => [$value => self::getName($value)])
            ->all();
    }

    /**
     * The status as the search engine stores it.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->value,
            'type' => $this->type,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}
