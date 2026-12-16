<?php

namespace App\Livewire\Manga;

use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\StudioType;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Country;
use App\Models\Manga;
use App\Models\MediaType;
use App\Models\Source;
use App\Models\Status;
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
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'volume_count', 'chapter_count', 'page_count', 'duration', 'is_nsfw', 'copyright', 'genres', 'themes', 'tags', 'publishers', 'languages'],
        'schedule' => ['started_at', 'ended_at', 'publication_time', 'publication_day', 'publication_season'],
        'links' => ['slug', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'kitsu_id'],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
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
    const array ROW_FIELDS = ['relations', 'cast', 'staff'];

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
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'publishers', 'languages'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'publishing' => ['publishers', 'languages'],
    ];

    /**
     * The season and day fields filled in from the first published date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['publication_season', 'publication_day'];

    /**
     * The kind of studios the studio lists hold.
     *
     * @var int
     */
    const int STUDIO_TYPE = StudioType::Manga;

    /**
     * The address each ID on another service follows in a link.
     *
     * @var array
     */
    const array SERVICE_LINKS = [
        'mal_id' => 'myanimelist.net/manga/',
        'anilist_id' => 'anilist.co/manga/',
        'animeplanet_slug' => 'anime-planet.com/manga/',
        'anisearch_id' => 'anisearch.com/manga/',
        'kitsu_id' => 'kitsu.io/manga/',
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
     * @param Manga $manga
     *
     * @return void
     */
    public function mount(Manga $manga): void
    {
        $this->mountEntry($manga);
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
            'schedule' => __('Publication'),
            'links' => __('Links'),
            'services' => __('Other Services'),
        ] + ($this->entry->exists ? [
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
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
            'publishers' => __('Another publisher'),
            'languages' => __('Another language'),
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
            'media_type_id' => MediaType::where('type', '=', 'manga')->orderBy('name')->pluck('name', 'id')->all(),
            'source_id' => Source::orderBy('name')->pluck('name', 'id')->all(),
            'status_id' => Status::where('type', '=', 'manga')->orderBy('id')->pluck('name', 'id')->all(),
            'tv_rating_id' => $this->tvRatingOptions(),
            'country_id' => Country::orderBy('name')->pluck('name', 'code')->all(),
            'publication_day' => DayOfWeek::asSelectArray(),
            'publication_season' => SeasonOfYear::asSelectArray(),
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
        return str(route('manga.index'))->after('://') . '/';
    }

    /**
     * The address of the manga's page once the changes are submitted.
     *
     * @return string
     */
    protected function detailsURL(): string
    {
        return route('manga.details', $this->entry->refresh());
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
