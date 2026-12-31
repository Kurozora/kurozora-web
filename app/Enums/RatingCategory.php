<?php declare(strict_types=1);

namespace App\Enums;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use BenSampo\Enum\Enum;
use BenSampo\Enum\Exceptions\InvalidEnumMemberException;
use Illuminate\Support\Collection;

/**
 * @method static RatingCategory AnimeStory()
 * @method static RatingCategory AnimeCharacters()
 * @method static RatingCategory AnimeWorldBuilding()
 * @method static RatingCategory AnimePacing()
 * @method static RatingCategory AnimeDirection()
 * @method static RatingCategory AnimeEmotionalImpact()
 * @method static RatingCategory AnimeVisuals()
 * @method static RatingCategory AnimeSound()
 * @method static RatingCategory AnimeEnjoyment()
 * @method static RatingCategory MangaStory()
 * @method static RatingCategory MangaCharacters()
 * @method static RatingCategory MangaWorldBuilding()
 * @method static RatingCategory MangaPacing()
 * @method static RatingCategory MangaEmotionalImpact()
 * @method static RatingCategory MangaVisuals()
 * @method static RatingCategory MangaEnjoyment()
 * @method static RatingCategory GameStory()
 * @method static RatingCategory GameCharacters()
 * @method static RatingCategory GameGameplay()
 * @method static RatingCategory GameWorldBuilding()
 * @method static RatingCategory GameVisuals()
 * @method static RatingCategory GameSound()
 * @method static RatingCategory GameReplayability()
 * @method static RatingCategory GameEnjoyment()
 * @method static RatingCategory LiveActionStory()
 * @method static RatingCategory LiveActionCharacters()
 * @method static RatingCategory LiveActionWorldBuilding()
 * @method static RatingCategory LiveActionPacing()
 * @method static RatingCategory LiveActionDirection()
 * @method static RatingCategory LiveActionEmotionalImpact()
 * @method static RatingCategory LiveActionActing()
 * @method static RatingCategory LiveActionVisuals()
 * @method static RatingCategory LiveActionSound()
 * @method static RatingCategory LiveActionEnjoyment()
 */
final class RatingCategory extends Enum
{
    const int AnimeStory = 1;
    const int AnimeCharacters = 2;
    const int AnimeWorldBuilding = 3;
    const int AnimePacing = 4;
    const int AnimeDirection = 5;
    const int AnimeEmotionalImpact = 6;
    const int AnimeVisuals = 7;
    const int AnimeSound = 8;
    const int AnimeEnjoyment = 9;
    const int MangaStory = 10;
    const int MangaCharacters = 11;
    const int MangaWorldBuilding = 12;
    const int MangaPacing = 13;
    const int MangaEmotionalImpact = 14;
    const int MangaVisuals = 15;
    const int MangaEnjoyment = 16;
    const int GameStory = 17;
    const int GameCharacters = 18;
    const int GameGameplay = 19;
    const int GameWorldBuilding = 20;
    const int GameVisuals = 21;
    const int GameSound = 22;
    const int GameReplayability = 23;
    const int GameEnjoyment = 24;
    const int LiveActionStory = 25;
    const int LiveActionCharacters = 26;
    const int LiveActionWorldBuilding = 27;
    const int LiveActionPacing = 28;
    const int LiveActionDirection = 29;
    const int LiveActionEmotionalImpact = 30;
    const int LiveActionActing = 31;
    const int LiveActionVisuals = 32;
    const int LiveActionSound = 33;
    const int LiveActionEnjoyment = 34;

    /**
     * The kind of title, slug, name, description, weight and position of every enum member.
     *
     * @var array
     */
    protected static array $details = [
        self::AnimeStory => ['model_type' => Anime::class, 'slug' => 'story', 'name' => 'Story', 'description' => 'The quality of the narrative, plot, and storytelling.', 'weight' => 1.5, 'display_order' => 1],
        self::AnimeCharacters => ['model_type' => Anime::class, 'slug' => 'characters', 'name' => 'Characters', 'description' => 'The depth, development, and relatability of characters.', 'weight' => 1.5, 'display_order' => 2],
        self::AnimeWorldBuilding => ['model_type' => Anime::class, 'slug' => 'world_building', 'name' => 'World', 'description' => 'The depth and consistency of the fictional world.', 'weight' => 1.0, 'display_order' => 3],
        self::AnimePacing => ['model_type' => Anime::class, 'slug' => 'pacing', 'name' => 'Pacing', 'description' => 'The flow and rhythm of the narrative.', 'weight' => 1.0, 'display_order' => 4],
        self::AnimeDirection => ['model_type' => Anime::class, 'slug' => 'direction', 'name' => 'Direction', 'description' => 'The quality of directing and scene composition.', 'weight' => 1.0, 'display_order' => 5],
        self::AnimeEmotionalImpact => ['model_type' => Anime::class, 'slug' => 'emotional_impact', 'name' => 'Emotional', 'description' => 'How effectively it evokes emotions.', 'weight' => 1.0, 'display_order' => 6],
        self::AnimeVisuals => ['model_type' => Anime::class, 'slug' => 'visuals', 'name' => 'Visuals', 'description' => 'The quality of the animation and art in general.', 'weight' => 1.0, 'display_order' => 7],
        self::AnimeSound => ['model_type' => Anime::class, 'slug' => 'sound', 'name' => 'Sound', 'description' => 'Music, sound effects, and voice acting quality.', 'weight' => 1.0, 'display_order' => 8],
        self::AnimeEnjoyment => ['model_type' => Anime::class, 'slug' => 'enjoyment', 'name' => 'Enjoyment', 'description' => 'Your personal enjoyment and entertainment value.', 'weight' => 1.0, 'display_order' => 9],
        self::MangaStory => ['model_type' => Manga::class, 'slug' => 'story', 'name' => 'Story', 'description' => 'The quality of the narrative, plot, and storytelling.', 'weight' => 1.5, 'display_order' => 1],
        self::MangaCharacters => ['model_type' => Manga::class, 'slug' => 'characters', 'name' => 'Characters', 'description' => 'The depth, development, and relatability of characters.', 'weight' => 1.5, 'display_order' => 2],
        self::MangaWorldBuilding => ['model_type' => Manga::class, 'slug' => 'world_building', 'name' => 'World', 'description' => 'The depth and consistency of the fictional world.', 'weight' => 1.0, 'display_order' => 3],
        self::MangaPacing => ['model_type' => Manga::class, 'slug' => 'pacing', 'name' => 'Pacing', 'description' => 'The flow and rhythm of the narrative.', 'weight' => 1.0, 'display_order' => 4],
        self::MangaEmotionalImpact => ['model_type' => Manga::class, 'slug' => 'emotional_impact', 'name' => 'Emotional', 'description' => 'How effectively it evokes emotions.', 'weight' => 1.0, 'display_order' => 5],
        self::MangaVisuals => ['model_type' => Manga::class, 'slug' => 'visuals', 'name' => 'Visuals', 'description' => 'The quality of the art and paneling in general.', 'weight' => 1.0, 'display_order' => 6],
        self::MangaEnjoyment => ['model_type' => Manga::class, 'slug' => 'enjoyment', 'name' => 'Enjoyment', 'description' => 'Your personal enjoyment and entertainment value.', 'weight' => 1.0, 'display_order' => 7],
        self::GameStory => ['model_type' => Game::class, 'slug' => 'story', 'name' => 'Story', 'description' => 'The quality of the narrative, plot, and storytelling.', 'weight' => 1.5, 'display_order' => 1],
        self::GameCharacters => ['model_type' => Game::class, 'slug' => 'characters', 'name' => 'Characters', 'description' => 'The depth, development, and relatability of characters.', 'weight' => 1.5, 'display_order' => 2],
        self::GameGameplay => ['model_type' => Game::class, 'slug' => 'gameplay', 'name' => 'Gameplay', 'description' => 'The mechanics and interactive experience.', 'weight' => 1.5, 'display_order' => 3],
        self::GameWorldBuilding => ['model_type' => Game::class, 'slug' => 'world_building', 'name' => 'World', 'description' => 'The depth and consistency of the fictional world.', 'weight' => 1.0, 'display_order' => 4],
        self::GameVisuals => ['model_type' => Game::class, 'slug' => 'visuals', 'name' => 'Visuals', 'description' => 'The quality of the graphics and art in general.', 'weight' => 1.0, 'display_order' => 5],
        self::GameSound => ['model_type' => Game::class, 'slug' => 'sound', 'name' => 'Sound', 'description' => 'Music, sound effects, and voice acting quality.', 'weight' => 1.0, 'display_order' => 6],
        self::GameReplayability => ['model_type' => Game::class, 'slug' => 'replayability', 'name' => 'Replayability', 'description' => 'The value of replaying the game.', 'weight' => 0.75, 'display_order' => 7],
        self::GameEnjoyment => ['model_type' => Game::class, 'slug' => 'enjoyment', 'name' => 'Enjoyment', 'description' => 'Your personal enjoyment and entertainment value.', 'weight' => 1.0, 'display_order' => 8],
        self::LiveActionStory => ['model_type' => LiveAction::class, 'slug' => 'story', 'name' => 'Story', 'description' => 'The quality of the narrative, plot, and storytelling.', 'weight' => 1.5, 'display_order' => 1],
        self::LiveActionCharacters => ['model_type' => LiveAction::class, 'slug' => 'characters', 'name' => 'Characters', 'description' => 'The depth, development, and relatability of characters.', 'weight' => 1.5, 'display_order' => 2],
        self::LiveActionWorldBuilding => ['model_type' => LiveAction::class, 'slug' => 'world_building', 'name' => 'World', 'description' => 'The depth and consistency of the fictional world.', 'weight' => 1.0, 'display_order' => 3],
        self::LiveActionPacing => ['model_type' => LiveAction::class, 'slug' => 'pacing', 'name' => 'Pacing', 'description' => 'The flow and rhythm of the narrative.', 'weight' => 1.0, 'display_order' => 4],
        self::LiveActionDirection => ['model_type' => LiveAction::class, 'slug' => 'direction', 'name' => 'Direction', 'description' => 'The quality of directing and scene composition.', 'weight' => 1.0, 'display_order' => 5],
        self::LiveActionEmotionalImpact => ['model_type' => LiveAction::class, 'slug' => 'emotional_impact', 'name' => 'Emotional', 'description' => 'How effectively it evokes emotions.', 'weight' => 1.0, 'display_order' => 6],
        self::LiveActionActing => ['model_type' => LiveAction::class, 'slug' => 'acting', 'name' => 'Acting', 'description' => 'How well the cast brings the characters to life.', 'weight' => 1.0, 'display_order' => 7],
        self::LiveActionVisuals => ['model_type' => LiveAction::class, 'slug' => 'visuals', 'name' => 'Visuals', 'description' => 'The quality of the sets, costumes, and effects.', 'weight' => 1.0, 'display_order' => 8],
        self::LiveActionSound => ['model_type' => LiveAction::class, 'slug' => 'sound', 'name' => 'Sound', 'description' => 'The quality of the music and sound effects.', 'weight' => 1.0, 'display_order' => 9],
        self::LiveActionEnjoyment => ['model_type' => LiveAction::class, 'slug' => 'enjoyment', 'name' => 'Enjoyment', 'description' => 'Your personal enjoyment and entertainment value.', 'weight' => 1.0, 'display_order' => 10],
    ];

    /**
     * The display name of one of the enum members.
     *
     * @var string
     */
    public string $name;

    /**
     * The slug of one of the enum members.
     *
     * @var string
     */
    public string $slug;

    /**
     * The share of the overall rating one of the enum members carries.
     *
     * @var float
     */
    public float $weight;

    /**
     * The position of one of the enum members among its kind.
     *
     * @var int
     */
    public int $displayOrder;

    /**
     * The model type one of the enum members rates.
     *
     * @var string
     */
    public string $modelType;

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

        $this->name = RatingCategory::getName($enumValue);
        $this->slug = self::$details[$enumValue]['slug'];
        $this->weight = self::$details[$enumValue]['weight'];
        $this->displayOrder = self::$details[$enumValue]['display_order'];
        $this->modelType = self::$details[$enumValue]['model_type'];
    }

    /**
     * Get the display name for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getName(mixed $value): string
    {
        return self::$details[$value]['name'];
    }

    /**
     * Get the description for an enum value.
     *
     * @param mixed $value
     * @return string
     */
    public static function getDescription(mixed $value): string
    {
        return isset(self::$details[$value])
            ? __(self::$details[$value]['description'])
            : parent::getDescription($value);
    }

    /**
     * The enum members that rate the given model type, in display order.
     *
     * @param string $modelType
     * @return Collection
     */
    public static function forModelType(string $modelType): Collection
    {
        return collect(self::$details)
            ->filter(fn (array $details) => $details['model_type'] === $modelType)
            ->sortBy('display_order')
            ->keys()
            ->map(fn (int $value) => RatingCategory::fromValue($value))
            ->values();
    }
}
