<?php

namespace App\Livewire\Anime;

use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Anime;
use App\Models\Country;
use App\Models\MediaType;
use App\Models\Season;
use App\Models\Source;
use App\Models\Status;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'episode_count', 'duration', 'is_nsfw', 'genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages'],
        'schedule' => ['started_at', 'ended_at', 'air_day', 'air_time', 'air_season'],
        'links' => ['slug', 'video_url', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'filler_id', 'imdb_id', 'kitsu_id', 'livechart_id', 'notify_id', 'syoboi_id', 'trakt_id', 'tvdb_id'],
        'seasons' => [],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
        'songs' => ['songs'],
        'videos' => ['videos'],
        'images' => ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'],
    ];

    /**
     * The image collections edited on the form.
     *
     * @var string[]
     */
    const array IMAGE_COLLECTIONS = [MediaCollection::Poster, MediaCollection::Banner, MediaCollection::Logo];

    /**
     * The fields holding images and their order.
     *
     * @var string[]
     */
    const array IMAGE_FIELDS = ['media.poster', 'media.banner', 'media.logo', 'media.poster_order', 'media.banner_order', 'media.logo_order'];

    /**
     * The fields edited one row at a time.
     *
     * @var string[]
     */
    const array ROW_FIELDS = ['relations', 'cast', 'staff', 'songs', 'videos'];

    /**
     * The fields edited as a list of items.
     *
     * @var string[]
     */
    const array LIST_FIELDS = ['synonym_titles', 'external_urls'];

    /**
     * The fields edited as a list of related records.
     *
     * @var string[]
     */
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'audio_languages', 'subtitle_languages'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'studios' => ['studios', 'producers', 'licensors'],
        'languages' => ['audio_languages', 'subtitle_languages'],
    ];

    /**
     * The fields filled in from the first aired date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['air_season', 'air_day'];

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'mal_id' => 'myanimelist.net/anime/',
        'anidb_id' => 'anidb.net/anime/',
        'anilist_id' => 'anilist.co/anime/',
        'animeplanet_slug' => 'anime-planet.com/anime/',
        'anisearch_id' => 'anisearch.com/anime/',
        'filler_id' => 'animefillerlist.com/shows/',
        'imdb_id' => 'imdb.com/title/',
        'kitsu_id' => 'kitsu.io/anime/',
        'livechart_id' => 'livechart.me/anime/',
        'notify_id' => 'notify.moe/anime/',
        'syoboi_id' => 'cal.syoboi.jp/tid/',
        'trakt_id' => 'trakt.tv/shows/',
        'tvdb_id' => 'thetvdb.com/series/',
    ];

    /**
     * The names of websites links often point to.
     *
     * @var array
     */
    const array LINK_NAMES = [
        'anidb.net' => 'AniDB',
        'animenewsnetwork.com' => 'Anime News Network',
        'bsky.app' => 'Bluesky',
        'crunchyroll.com' => 'Crunchyroll',
        'facebook.com' => 'Facebook',
        'instagram.com' => 'Instagram',
        'myanimelist.net' => 'MyAnimeList',
        'netflix.com' => 'Netflix',
        'tiktok.com' => 'TikTok',
        'twitter.com' => 'X',
        'wikipedia.org' => 'Wikipedia',
        'x.com' => 'X',
        'youtube.com' => 'YouTube',
    ];

    /**
     * Prepare the component.
     *
     * @param Anime $anime
     *
     * @return void
     */
    public function mount(Anime $anime): void
    {
        $this->mountEntry($anime);
    }

    /**
     * The anime's seasons, each with a link to its own edit page.
     *
     * @return array
     */
    #[Computed]
    public function children(): array
    {
        $seasons = Season::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->withCount(['episodes' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('anime_id', '=', $this->entry->getKey())
            ->whereNull('deleted_at')
            ->orderBy('number')
            ->limit($this->childLimit + 1)
            ->get();

        return [
            'title' => __('Seasons'),
            'newURL' => route('anime.seasons.create', $this->entry),
            'newLabel' => __('Add Season'),
            'emptyText' => __('This anime has no seasons yet.'),
            'items' => $seasons->take($this->childLimit)->map(fn (Season $season) => [
                'key' => $season->id,
                'label' => $season->title,
                'detail' => __('Season :x · :y', ['x' => $season->number, 'y' => trans_choice('{0} No episodes|{1} 1 episode|[2,*] :count episodes', $season->episodes_count)]),
                'image' => EntryPresentation::firstImage($season, MediaCollection::Poster, 'anime_poster'),
                'isWide' => false,
                'editURL' => route('seasons.edit', $season),
            ])->all(),
            'hasMore' => $seasons->count() > $this->childLimit,
        ];
    }

    /**
     * The names of the sections.
     *
     * @return array
     */
    #[Computed]
    public function sectionNames(): array
    {
        return [
            'general' => __('General'),
            'schedule' => __('Schedule'),
            'links' => __('Links'),
            'services' => __('Other Services'),
            'seasons' => __('Seasons'),
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
            'songs' => __('Songs'),
            'videos' => __('Videos'),
            'images' => __('Images'),
        ];
    }

    /**
     * The example value of each field.
     *
     * @return array
     */
    #[Computed]
    public function placeholders(): array
    {
        $slug = Str::slug((string) $this->entry->original_title) ?: 'shingeki-no-kyojin';
        $placeholders = [
            'original_title' => __('Romanized, like :x', ['x' => 'Shingeki no Kyojin']),
            'episode_count' => '12',
            'duration' => '1440',
            'slug' => $slug,
            'video_url' => 'https://www.youtube.com/watch?v=',
            'animeplanet_slug' => $slug,
            'filler_id' => $slug,
            'imdb_id' => 'tt1234567',
            'notify_id' => 'Ab1Cd2Ef3',
            'genres' => __('Another genre'),
            'themes' => __('Another theme'),
            'tags' => __('Another tag'),
            'studios' => __('Another studio'),
            'producers' => __('Another producer'),
            'licensors' => __('Another licensor'),
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
        ];

        foreach (static::SECTIONS['services'] as $key) {
            if (in_array($key, $this->numericKeys, true)) {
                $placeholders[$key] = '12345';
            }
        }

        return $placeholders + $this->translationPlaceholders();
    }

    /**
     * The choices of each field picked from a list.
     *
     * @return array
     */
    #[Computed]
    public function options(): array
    {
        return [
            'media_type_id' => MediaType::where('type', '=', 'anime')->orderBy('name')->pluck('name', 'id')->all(),
            'source_id' => Source::orderBy('name')->pluck('name', 'id')->all(),
            'status_id' => Status::where('type', '=', 'anime')->orderBy('id')->pluck('name', 'id')->all(),
            'tv_rating_id' => $this->tvRatingOptions(),
            'country_id' => Country::orderBy('name')->pluck('name', 'code')->all(),
            'air_day' => DayOfWeek::asSelectArray(),
            'air_season' => SeasonOfYear::asSelectArray(),
        ];
    }

    /**
     * The address of the anime's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('anime.details', $this->entry->refresh());
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.anime.edit-form', [
            'anime' => $this->entry,
        ]);
    }
}
