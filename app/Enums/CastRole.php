<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static CastRole Protagonist()
 * @method static CastRole Deuteragonist()
 * @method static CastRole Tritagonist()
 * @method static CastRole SupportingCharacter()
 * @method static CastRole Antagonist()
 * @method static CastRole Antihero()
 * @method static CastRole Archenemy()
 * @method static CastRole FocalCharacter()
 * @method static CastRole Foil()
 * @method static CastRole Narrator()
 * @method static CastRole TitleCharacter()
 */
final class CastRole extends Enum
{
    const int Protagonist = 1;
    const int Deuteragonist = 2;
    const int Tritagonist = 3;
    const int SupportingCharacter = 4;
    const int Antagonist = 5;
    const int Antihero = 6;
    const int Archenemy = 7;
    const int FocalCharacter = 8;
    const int Foil = 9;
    const int Narrator = 10;
    const int TitleCharacter = 11;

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

        $this->name = CastRole::getName($enumValue);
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
            self::Protagonist => 'Protagonist',
            self::Deuteragonist => 'Deuteragonist',
            self::Tritagonist => 'Tritagonist',
            self::SupportingCharacter => 'Supporting Character',
            self::Antagonist => 'Antagonist',
            self::Antihero => 'Antihero',
            self::Archenemy => 'Archenemy',
            self::FocalCharacter => 'Focal Character',
            self::Foil => 'Foil',
            self::Narrator => 'Narrator',
            self::TitleCharacter => 'Title Character',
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
            self::Protagonist => __('The leading character or one of the major characters.'),
            self::Deuteragonist => __('The secondary character such as the protagonist’s sidekick or love interest.'),
            self::Tritagonist => __('The third most important character that usually acts as the instigator or cause of the sufferings of the protagonist.'),
            self::SupportingCharacter => __('A character who is not the focus of the primary storyline.'),
            self::Antagonist => __('A character who is presented as the chief foe of the protagonist.'),
            self::Antihero => __('A main character who lacks conventional heroic qualities and attributes such as idealism, courage, and morality.'),
            self::Archenemy => __('The most prominent and worst enemy of the protagonist.'),
            self::FocalCharacter => __('The character on whom the audience is meant to place the majority of their interest and attention.'),
            self::Foil => __('A character who contrasts with the protagonist in order to better highlight or differentiate certain qualities of the protagonist.'),
            self::Narrator => __('A character, usually an unspecified literary voice, who delivers information about the story to the audience.'),
            self::TitleCharacter => __('The character who is named or referred to in the title of the work.'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum member with the given display name.
     *
     * @param string $name
     * @return CastRole|null
     */
    public static function fromName(string $name): ?CastRole
    {
        $value = array_search(mb_strtolower(trim($name)), array_map('mb_strtolower', self::names()), true);

        return $value === false ? null : CastRole::fromValue($value);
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
