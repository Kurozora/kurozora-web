<?php

namespace App\Livewire\Manga;

use App\Enums\Country;
use App\Enums\DayOfWeek;
use App\Enums\MediaCollection;
use App\Enums\SeasonOfYear;
use App\Enums\Source;
use App\Enums\Status;
use App\Enums\TitleType;
use App\Livewire\Anime\EditForm as AnimeEditForm;
use App\Livewire\Edit\EntryEditForm;
use App\Models\Chapter;
use App\Models\Manga;
use App\Models\Volume;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;

class EditForm extends EntryEditForm
{
    /**
     * The column fields in each section of the form.
     *
     * @var array
     */
    const array SECTIONS = [
        'general' => ['original_title', 'synonym_titles', 'media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id', 'volume_count', 'chapter_count', 'page_count', 'duration', 'is_nsfw', 'copyright', 'genres', 'themes', 'tags', 'serializers', 'studios', 'producers', 'licensors', 'developers', 'languages', 'audio_languages', 'subtitle_languages', 'interface_languages', 'franchises'],
        'schedule' => ['started_at', 'ended_at', 'publication_time', 'publication_day', 'publication_season'],
        'links' => ['slug', 'external_urls'],
        'services' => ['mal_id', 'anidb_id', 'anilist_id', 'animeplanet_id', 'animeplanet_slug', 'anisearch_id', 'kitsu_id'],
        'publishers' => ['publications'],
        'volumes' => [],
        'related' => ['relations'],
        'people' => ['cast', 'staff'],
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
    const array ROW_FIELDS = ['publications', 'relations', 'cast', 'staff', 'videos'];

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
    const array RELATION_FIELDS = ['genres', 'themes', 'tags', 'serializers', 'studios', 'producers', 'licensors', 'developers', 'languages', 'audio_languages', 'subtitle_languages', 'interface_languages', 'franchises'];

    /**
     * The relation lists in each card of the General section.
     *
     * @var array
     */
    const array RELATION_CARDS = [
        'genres' => ['genres', 'themes', 'tags'],
        'companies' => ['serializers', 'studios', 'producers', 'licensors', 'developers'],
        'languages' => ['languages', 'audio_languages', 'subtitle_languages', 'interface_languages'],
        'franchise' => ['franchises'],
    ];

    /**
     * The season and day fields filled in from the first published date.
     *
     * @var string[]
     */
    const array DATE_DERIVED_FIELDS = ['publication_season', 'publication_day'];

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
     * The manga's volumes, then its chapters not yet in a volume, each with a link to its own edit page.
     *
     * @return array
     */
    #[Computed]
    public function children(): array
    {
        $volumes = Volume::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->withCount(['chapters' => fn ($query) => $query->withoutGlobalScopes()->whereNull('deleted_at')])
            ->where('manga_id', '=', $this->entry->getKey())
            ->whereNull('deleted_at')
            ->orderBy('sort_index')
            ->limit($this->childLimit + 1)
            ->get();
        $chapters = $volumes->count() > $this->childLimit ? new EloquentCollection : Chapter::withoutGlobalScopes()
            ->with('translation')
            ->where('manga_id', '=', $this->entry->getKey())
            ->withoutLiveVolume()
            ->whereNull('deleted_at')
            ->orderBy('sort_index')
            ->limit($this->childLimit - $volumes->count() + 1)
            ->get();

        $items = $volumes->take($this->childLimit)->map(fn (Volume $volume) => [
            'key' => 'volume-' . $volume->id,
            'label' => $volume->display_title,
            'detail' => __(':x · :y', ['x' => $volume->label, 'y' => trans_choice('{0} No chapters|{1} 1 chapter|[2,*] :count chapters', $volume->chapters_count)]),
            'image' => EntryPresentation::firstImage($volume, MediaCollection::Poster, 'anime_poster'),
            'isWide' => false,
            'editURL' => route('volumes.edit', $volume),
        ])->concat($chapters->take($this->childLimit - $volumes->count())->map(fn (Chapter $chapter) => [
            'key' => 'chapter-' . $chapter->id,
            'label' => $chapter->display_title,
            'detail' => filled($chapter->title) ? __(':x · Not yet in a volume', ['x' => $chapter->label]) : __('Not yet in a volume'),
            'image' => null,
            'isWide' => false,
            'editURL' => route('chapters.edit', $chapter),
        ]));

        return [
            'title' => __('Volumes & Chapters'),
            'newURL' => route('manga.volumes.create', $this->entry),
            'newLabel' => __('Add Volume'),
            'links' => [route('manga.chapters.create', $this->entry) => __('Add Chapter')],
            'emptyText' => __('This manga has no volumes or chapters yet.'),
            'items' => $items->all(),
            'hasMore' => $volumes->count() + $chapters->count() > $this->childLimit,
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
            'schedule' => __('Publication'),
            'links' => __('Links'),
            'services' => __('Other Services'),
        ] + ($this->entry->exists ? [
            'publishers' => __('Publishers'),
            'volumes' => __('Volumes & Chapters'),
            'related' => __('Related Titles'),
            'people' => __('Cast & Staff'),
            'videos' => __('Videos'),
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
            'serializers' => __('Another magazine or platform'),
            'studios' => __('Another studio'),
            'producers' => __('Another producer'),
            'licensors' => __('Another licensor'),
            'developers' => __('Another developer'),
            'languages' => __('Another language'),
            'audio_languages' => __('Another language'),
            'subtitle_languages' => __('Another language'),
            'interface_languages' => __('Another language'),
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
            'media_type_id' => collect(TitleType::names('manga'))->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'source_id' => collect(Source::names())->sort(SORT_FLAG_CASE | SORT_STRING)->all(),
            'status_id' => Status::names('manga'),
            'tv_rating_id' => $this->tvRatingOptions(),
            'country_id' => Country::names(),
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
        return $this->entry->refresh()->schemaUrl();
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
