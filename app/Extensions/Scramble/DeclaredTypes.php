<?php

namespace App\Extensions\Scramble;

use App\Http\Controllers\API\v1\LibraryController;
use App\Http\Controllers\API\v1\SearchController;
use App\Http\Controllers\API\v1\StickerController;
use App\Http\Resources\BrowseSeasonResource;
use App\Http\Resources\ScheduleResource;
use App\Http\Resources\WeeklyDigestSectionResource;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\ExploreCategory;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Minigames\Kotodama\UserStats;
use App\Models\Minigames\Kotodama\Word;
use App\Models\RatingCategory;
use App\Models\RecapItem;
use App\Models\SongLyric;
use App\Models\Studio;
use App\Models\User;
use App\Models\UserLibrary;
use App\Notifications\NewEpisodes;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Laravel\Sanctum\NewAccessToken;
use Dedoc\Scramble\PhpDoc\PhpDocTypeHelper;
use Dedoc\Scramble\Support\PhpDoc;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

class DeclaredTypes
{
    /**
     * The shape of the array each array-backed resource wraps.
     *
     * @var array
     */
    public const RESOURCES = [
        BrowseSeasonResource::class => 'array{type: class-string, mediaType: App\Models\MediaType, models: Illuminate\Support\Collection}',
        ScheduleResource::class => 'array{type: class-string, date: string, models: Illuminate\Support\Collection}',
        WeeklyDigestSectionResource::class => 'array{kind: string, title: string|null, subtitle: string|null, position: int, momentum?: '
            . self::MOMENTUM
            . ', shows?: Illuminate\Support\Collection, episodes?: Illuminate\Support\Collection, games?: Illuminate\Support\Collection, people?: Illuminate\Support\Collection}',
    ];

    /**
     * The read type of each property Scramble can't infer.
     *
     * @var array
     */
    public const PROPERTIES = [
        Achievement::class => [
            'achieved_at' => 'Illuminate\Support\Carbon|null',
        ],
        Anime::class => [
            ...self::TRACKABLE,
            'chapter_count' => 'null',
            'edition_count' => 'null',
            'local_publication_day' => 'null',
            'publication_date' => 'null',
            'publication_season' => 'null',
            'publication_time' => 'null',
            'published_at' => 'null',
            'volume_count' => 'null',
        ],
        CarbonInterface::class => [
            'timestamp' => 'int',
        ],
        ExploreCategory::class => [
            'next_page_url' => 'string|null',
        ],
        Game::class => [
            ...self::TRACKABLE,
            'air_season' => 'null',
            'air_time' => 'null',
            'broadcast_date' => 'null',
            'chapter_count' => 'null',
            'ended_at' => 'null',
            'episode_count' => 'null',
            'local_air_day' => 'null',
            'publication_time' => 'null',
            'season_count' => 'null',
            'started_at' => 'null',
            'volume_count' => 'null',
        ],
        Manga::class => [
            ...self::TRACKABLE,
            'air_season' => 'null',
            'air_time' => 'null',
            'broadcast_date' => 'null',
            'edition_count' => 'null',
            'episode_count' => 'null',
            'local_air_day' => 'null',
            'published_at' => 'null',
            'season_count' => 'null',
        ],
        NewAccessToken::class => [
            'plainTextToken' => 'string',
        ],
        NewEpisodes::class => [
            'episodes' => 'list<array{episodeID: string, number: int}>',
        ],
        RatingCategory::class => [
            'user_review' => 'string|null',
        ],
        RecapItem::class => [
            'role' => 'App\Models\StaffRole|null',
        ],
        SongLyric::class => [
            'agents' => 'list<array{key: string, type: string}>|null',
        ],
        Studio::class => [
            'pivot' => 'App\Models\MediaStudio',
        ],
        UserLibrary::class => [
            'rating_description' => 'string|null',
        ],
        UserStats::class => [
            'guess_distribution' => 'array<string, int>|null',
        ],
    ];

    /**
     * The return type of each method Scramble can't infer.
     *
     * @var array
     */
    public const METHODS = [
        Builder::class => [
            ...self::SCOPE_MACROS,
            'sortViaRequest' => 'static',
        ],
        LibraryController::class => [
            'nextCursor' => 'array{updatedAt: string, id: string, syncedAt: int}|null',
            'trackableQuery' => 'Illuminate\Database\Eloquent\Builder<App\Models\Anime>|Illuminate\Database\Eloquent\Builder<App\Models\Manga>|Illuminate\Database\Eloquent\Builder<App\Models\Game>',
        ],
        Relation::class => self::SCOPE_MACROS,
        SearchController::class => [
            'libraryScopedSuggestions' => 'list<string>',
        ],
        StickerController::class => [
            'whatsAppManifest' => 'array{identifier?: string, name?: string, publisher?: string, publisher_email?: string, publisher_website?: string, privacy_policy_website?: string, license_agreement_website?: string, tray_image_file?: string, animated_sticker_pack?: bool, ios_app_store_link?: string, android_play_store_link?: string, stickers?: list<array{image_file?: string, emojis?: list<string>, accessibility_text?: string}>}',
        ],
        User::class => [
            'recoveryCodes' => 'list<string>',
        ],
        Word::class => [
            'getHints' => 'list<string>',
        ],
    ];

    /**
     * The browser format of each WebAuthn options class.
     *
     * @var array
     */
    public const WEBAUTHN_OPTIONS = [
        PublicKeyCredentialCreationOptions::class => 'array{challenge: string, timeout?: int, rp?: array{id?: string, name?: string, icon?: string}, user: array{id: string, name: string, displayName: string}, pubKeyCredParams: list<array{type: string, alg: int}>, authenticatorSelection?: array{authenticatorAttachment?: string, userVerification: string, residentKey?: string, requireResidentKey?: bool}, attestation?: string, excludeCredentials: list<'
            . self::CREDENTIAL_DESCRIPTOR
            . '>}',
        PublicKeyCredentialRequestOptions::class => 'array{challenge: string, timeout?: int, rpId?: string, allowCredentials: list<'
            . self::CREDENTIAL_DESCRIPTOR
            . '>, userVerification?: string}',
    ];

    /**
     * The builder macros that global scopes register.
     *
     * @var array
     */
    private const SCOPE_MACROS = [
        'withIgnoreList' => 'static',
        'withoutIgnoreList' => 'static',
        'withoutTvRatings' => 'static',
        'withTvRatings' => 'static',
    ];

    /**
     * The attributes a trackable model gains from library queries.
     *
     * @var array
     */
    private const TRACKABLE = [
        'isReminded' => 'bool|null',
        'pivot' => 'App\Models\UserLibrary|null',
    ];

    /**
     * The weekly digest's momentum statistics.
     *
     * @var string
     */
    private const MOMENTUM = 'array{episodesWatched: int, secondsWatched: int, finishedCount: int, lifetimeEpisodes: int, nextMilestone: int, episodesToMilestone: int, weekStreak: int, hasMomentum: bool}';

    /**
     * A WebAuthn credential in the browser format.
     *
     * @var string
     */
    private const CREDENTIAL_DESCRIPTOR = 'array{type: string, id: string, transports?: list<string>}';

    /**
     * The parsed types by their declaration.
     *
     * @var array
     */
    private static array $parsedTypes = [];

    /**
     * Get the declared type of the given member of a class map.
     *
     * @param array      $declarations
     * @param ObjectType $instance
     * @param string     $member
     *
     * @return Type|null
     */
    public static function forMember(array $declarations, ObjectType $instance, string $member): ?Type
    {
        foreach ($declarations as $class => $members) {
            if ($instance->isInstanceOf($class) && isset($members[$member])) {
                return $members[$member] === 'static' ? $instance : self::parse($members[$member]);
            }
        }

        return null;
    }

    /**
     * Parse the given PHPDoc type declaration.
     *
     * @param string $declaration
     *
     * @return Type
     */
    public static function parse(string $declaration): Type
    {
        return clone (self::$parsedTypes[$declaration] ??= PhpDocTypeHelper::toType(
            PhpDoc::parse('/** @var ' . $declaration . ' */')->getVarTagValues()[0]->type
        ));
    }
}
