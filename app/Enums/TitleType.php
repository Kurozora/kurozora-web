<?php declare(strict_types=1);

namespace App\Enums;

use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;

/**
 * @method static TitleType AnimeUnknown()
 * @method static TitleType AnimeTV()
 * @method static TitleType AnimeOVA()
 * @method static TitleType AnimeMovie()
 * @method static TitleType AnimeSpecial()
 * @method static TitleType AnimeONA()
 * @method static TitleType AnimeMusic()
 * @method static TitleType MangaUnknown()
 * @method static TitleType MangaDoujinshi()
 * @method static TitleType MangaManhwa()
 * @method static TitleType MangaManhua()
 * @method static TitleType MangaOEL()
 * @method static TitleType MangaNovel()
 * @method static TitleType MangaManga()
 * @method static TitleType MangaLightNovel()
 * @method static TitleType MangaOneShot()
 * @method static TitleType GameDLC()
 * @method static TitleType GameMOD()
 * @method static TitleType GameFullGame()
 * @method static TitleType AnimeTVSpecial()
 * @method static TitleType AnimeCM()
 * @method static TitleType AnimePV()
 * @method static TitleType GameEpisode()
 * @method static TitleType GameSeason()
 * @method static TitleType LiveActionUnknown()
 * @method static TitleType LiveActionTV()
 * @method static TitleType LiveActionMovie()
 * @method static TitleType LiveActionTVSpecial()
 * @method static TitleType LiveActionWebSeries()
 */
final class TitleType extends Enum
{
    const int AnimeUnknown = 1;
    const int AnimeTV = 2;
    const int AnimeOVA = 3;
    const int AnimeMovie = 4;
    const int AnimeSpecial = 5;
    const int AnimeONA = 6;
    const int AnimeMusic = 7;
    const int MangaUnknown = 8;
    const int MangaDoujinshi = 9;
    const int MangaManhwa = 10;
    const int MangaManhua = 11;
    const int MangaOEL = 12;
    const int MangaNovel = 13;
    const int MangaManga = 14;
    const int MangaLightNovel = 15;
    const int MangaOneShot = 16;
    const int GameDLC = 17;
    const int GameMOD = 18;
    const int GameFullGame = 19;
    const int AnimeTVSpecial = 20;
    const int AnimeCM = 21;
    const int AnimePV = 22;
    const int GameEpisode = 23;
    const int GameSeason = 24;
    const int LiveActionUnknown = 25;
    const int LiveActionTV = 26;
    const int LiveActionMovie = 27;
    const int LiveActionTVSpecial = 28;
    const int LiveActionWebSeries = 29;

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * The kind of title the type belongs to.
     *
     * @var string
     */
    public string $type;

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

        $this->name = TitleType::getName($enumValue);
        $this->type = TitleType::getType($enumValue);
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
            self::AnimeUnknown, self::MangaUnknown, self::LiveActionUnknown => 'Unknown',
            self::AnimeTV, self::LiveActionTV => 'TV',
            self::AnimeOVA => 'OVA',
            self::AnimeMovie, self::LiveActionMovie => 'Movie',
            self::AnimeSpecial => 'Special',
            self::AnimeONA => 'ONA',
            self::AnimeMusic => 'Music',
            self::MangaDoujinshi => 'Doujinshi',
            self::MangaManhwa => 'Manhwa',
            self::MangaManhua => 'Manhua',
            self::MangaOEL => 'OEL',
            self::MangaNovel => 'Novel',
            self::MangaManga => 'Manga',
            self::MangaLightNovel => 'Light Novel',
            self::MangaOneShot => 'One-shot',
            self::GameDLC => 'DLC',
            self::GameMOD => 'MOD',
            self::GameFullGame => 'Full Game',
            self::AnimeTVSpecial, self::LiveActionTVSpecial => 'TV Special',
            self::LiveActionWebSeries => 'Web Series',
            self::AnimeCM => 'CM',
            self::AnimePV => 'PV',
            self::GameEpisode => 'Episode',
            self::GameSeason => 'Season',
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
            self::AnimeUnknown, self::AnimeTV, self::AnimeOVA, self::AnimeMovie, self::AnimeSpecial, self::AnimeONA, self::AnimeMusic, self::AnimeTVSpecial, self::AnimeCM, self::AnimePV => 'anime',
            self::MangaUnknown, self::MangaDoujinshi, self::MangaManhwa, self::MangaManhua, self::MangaOEL, self::MangaNovel, self::MangaManga, self::MangaLightNovel, self::MangaOneShot => 'manga',
            self::GameDLC, self::GameMOD, self::GameFullGame, self::GameEpisode, self::GameSeason => 'game',
            self::LiveActionUnknown, self::LiveActionTV, self::LiveActionMovie, self::LiveActionTVSpecial, self::LiveActionWebSeries => 'live-action',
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
            self::AnimeUnknown, self::MangaUnknown, self::LiveActionUnknown => __('Type is unknown due to old age and other factors.'),
            self::AnimeTV, self::LiveActionTV => __('A show that aired on television.'),
            self::AnimeOVA => __('Original Video Animation in home video formats.'),
            self::AnimeMovie, self::LiveActionMovie => __('A short or feature length film.'),
            self::AnimeSpecial => __('A standalone series with a self-contained story.'),
            self::AnimeONA => __('Original Net Animation that is released on the internet.'),
            self::AnimeMusic => __('A short film that integrates a song.'),
            self::MangaDoujinshi => __('Self-published print works.'),
            self::MangaManhwa => __('Comic strips of Korean origin.'),
            self::MangaManhua => __('Comic strips of Chinese origin.'),
            self::MangaOEL => __('An Original English-Language manga that is originally published in English.'),
            self::MangaNovel => __('A fictional story of book length.'),
            self::MangaManga => __('Comic strips of Japanese origin.'),
            self::MangaLightNovel => __('A novel targeting teenagers and young adults.'),
            self::MangaOneShot => __('A standalone issue with a self-contained story.'),
            self::GameDLC => __('Downloadable content that can be purchased online and added on to a video game, as to enhance its features.'),
            self::GameMOD => __('Modification is performed to change the operations of a game in par with the requirements, environment, or experience.'),
            self::GameFullGame => __('A standalone video game that doesn\'t require any additional content or downloads to play.'),
            self::AnimeTVSpecial, self::LiveActionTVSpecial => __('A standalone television series or episode with a self-contained story.'),
            self::LiveActionWebSeries => __('A series that is released on the internet.'),
            self::AnimeCM => __('A short advertisement usually shown on television.'),
            self::AnimePV => __('A promotional video that previews the storyline of a series.'),
            self::GameEpisode => __('A single self-contained part of a larger, serialized release.'),
            self::GameSeason => __('A time-boxed batch of content released on a recurring schedule.'),
            default => parent::getDescription((int) $value),
        };
    }

    /**
     * Get the enum member of the kind with the given display name.
     *
     * @param string $name
     * @param string $type
     * @return TitleType|null
     */
    public static function fromName(string $name, string $type): ?TitleType
    {
        $value = array_search(mb_strtolower(trim($name)), array_map('mb_strtolower', self::names($type)), true);

        return $value === false ? null : TitleType::fromValue($value);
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
     * The types in the order a library counts them.
     *
     * @return array
     */
    public static function libraryOrder(): array
    {
        return [
            self::AnimeUnknown,
            self::AnimeTV,
            self::AnimeMovie,
            self::AnimeOVA,
            self::AnimeONA,
            self::AnimeTVSpecial,
            self::AnimeSpecial,
            self::AnimeMusic,
            self::AnimePV,
            self::AnimeCM,
            self::MangaUnknown,
            self::MangaManga,
            self::MangaManhwa,
            self::MangaManhua,
            self::MangaLightNovel,
            self::MangaNovel,
            self::MangaOneShot,
            self::MangaDoujinshi,
            self::MangaOEL,
            self::GameFullGame,
            self::GameSeason,
            self::GameEpisode,
            self::GameDLC,
            self::GameMOD,
            self::LiveActionUnknown,
            self::LiveActionTV,
            self::LiveActionMovie,
            self::LiveActionTVSpecial,
            self::LiveActionWebSeries,
        ];
    }

    /**
     * The type as the search engine stores it.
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
