<?php

namespace App\Livewire\LiveAction;

use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Models\LiveAction;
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
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'season_count', 'episode_count', 'duration', 'is_nsfw', 'copyright', 'genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'publishers', 'audio_languages', 'subtitle_languages', 'franchises'],
        'schedule' => ['started_at', 'ended_at', 'air_time', 'air_day', 'air_season'],
        'links' => ['slug', 'video_url', 'website_urls'],
        'services' => ['imdb_id', 'tmdb_movie_id', 'tmdb_tv_id', 'wikidata_id'],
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
    const array LIST_FIELDS = ['synonym_titles', 'website_urls'];

    /**
     * The fields edited as a list of related records.
     *
     * @var string[]
     */
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'studios', 'producers', 'licensors', 'publishers', 'audio_languages', 'subtitle_languages', 'franchises'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'companies' => ['studios', 'producers', 'licensors', 'publishers'],
        'languages' => ['audio_languages', 'subtitle_languages'],
        'franchise' => ['franchises'],
    ];

    /**
     * The fields filled in from the first aired date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['air_season', 'air_day'];

    /**
     * The list of links edited in the Links section.
     *
     * @var string
     */
    const string LINKS_FIELD = 'website_urls';

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'imdb_id' => 'imdb.com/title/',
        'tmdb_movie_id' => 'themoviedb.org/movie/',
        'tmdb_tv_id' => 'themoviedb.org/tv/',
        'wikidata_id' => 'wikidata.org/wiki/',
    ];

    /**
     * The names of websites links often point to.
     *
     * @var array
     */
    const array LINK_NAMES = AnimeEditForm::LINK_NAMES;

    /**
     * Prepare the component.
     *
     * @param LiveAction $liveAction
     *
     * @return void
     */
    public function mount(LiveAction $liveAction): void
    {
        $this->mountEntry($liveAction);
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
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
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
            'media_type_id' => collect(TitleType::names('live-action'))->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'source_id' => collect(Source::names())->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'status_id' => Status::names('live-action'),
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
        return str(route('live-action.index'))->after('://') . '/';
    }

    /**
     * The address of the title's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('live-action.details', $this->entry->refresh());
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
