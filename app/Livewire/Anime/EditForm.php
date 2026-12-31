<?php

namespace App\Livewire\Anime;

use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Anime;
use App\Models\Season;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'season_count', 'episode_count', 'duration', 'is_nsfw', 'copyright', 'genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'publishers', 'developers', 'audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages', 'franchises'],
        'schedule' => ['started_at', 'ended_at', 'air_time', 'air_day', 'air_season'],
        'links' => ['slug', 'video_url', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'filler_id', 'imdb_id', 'kitsu_id', 'livechart_id', 'notify_id', 'syoboi_id', 'trakt_id', 'tvdb_id'],
        'seasons' => [],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
        'songs' => ['songs'],
        'videos' => ['videos'],
        'watch' => ['watch_links'],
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
    const array ROW_FIELDS = ['relations', 'cast', 'staff', 'songs', 'videos', 'watch_links'];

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
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'publishers', 'developers', 'audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages', 'franchises'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'companies' => ['studios', 'producers', 'licensors', 'publishers', 'developers'],
        'languages' => ['audio_languages', 'subtitle_languages', 'interface_languages', 'text_languages'],
        'franchise' => ['franchises'],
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
        ] + ($this->entry->exists ? [
            'seasons' => __('Seasons'),
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
            'songs' => __('Songs'),
            'videos' => __('Videos'),
            'watch' => __('Where to Watch'),
            'images' => __('Images'),
        ] : []);
    }

    /**
     * The placeholder of the input that adds to each list.
     *
     * @return array
     */
    protected function listPlaceholders(): array
    {
        return [
            'genres' => __('Another genre'),
            'themes' => __('Another theme'),
            'tags' => __('Another tag'),
            'studios' => __('Another studio'),
            'producers' => __('Another producer'),
            'licensors' => __('Another licensor'),
            'publishers' => __('Another publisher'),
            'developers' => __('Another developer'),
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
            'interface_languages' => __('Another language'),
            'text_languages' => __('Another language'),
            'franchises' => __('Another franchise'),
        ];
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
            'media_type_id' => collect(TitleType::names('anime'))->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'source_id' => collect(Source::names())->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'status_id' => Status::names('anime'),
            'tv_rating_id' => $this->tvRatingOptions(),
            'country_id' => Country::names(),
            'air_day' => DayOfWeek::asSelectArray(),
            'air_season' => SeasonOfYear::asSelectArray(),
        ];
    }

    /**
     * The address the slug follows.
     *
     * @return string
     */
    #[Computed]
    public function slugPrefix(): string
    {
        return str(route('anime.index'))->after('://') . '/';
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
        return view('livewire.edit.media-form', [
            'entry' => $this->entry,
        ]);
    }
}
