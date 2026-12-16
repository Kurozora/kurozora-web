<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static Source Unknown()
 * @method static Source Original()
 * @method static Source Book()
 * @method static Source PictureBook()
 * @method static Source Manga()
 * @method static Source DigitalManga()
 * @method static Source FourKomaManga()
 * @method static Source WebManga()
 * @method static Source Novel()
 * @method static Source LightNovel()
 * @method static Source VisualNovel()
 * @method static Source Game()
 * @method static Source CardGame()
 * @method static Source Music()
 * @method static Source Radio()
 * @method static Source WebNovel()
 * @method static Source MixedMedia()
 * @method static Source Other()
 */
final class Source extends Enum
{
    const int Unknown = 1;
    const int Original = 2;
    const int Book = 3;
    const int PictureBook = 4;
    const int Manga = 5;
    const int DigitalManga = 6;
    const int FourKomaManga = 7;
    const int WebManga = 8;
    const int Novel = 9;
    const int LightNovel = 10;
    const int VisualNovel = 11;
    const int Game = 12;
    const int CardGame = 13;
    const int Music = 14;
    const int Radio = 15;
    const int WebNovel = 16;
    const int MixedMedia = 17;
    const int Other = 18;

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

        $this->name = Source::getName($enumValue);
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
            self::Unknown => 'Unknown',
            self::Original => 'Original',
            self::Book => 'Book',
            self::PictureBook => 'Picture Book',
            self::Manga => 'Manga',
            self::DigitalManga => 'Digital Manga',
            self::FourKomaManga => '4-Koma Manga',
            self::WebManga => 'Web Manga',
            self::Novel => 'Novel',
            self::LightNovel => 'Light Novel',
            self::VisualNovel => 'Visual Novel',
            self::Game => 'Game',
            self::CardGame => 'Card Game',
            self::Music => 'Music',
            self::Radio => 'Radio',
            self::WebNovel => 'Web novel',
            self::MixedMedia => 'Mixed media',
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
            self::Unknown => __('Origin is unknown due to old age and other factors.'),
            self::Original => __('Series and film produced in-house.'),
            self::Book => __('Adapted from a written or printed work consisting of pages glued or sewn together.'),
            self::PictureBook => __('Adapted from a literary work that combines visual and verbal narratives in a book format.'),
            self::Manga => __('Originally a manga that has been adapted.'),
            self::DigitalManga => __('Adapted from comic strips that are released as a digital book.'),
            self::FourKomaManga => __('Adapted from comic strips that generally consist of four panels per page.'),
            self::WebManga => __('Adapted from comic strips that are released on websites.'),
            self::Novel => __('Adapted from a fictional story of book length.'),
            self::LightNovel => __('Adapted from a book targeting teenagers and young adults.'),
            self::VisualNovel => __('Adapted from an interactive fiction video game which usually features a text-based story.'),
            self::Game => __('Adapted from a video game.'),
            self::CardGame => __('Adapted from a card-based game.'),
            self::Music => __('Adapted from a music video.'),
            self::Radio => __('Adapted from a radio and audio-only program.'),
            self::WebNovel => __('Adapted from a book published mainly on the web.'),
            self::MixedMedia => __('Adapted from a variety of media.'),
            self::Other => __('Adaptations that don\'t fall under common sources.'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum member with the given display name.
     *
     * @param string $name
     * @return Source|null
     */
    public static function fromName(string $name): ?Source
    {
        $value = array_search(mb_strtolower(trim($name)), array_map('mb_strtolower', self::names()), true);

        return $value === false ? null : Source::fromValue($value);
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
            ->all();
    }

    /**
     * The source as the search engine stores it.
     *
     * @return array
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->value,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}
