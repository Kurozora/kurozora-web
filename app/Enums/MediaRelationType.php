<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static MediaRelationType Sequel()
 * @method static MediaRelationType Prequel()
 * @method static MediaRelationType AlternativeSetting()
 * @method static MediaRelationType AlternativeVersion()
 * @method static MediaRelationType SideStory()
 * @method static MediaRelationType Summary()
 * @method static MediaRelationType FullStory()
 * @method static MediaRelationType ParentStory()
 * @method static MediaRelationType SpinOff()
 * @method static MediaRelationType Adaptation()
 * @method static MediaRelationType Character()
 * @method static MediaRelationType Other()
 */
final class MediaRelationType extends Enum
{
    const int Sequel = 1;
    const int Prequel = 2;
    const int AlternativeSetting = 3;
    const int AlternativeVersion = 4;
    const int SideStory = 5;
    const int Summary = 6;
    const int FullStory = 7;
    const int ParentStory = 8;
    const int SpinOff = 9;
    const int Adaptation = 10;
    const int Character = 11;
    const int Other = 12;

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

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

        $this->name = MediaRelationType::getName($enumValue);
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
            self::Sequel => 'Sequel',
            self::Prequel => 'Prequel',
            self::AlternativeSetting => 'Alternative Setting',
            self::AlternativeVersion => 'Alternative Version',
            self::SideStory => 'Side Story',
            self::Summary => 'Summary',
            self::FullStory => 'Full Story',
            self::ParentStory => 'Parent Story',
            self::SpinOff => 'Spin-Off',
            self::Adaptation => 'Adaptation',
            self::Character => 'Character',
            self::Other => 'Other',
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
            self::Sequel => __('Series that are a direct, chronological, continuation of the original story.'),
            self::Prequel => __('Series that tell a story which takes place before another one.'),
            self::AlternativeSetting => __('Series that take place in the same universe, but with different characters.'),
            self::AlternativeVersion => __('Series that usually take place in the same universe with the same characters, but with a different storyline.'),
            self::SideStory => __('Series that focus on a single perspective or point of view about a given situation, incident, or account within the same series.'),
            self::Summary => __('Series that sum up a season or storyline by showing clips of significant events.'),
            self::FullStory => __('The full story of a summarized series.'),
            self::ParentStory => __('The original series from which all other stories are derived.'),
            self::SpinOff => __('Parts of successful series, for example the concept, are taken and given a second series of their own.'),
            self::Adaptation => __('Series adapted from a different source. Usually when a book or a game is adapted to a TV series, and vice versa.'),
            self::Character => __('Series that usually focus on, usually popular, characters of a show.'),
            self::Other => __('Series that don\'t fall under one of the other relation types.'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum member with the given display name.
     *
     * @param string $name
     * @return MediaRelationType|null
     */
    public static function fromName(string $name): ?MediaRelationType
    {
        $value = array_search(mb_strtolower(trim($name)), array_map('mb_strtolower', self::names()), true);

        return $value === false ? null : MediaRelationType::fromValue($value);
    }

    /**
     * The display names keyed by value.
     *
     * @return array
     */
    public static function names(): array
    {
        return collect(self::getValues())
            ->mapWithKeys(fn (int $value) => [$value => self::getName($value)])
            ->sort()
            ->all();
    }
}
