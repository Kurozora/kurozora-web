<?php

namespace App\Support;

use App\Embeds\YouTubeEmbed;
use App\Enums\CastRole;
use App\Enums\ContributionRisk;
use App\Enums\GameMode;
use App\Enums\Language;
use App\Enums\MediaCollection;
use App\Enums\MediaRelationType;
use App\Enums\PlayerPerspective;
use App\Enums\SongType;
use App\Enums\StaffRole;
use App\Enums\VideoType;
use App\Models\Anime;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\MediaCast;
use App\Models\MediaFranchise;
use App\Models\MediaGameMode;
use App\Models\MediaGenre;
use App\Models\MediaLanguage;
use App\Models\MediaPlatform;
use App\Models\MediaPlayerPerspective;
use App\Models\MediaProvider;
use App\Models\MediaPublisher;
use App\Models\MediaRelation;
use App\Models\MediaSong;
use App\Models\MediaStaff;
use App\Models\MediaStudio;
use App\Models\MediaTag;
use App\Models\MediaTheme;
use App\Models\MediaTool;
use App\Models\Person;
use App\Models\Platform;
use App\Models\Provider;
use App\Models\Song;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\Tool;
use App\Models\Video;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class MediaContributionFields
{
    /**
     * The genres of a title.
     *
     * @return ContributionField
     */
    public static function genres(): ContributionField
    {
        // An NSFW genre hides the title from some accounts.
        return ContributionField::relation('genres', __('Genres'), ContributionRisk::Medium, Genre::class, MediaGenre::class, 'genre_id', 'model')
            ->riskUsing(fn (mixed $oldValue, mixed $newValue) => Genre::withoutGlobalScopes()->whereKey((array) ($newValue ?? $oldValue))->where('is_nsfw', '=', true)->exists()
                ? ContributionRisk::High
                : ContributionRisk::Medium)
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Genre::TABLE_NAME, 'id')->whereNull('deleted_at')]);
    }

    /**
     * The themes of a title.
     *
     * @return ContributionField
     */
    public static function themes(): ContributionField
    {
        // An NSFW theme hides the title from some accounts.
        return ContributionField::relation('themes', __('Themes'), ContributionRisk::Medium, Theme::class, MediaTheme::class, 'theme_id', 'model')
            ->riskUsing(fn (mixed $oldValue, mixed $newValue) => Theme::withoutGlobalScopes()->whereKey((array) ($newValue ?? $oldValue))->where('is_nsfw', '=', true)->exists()
                ? ContributionRisk::High
                : ContributionRisk::Medium)
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Theme::TABLE_NAME, 'id')->whereNull('deleted_at')]);
    }

    /**
     * The tags of a title.
     *
     * @return ContributionField
     */
    public static function tags(): ContributionField
    {
        // A new tag's name shows on the site as typed.
        return ContributionField::relation('tags', __('Tags'), ContributionRisk::Medium, Tag::class, MediaTag::class, 'tag_id', 'taggable')
            ->riskUsing(fn (mixed $oldValue, mixed $newValue) => array_any((array) $newValue, fn (mixed $entry) => is_string($entry))
                ? ContributionRisk::High
                : ContributionRisk::Medium)
            ->help(__('Pick a tag, or type a new one to create it.'))
            ->rules(['nullable', 'array', 'max:100'], [
                function (string $attribute, mixed $value, Closure $fail) {
                    if (is_int($value)) {
                        if (!Tag::whereKey($value)->exists()) {
                            $fail(__('This tag doesn’t exist anymore.'));
                        }
                    } else if (!is_string($value) || mb_strlen($value) > 50) {
                        $fail(__('A tag can be up to 50 characters long.'));
                    }
                },
            ]);
    }

    /**
     * The companies of a title in one role.
     *
     * @param string $key
     * @param string $name
     * @param string $roleFlag
     * @param string $help
     *
     * @return ContributionField
     */
    public static function studios(string $key, string $name, string $roleFlag, string $help): ContributionField
    {
        return ContributionField::relation($key, $name, ContributionRisk::Medium, Studio::class, MediaStudio::class, 'studio_id', 'model')
            ->pivotFlag($roleFlag, MediaStudio::ROLE_FLAGS)
            ->help($help)
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Studio::TABLE_NAME, 'id')->whereNull('deleted_at')]);
    }

    /**
     * The languages a title supports in one way.
     *
     * @param string $key
     * @param string $name
     * @param int    $supportType
     * @param string $help
     *
     * @return ContributionField
     */
    public static function languages(string $key, string $name, int $supportType, string $help): ContributionField
    {
        return ContributionField::relation($key, $name, ContributionRisk::Medium, Language::class, MediaLanguage::class, 'language_id', 'model')
            ->pivotWhere(['type' => $supportType])
            ->help($help)
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::in(Language::getValues())]);
    }

    /**
     * The anime, manga and games a title is related to.
     *
     * @return ContributionField
     */
    public static function relatedTitles(): ContributionField
    {
        [$withImages, $firstImage, $titleDetail] = EntryPresentation::callables();

        return ContributionField::rows('relations', __('Related Titles'), ContributionRisk::Medium, MediaRelation::class, 'model', ['relation_id', 'related_type', 'related_id'])
            ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage, $titleDetail) {
                $relationNames = MediaRelationType::names();
                $titles = [];

                foreach (collect($entries)->groupBy('related_type') as $type => $group) {
                    if (in_array($type, Anime::RELATED_TYPES, true)) {
                        $titles[$type] = $type::withoutGlobalScopes()
                            ->with(['translation', ...$withImages(MediaCollection::Poster)])
                            ->whereKey($group->pluck('related_id'))
                            ->get()
                            ->keyBy(fn (Model $title) => $title->getKey());
                    }
                }

                return array_map(function (array $entry) use ($titles, $relationNames, $firstImage, $titleDetail) {
                    $title = ($titles[$entry['related_type']] ?? collect())->get($entry['related_id']);

                    return [
                        'text' => __(':x: :y', [
                            'x' => $relationNames[$entry['relation_id']] ?? __('Related'),
                            'y' => $title?->title ?? __('Unknown title'),
                        ]),
                        'detail' => $title === null ? null : $titleDetail($title),
                        'images' => [$firstImage($title, MediaCollection::Poster, 'anime_poster')],
                    ];
                }, $entries);
            })
            ->rules(['nullable', 'array', 'max:100'], [
                'relation_id' => ['required', 'integer', Rule::in(MediaRelationType::getValues())],
                'related_type' => ['required', Rule::in(Anime::RELATED_TYPES)],
                'related_id' => ['required', 'integer', 'min:1'],
            ]);
    }

    /**
     * The people who worked on a title and their roles.
     *
     * @return ContributionField
     */
    public static function staff(): ContributionField
    {
        [$withImages, $firstImage] = EntryPresentation::callables();

        return ContributionField::rows('staff', __('Staff'), ContributionRisk::Medium, MediaStaff::class, 'model', ['person_id', 'staff_role_id'])
            ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                $roleNames = StaffRole::names();
                $people = Person::withoutGlobalScopes()
                    ->with($withImages(MediaCollection::Profile))
                    ->whereKey(array_column($entries, 'person_id'))
                    ->get(['id', 'first_name', 'last_name', 'family_name', 'given_name'])
                    ->keyBy('id');

                return array_map(function (array $entry) use ($people, $roleNames, $firstImage) {
                    $person = $people->get($entry['person_id']);

                    return [
                        'text' => __(':x: :y', [
                            'x' => $roleNames[$entry['staff_role_id']] ?? __('Staff'),
                            'y' => $person?->full_name ?: __('Unknown person'),
                        ]),
                        'detail' => trim($person?->family_name . $person?->given_name) ?: null,
                        'images' => [$firstImage($person, MediaCollection::Profile, 'person_poster')],
                    ];
                }, $entries);
            })
            ->rules(['nullable', 'array', 'max:500'], [
                'person_id' => ['required', 'integer', Rule::exists(Person::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'staff_role_id' => ['required', 'integer', Rule::in(StaffRole::getValues())],
            ]);
    }

    /**
     * The characters of a title and the people who voice them.
     *
     * @return ContributionField
     */
    public static function cast(): ContributionField
    {
        [$withImages, $firstImage] = EntryPresentation::callables();

        return ContributionField::rows('cast', __('Cast'), ContributionRisk::Medium, MediaCast::class, 'model', ['character_id', 'person_id', 'language_id', 'cast_role_id'])
            ->through(Casting::class, 'casting_id', ['character_id', 'person_id', 'language_id'])
            ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                $characters = Character::withoutGlobalScopes()
                    ->with(['translation', ...$withImages(MediaCollection::Profile)])
                    ->whereKey(array_column($entries, 'character_id'))
                    ->get()
                    ->keyBy('id');
                $people = Person::withoutGlobalScopes()
                    ->with($withImages(MediaCollection::Profile))
                    ->whereKey(array_filter(array_column($entries, 'person_id')))
                    ->get(['id', 'first_name', 'last_name'])
                    ->keyBy('id');
                $languageNames = Language::names();
                $roleNames = CastRole::names();

                return array_map(function (array $entry) use ($characters, $people, $languageNames, $roleNames, $firstImage) {
                    $character = $characters->get($entry['character_id']);
                    $person = $people->get($entry['person_id']);

                    return [
                        'text' => __(':character: :person (:language), :role', [
                            'character' => $character?->name ?: __('Unknown character'),
                            'person' => $person?->full_name ?: __('No voice actor'),
                            'language' => $languageNames[$entry['language_id']] ?? __('Unknown language'),
                            'role' => $roleNames[$entry['cast_role_id']] ?? __('Cast'),
                        ]),
                        'detail' => null,
                        'images' => [
                            $firstImage($character, MediaCollection::Profile, 'person_poster'),
                            $firstImage($person, MediaCollection::Profile, 'person_poster'),
                        ],
                    ];
                }, $entries);
            })
            ->rules(['nullable', 'array', 'max:200'], [
                'character_id' => ['required', 'integer', Rule::exists(Character::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'person_id' => ['nullable', 'integer', Rule::exists(Person::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'language_id' => ['nullable', 'integer', Rule::in(Language::getValues())],
                'cast_role_id' => ['required', 'integer', Rule::in(CastRole::getValues())],
            ]);
    }

    /**
     * The songs of a title.
     *
     * @return ContributionField
     */
    public static function songs(): ContributionField
    {
        [$withImages, $firstImage] = EntryPresentation::callables();

        return ContributionField::rows('songs', __('Songs'), ContributionRisk::Medium, MediaSong::class, 'model', ['song_id', 'type'], ['position', 'episodes'])
            ->describeRowsUsing(function (array $entries) use ($withImages, $firstImage) {
                $songs = Song::withoutGlobalScopes()
                    ->with(['translation', ...$withImages(MediaCollection::Artwork)])
                    ->whereKey(array_column($entries, 'song_id'))
                    ->get()
                    ->keyBy('id');

                return array_map(function (array $entry) use ($songs, $firstImage) {
                    $song = $songs->get($entry['song_id']);
                    $description = __(':type :position: :title', [
                        'type' => SongType::hasValue($entry['type']) ? SongType::getDescription($entry['type']) : __('Song'),
                        'position' => $entry['position'] ?? '',
                        'title' => $song?->title ?: __('Unknown song'),
                    ]);

                    return [
                        'text' => $entry['episodes'] === null ? $description : __(':x (Episodes :y)', ['x' => $description, 'y' => $entry['episodes']]),
                        'detail' => $song?->artist ?: null,
                        'images' => [$firstImage($song, MediaCollection::Artwork, 'music_album')],
                        'isSquare' => true,
                        'musicID' => $song?->am_id,
                    ];
                }, $entries);
            })
            ->rules(['nullable', 'array', 'max:100'], [
                'song_id' => ['required', 'integer', Rule::exists(Song::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'type' => ['required', 'integer', Rule::in(SongType::getValues())],
                'position' => ['nullable', 'integer', 'min:1', 'max:1000'],
                'episodes' => ['nullable', 'string', 'max:255'],
            ])
            ->help(implode("\n", [
                __('Type: when the song plays.'),
                __('Number: its order among songs of the same type, like Opening 1 or Opening 2. When in doubt, use 1.'),
                __('Episodes: where it plays, like 1-12, or 1-12, 14-24, or 14, 16, 19.'),
            ]));
    }

    /**
     * The franchises a title belongs to.
     *
     * @return ContributionField
     */
    public static function franchises(): ContributionField
    {
        return ContributionField::relation('franchises', __('Franchises'), ContributionRisk::Medium, Franchise::class, MediaFranchise::class, 'franchise_id', 'model')
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Franchise::TABLE_NAME, 'id')->whereNull('deleted_at')]);
    }

    /**
     * The engines and other tools a game is made with.
     *
     * @return ContributionField
     */
    public static function tools(): ContributionField
    {
        return ContributionField::relation('tools', __('Engines'), ContributionRisk::Medium, Tool::class, MediaTool::class, 'tool_id', 'model')
            ->help(__('The engines and tools it’s made with.'))
            ->rules(['nullable', 'array', 'max:30'], ['integer', Rule::exists(Tool::TABLE_NAME, 'id')->whereNull('deleted_at')]);
    }

    /**
     * The platforms a game released on, by region.
     *
     * @return ContributionField
     */
    public static function platforms(): ContributionField
    {
        return ContributionField::rows('platforms', __('Platforms'), ContributionRisk::Medium, MediaPlatform::class, 'model', ['platform_id', 'region'], ['release_status', 'released_at'])
            ->describeRowsUsing(function (array $entries) {
                $platformNames = Platform::withoutGlobalScopes()
                    ->with('translation')
                    ->whereKey(array_column($entries, 'platform_id'))
                    ->get()
                    ->mapWithKeys(fn (Platform $platform) => [$platform->id => $platform->name ?: $platform->original_name]);

                return array_map(fn (array $entry) => [
                    'text' => $entry['region'] === null
                        ? ($platformNames[$entry['platform_id']] ?? __('Unknown platform'))
                        : __(':x (:y)', ['x' => $platformNames[$entry['platform_id']] ?? __('Unknown platform'), 'y' => $entry['region']]),
                    'detail' => $entry['released_at'] === null ? $entry['release_status'] : __(':x · :y', ['x' => $entry['released_at'], 'y' => $entry['release_status'] ?? __('Released')]),
                ], $entries);
            })
            ->rules(['nullable', 'array', 'max:200'], [
                'platform_id' => ['required', 'integer', Rule::exists(Platform::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'region' => ['nullable', 'string', 'max:255'],
                'release_status' => ['nullable', 'string', 'max:255'],
                'released_at' => ['nullable', 'date_format:Y-m-d'],
            ]);
    }

    /**
     * The ways a game can be played.
     *
     * @return ContributionField
     */
    public static function gameModes(): ContributionField
    {
        return ContributionField::rows('game_modes', __('Game Modes'), ContributionRisk::Medium, MediaGameMode::class, 'model', ['game_mode'])
            ->describeRowsUsing(fn (array $entries) => array_map(fn (array $entry) => GameMode::hasValue((int) $entry['game_mode']) ? GameMode::getDescription((int) $entry['game_mode']) : __('Unknown'), $entries))
            ->rules(['nullable', 'array', 'max:20'], [
                'game_mode' => ['required', 'integer', Rule::in(GameMode::getValues())],
            ]);
    }

    /**
     * The points of view a game is played from.
     *
     * @return ContributionField
     */
    public static function playerPerspectives(): ContributionField
    {
        return ContributionField::rows('player_perspectives', __('Player Perspectives'), ContributionRisk::Medium, MediaPlayerPerspective::class, 'model', ['player_perspective'])
            ->describeRowsUsing(fn (array $entries) => array_map(fn (array $entry) => PlayerPerspective::hasValue((int) $entry['player_perspective']) ? PlayerPerspective::getDescription((int) $entry['player_perspective']) : __('Unknown'), $entries))
            ->rules(['nullable', 'array', 'max:20'], [
                'player_perspective' => ['required', 'integer', Rule::in(PlayerPerspective::getValues())],
            ]);
    }

    /**
     * The companies that publish a title and the languages they publish it in.
     *
     * @return ContributionField
     */
    public static function publishers(): ContributionField
    {
        return ContributionField::rows('publications', __('Publishers'), ContributionRisk::Medium, MediaPublisher::class, 'model', ['studio_id', 'language_id'])
            ->describeRowsUsing(function (array $entries) {
                $studioNames = Studio::withoutGlobalScopes()
                    ->whereKey(array_column($entries, 'studio_id'))
                    ->pluck('name', 'id');
                $languageNames = Language::names();

                return array_map(fn (array $entry) => [
                    'text' => $studioNames[$entry['studio_id']] ?? __('Unknown'),
                    'detail' => $languageNames[$entry['language_id']] ?? __('Unknown language'),
                ], $entries);
            })
            ->help(__('The companies that publish it, one row for each language.'))
            ->rules(['nullable', 'array', 'max:100'], [
                'studio_id' => ['required', 'integer', Rule::exists(Studio::TABLE_NAME, 'id')->whereNull('deleted_at')],
                'language_id' => ['required', 'integer', Rule::in(Language::getValues())],
            ]);
    }

    /**
     * The pages a title can be watched on.
     *
     * @return ContributionField
     */
    public static function watchLinks(): ContributionField
    {
        return ContributionField::rows('watch_links', __('Where to Watch'), ContributionRisk::High, MediaProvider::class, 'model', ['provider_id', 'url'], ['countries'])
            ->normalizeUsing(function (array $row) {
                $countryCodes = MediaProvider::countryCodes($row['countries'] ?? null);
                $row['countries'] = $countryCodes === null ? null : strtoupper(implode(', ', $countryCodes));

                return $row;
            })
            ->describeRowsUsing(function (array $entries) {
                $providerNames = Provider::withoutGlobalScopes()
                    ->whereKey(array_column($entries, 'provider_id'))
                    ->pluck('original_name', 'id');

                return array_map(fn (array $entry) => [
                    'text' => $entry['countries'] === null
                        ? ($providerNames[$entry['provider_id']] ?? __('Unknown'))
                        : __(':x (:y)', ['x' => $providerNames[$entry['provider_id']] ?? __('Unknown'), 'y' => $entry['countries']]),
                    'detail' => $entry['url'],
                ], $entries);
            })
            ->help(__('Link to the title’s own page on the service. List countries by their two-letter code, like US, NL, or leave them out if they aren’t known.'))
            ->rules(['nullable', 'array', 'max:50'], [
                'provider_id' => ['required', 'integer', Rule::exists(Provider::TABLE_NAME, 'id')->where('is_public', true)->whereNull('deleted_at')],
                'url' => ['required', 'url:https', 'max:255'],
                'countries' => ['nullable', 'string', 'regex:/^[A-Z]{2}(, [A-Z]{2})*$/'],
            ]);
    }

    /**
     * The trailers and other videos of a title.
     *
     * @return ContributionField
     */
    public static function videos(): ContributionField
    {
        return ContributionField::rows('videos', __('Videos'), ContributionRisk::High, Video::class, 'videoable', ['source', 'code'], ['type', 'language_id', 'is_sub', 'is_dub', 'order'])
            ->normalizeUsing(function (array $row) {
                if (array_key_exists('url', $row)) {
                    $row['source'] = YouTubeEmbed::class;
                    $row['code'] = YouTubeEmbed::videoID((string) $row['url']) ?? $row['url'];
                }

                return $row;
            })
            ->describeRowsUsing(function (array $entries) {
                $languageNames = Language::names();

                return array_map(fn (array $entry) => __(':type: :link (:language)', [
                    'type' => VideoType::hasValue($entry['type']) ? VideoType::getDescription($entry['type']) : __('Video'),
                    'link' => $entry['source'] === YouTubeEmbed::class ? 'youtube.com/watch?v=' . $entry['code'] : $entry['code'],
                    'language' => $languageNames[$entry['language_id']] ?? __('Unknown language'),
                ]), $entries);
            })
            ->help(__('Paste the YouTube link of an official trailer, teaser, PV or commercial.'))
            ->rules(['nullable', 'array', 'max:20'], [
                'source' => ['required', Rule::in([YouTubeEmbed::class])],
                'code' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{11}$/'],
                'type' => ['required', 'integer', Rule::in(VideoType::officialValues())],
                'language_id' => ['nullable', 'integer', Rule::in(Language::getValues())],
                'is_sub' => ['nullable', 'boolean'],
                'is_dub' => ['nullable', 'boolean'],
                'order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            ]);
    }
}
