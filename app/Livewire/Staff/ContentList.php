<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Livewire\Staff\Content\ExploreCategoryForm;
use App\Models\Achievement;
use App\Models\Anime;
use App\Models\Character;
use App\Models\Song;
use App\Models\AppStoreEvent;
use App\Models\AppTheme;
use App\Models\Editorial;
use App\Models\ExploreCategory;
use App\Models\ExploreCategoryItem;
use App\Models\Game;
use App\Models\Manga;
use App\Models\Minigames\Kotodama\DailyPuzzle;
use App\Models\Minigames\Kotodama\Word;
use App\Models\StaffAction;
use App\Models\StoreProduct;
use App\Support\EntryPresentation;
use App\Support\StaffSubjectSearch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Pagination\Paginator as SimplePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ContentList extends Component
{
    use WithPagination;

    /**
     * The kinds of app content and their models.
     *
     * @var array
     */
    const array KINDS = [
        'explore-categories' => ExploreCategory::class,
        'editorials' => Editorial::class,
        'achievements' => Achievement::class,
        'app-themes' => AppTheme::class,
        'kotodama-words' => Word::class,
        'kotodama-puzzles' => DailyPuzzle::class,
        'store-products' => StoreProduct::class,
        'app-store-events' => AppStoreEvent::class,
    ];

    /**
     * The titles whose posters editorials and events show.
     *
     * @var string[]
     */
    const array TITLE_KINDS = [Anime::class, Manga::class, Game::class];

    /**
     * The subjects whose names live in translations.
     *
     * @var string[]
     */
    const array TRANSLATED_SUBJECTS = [Anime::class, Manga::class, Game::class, Character::class, Song::class];

    /**
     * The most records a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The kind of content listed.
     *
     * @var string $kind
     */
    #[Locked]
    public string $kind;

    /**
     * The search.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * Prepare the component.
     *
     * @param string $kind
     *
     * @return void
     */
    public function mount(string $kind): void
    {
        abort_unless(array_key_exists($kind, self::KINDS), 404);
        abort_unless(auth()->user()?->can(self::gateOf($kind)), 403);

        $this->kind = $kind;
    }

    /**
     * The gate someone needs to manage content of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function gateOf(string $kind): string
    {
        return match ($kind) {
            'editorials' => 'edit-catalog',
            'store-products', 'app-store-events' => 'manage-store',
            default => 'administer',
        };
    }

    /**
     * The title of the list of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function titleOf(string $kind): string
    {
        return match ($kind) {
            'explore-categories' => __('Explore Categories'),
            'editorials' => __('Editorials'),
            'achievements' => __('Achievements'),
            'app-themes' => __('App Themes'),
            'kotodama-words' => __('Kotodama Words'),
            'kotodama-puzzles' => __('Kotodama Daily Puzzles'),
            'store-products' => __('Store Products'),
            default => __('App Store Events'),
        };
    }

    /**
     * The title of the page adding content of a kind.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function newTitleOf(string $kind): string
    {
        return match ($kind) {
            'explore-categories' => __('New Explore Category'),
            'editorials' => __('New Editorial'),
            'achievements' => __('New Achievement'),
            'app-themes' => __('New App Theme'),
            'kotodama-words' => __('New Kotodama Word'),
            'kotodama-puzzles' => __('New Kotodama Daily Puzzle'),
            'store-products' => __('New Store Product'),
            default => __('New App Store Event'),
        };
    }

    /**
     * Whether the list is in the order people see it and can be dragged.
     *
     * @return bool
     */
    #[Computed]
    public function isSortable(): bool
    {
        return $this->kind === 'explore-categories' && trim($this->search) === '';
    }

    /**
     * The names of the columns of the kind.
     *
     * @return array
     */
    #[Computed]
    public function columns(): array
    {
        return match ($this->kind) {
            'explore-categories' => ['type' => __('Type'), 'size' => __('Size'), 'entries' => __('Entries'), 'shown' => __('Shown'), 'global' => __('Genre Pages')],
            'editorials' => ['kind' => __('Kind'), 'byline' => __('Byline'), 'published' => __('Published')],
            'achievements' => ['holders' => __('Holders'), 'unlockable' => __('Unlockable')],
            'app-themes' => ['version' => __('Version'), 'downloads' => __('Downloads'), 'blur' => __('Blur Style')],
            'kotodama-words' => ['difficulty' => __('Difficulty'), 'released' => __('Released'), 'nsfw' => __('NSFW'), 'active' => __('Active')],
            'kotodama-puzzles' => ['date' => __('Date'), 'word' => __('Word'), 'games' => __('Games')],
            'store-products' => ['type' => __('Type'), 'price' => __('Price'), 'duration' => __('Duration'), 'sale' => __('For Sale')],
            default => ['badge' => __('Badge'), 'state' => __('State'), 'publishes' => __('Publishes'), 'ends' => __('Ends')],
        };
    }

    /**
     * The widths of the columns wider than usual.
     *
     * @return array
     */
    #[Computed]
    public function widths(): array
    {
        return match ($this->kind) {
            'explore-categories' => ['type' => 'w-44'],
            'store-products' => ['type' => 'w-44'],
            'editorials' => ['byline' => 'w-40'],
            default => [],
        };
    }

    /**
     * Start from the first page when the search changes.
     *
     * @return void
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * The records matching the search.
     *
     * @return Paginator
     */
    #[Computed]
    public function records(): Paginator
    {
        $query = $this->withContext($this->query());

        if ($this->isSortable) {
            $records = $query->get();

            return new SimplePaginator($records, max(1, $records->count()));
        }

        return $query->simplePaginate(self::PER_PAGE);
    }

    /**
     * Move an explore category to a new position.
     *
     * @param string $key
     * @param int    $position
     *
     * @return void
     */
    public function sortRecords(string $key, int $position): void
    {
        abort_unless($this->isSortable && auth()->user()?->can(self::gateOf($this->kind)), 403);

        $orderedIDs = $this->query()->pluck('id')->map(fn (mixed $id) => (int) $id)->all();
        $movedID = (int) $key;
        $index = array_search($movedID, $orderedIDs, true);

        if ($index === false) {
            return;
        }

        $previousOrder = $orderedIDs;
        array_splice($orderedIDs, $index, 1);
        array_splice($orderedIDs, max(0, min($position, count($orderedIDs))), 0, [$movedID]);

        if ($orderedIDs === $previousOrder) {
            return;
        }

        ExploreCategory::setNewOrder($orderedIDs, 1, null, fn ($query) => $query->withoutGlobalScopes());
        StaffAction::record(StaffActionKind::ReorderContent, ExploreCategory::withoutGlobalScopes()->findOrFail($movedID), auth()->user(), ['position' => ['old' => $index + 1, 'new' => array_search($movedID, $orderedIDs, true) + 1]]);
        unset($this->records);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $records = collect($this->records->items());
        $subjectImages = $this->subjectImages($records);

        return view('livewire.staff.content-list', [
            'rows' => $records->map(fn (Model $record) => $this->row($record, $subjectImages))->all(),
        ]);
    }

    /**
     * The query of the records matching the search.
     *
     * @return Builder
     */
    private function query(): Builder
    {
        $modelClass = self::KINDS[$this->kind];
        $search = trim($this->search);
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $query = $modelClass::withoutGlobalScopes();

        if (in_array($this->kind, ['explore-categories', 'achievements', 'app-themes'], true)) {
            $query->whereNull('deleted_at');
        }

        return match ($this->kind) {
            'explore-categories' => $query->when($search !== '', fn (Builder $query) => $query->where('title', 'like', $like))->orderBy('position'),
            'editorials' => $query->when($search !== '', fn (Builder $query) => $query->where('body', 'like', $like))->orderByDesc('id'),
            'kotodama-words' => $query->when($search !== '', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%'))->orderBy('answer'),
            'kotodama-puzzles' => $query->when($search !== '', fn (Builder $query) => ctype_digit($search) ? $query->where('puzzle_number', '=', (int) $search) : $query->whereHas('word', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%')))->orderByDesc('puzzle_date'),
            'store-products' => $query->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('product_id', 'like', $like)))->orderBy('name'),
            'app-store-events' => $query->when($search !== '', fn (Builder $query) => $query->where('reference_name', 'like', $like))->orderByDesc('publishes_at'),
            default => $query->when($search !== '', fn (Builder $query) => $query->where('name', 'like', $like))->orderBy('name'),
        };
    }

    /**
     * The query with the images and counts the rows show.
     *
     * @param Builder $query
     *
     * @return Builder
     */
    private function withContext(Builder $query): Builder
    {
        $titleImages = fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith(array_fill_keys(self::TITLE_KINDS, ['translation', ...EntryPresentation::withImages(MediaCollection::Poster)]));

        return match ($this->kind) {
            'explore-categories' => $query->withCount(['exploreCategoryItems' => fn ($query) => $query->withoutGlobalScopes()->whereNull('deleted_at')]),
            'editorials', 'app-store-events' => $query->with(['model' => $titleImages]),
            'achievements' => $query->with(EntryPresentation::withImages(MediaCollection::Symbol))->withCount('users'),
            'app-themes' => $query->with(EntryPresentation::withImages(MediaCollection::Screenshot)),
            'kotodama-words' => $query->with(['subject' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith(array_fill_keys(self::TRANSLATED_SUBJECTS, ['translation']))]),
            'kotodama-puzzles' => $query->with('word.subject')->withCount('games'),
            default => $query,
        };
    }

    /**
     * The pictures of the subjects the records point at.
     *
     * @param Collection $records
     *
     * @return array The image and its shape by record ID.
     */
    private function subjectImages(Collection $records): array
    {
        $subjects = match ($this->kind) {
            'explore-categories' => ExploreCategoryItem::withoutGlobalScopes()
                ->whereIn('explore_category_id', $records->map(fn (Model $record) => $record->getKey())->all())
                ->whereNull('deleted_at')
                ->orderBy('position')
                ->get(['explore_category_id', 'model_type', 'model_id'])
                ->unique('explore_category_id')
                ->mapWithKeys(fn (ExploreCategoryItem $item) => [$item->explore_category_id => [$item->model_type, (int) $item->model_id]])
                ->all(),
            'kotodama-words' => $records->filter(fn (Word $word) => $word->subject_type !== null)->mapWithKeys(fn (Word $word) => [$word->id => [$word->subject_type, (int) $word->subject_id]])->all(),
            'kotodama-puzzles' => $records->filter(fn (DailyPuzzle $puzzle) => $puzzle->word?->subject_type !== null)->mapWithKeys(fn (DailyPuzzle $puzzle) => [$puzzle->id => [$puzzle->word->subject_type, (int) $puzzle->word->subject_id]])->all(),
            default => [],
        };

        if (empty($subjects)) {
            return [];
        }

        $rows = StaffSubjectSearch::rows(array_values($subjects));

        return collect($subjects)
            ->map(fn (array $subject) => [
                'image' => $rows[$subject[0] . ':' . $subject[1]]['image'] ?? null,
                'shape' => $rows[$subject[0] . ':' . $subject[1]]['shape'] ?? 'poster',
                'isNSFW' => $rows[$subject[0] . ':' . $subject[1]]['isNSFW'] ?? false,
            ])
            ->all();
    }

    /**
     * A record as a row of the list.
     *
     * @param Model $record
     * @param array $subjectImages
     *
     * @return array
     */
    private function row(Model $record, array $subjectImages): array
    {
        $date = fn ($value) => $value?->isoFormat('ll') ?? '';
        $titleImage = fn (?Model $title) => $title === null ? null : EntryPresentation::firstImage($title, MediaCollection::Poster, 'anime_poster');
        $typeName = fn (ExploreCategory $category) => ExploreCategoryForm::typeNames()[$category->type] ?? $category->type;

        [$label, $detail, $image, $shape, $symbol, $cells] = match (true) {
            $record instanceof ExploreCategory => [
                $record->title,
                $record->is_enabled ? $typeName($record) : __(':x · Hidden', ['x' => $typeName($record)]),
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'poster',
                'rectangle_stack_fill',
                ['type' => $typeName($record), 'size' => ucfirst((string) $record->size), 'entries' => Number::format((int) $record->explore_category_items_count), 'shown' => (bool) $record->is_enabled, 'global' => (bool) $record->is_global],
            ],
            $record instanceof Editorial => [
                (string) ($record->model?->title ?? __('Missing title')),
                $record->published_at === null ? __('Draft') : __('Published :x', ['x' => $date($record->published_at)]),
                $titleImage($record->model),
                'poster',
                'text_page_fill',
                ['kind' => StaffSubjectSearch::kindName((string) $record->model_type), 'byline' => (string) $record->byline, 'published' => $record->published_at === null ? __('Draft') : $date($record->published_at)],
            ],
            $record instanceof Achievement => [
                (string) $record->name,
                (string) $record->description,
                $record->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($record, MediaCollection::Symbol, 'empty') : null,
                'circle',
                'star_fill',
                ['holders' => Number::format((int) $record->users_count), 'unlockable' => (bool) $record->is_unlockable],
            ],
            $record instanceof AppTheme => [
                (string) $record->name,
                __('Version :x', ['x' => $record->version]),
                $record->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($record, MediaCollection::Screenshot, 'empty') : null,
                'portrait',
                'rectangle_fill',
                ['version' => (string) $record->version, 'downloads' => Number::format((int) $record->download_count), 'blur' => (string) $record->visual_effect_view_style?->description],
            ],
            $record instanceof Word => [
                mb_strtoupper((string) $record->answer),
                $record->subject === null ? (string) $record->difficulty?->description : (string) StaffSubjectSearch::row($record->subject)['label'],
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'square',
                'character_bubble_fill',
                ['difficulty' => (string) $record->difficulty?->description, 'released' => $date($record->released_at), 'nsfw' => (bool) $record->is_nsfw, 'active' => (bool) $record->is_active],
            ],
            $record instanceof DailyPuzzle => [
                __('Puzzle #:x', ['x' => $record->puzzle_number]),
                __(':x · :y', ['x' => $date($record->puzzle_date), 'y' => mb_strtoupper((string) $record->word?->answer)]),
                $subjectImages[$record->id]['image'] ?? null,
                $subjectImages[$record->id]['shape'] ?? 'square',
                'calendar',
                ['date' => $date($record->puzzle_date), 'word' => mb_strtoupper((string) $record->word?->answer), 'games' => Number::format((int) $record->games_count)],
            ],
            $record instanceof StoreProduct => [
                (string) $record->name,
                (string) $record->product_id,
                null,
                'square',
                'crown',
                [
                    'type' => (string) $record->type?->description,
                    'price' => $record->price_usd_milliunits === null ? '' : Number::currency($record->price_usd_milliunits / 1000, 'USD'),
                    'duration' => $record->duration_days === null ? '' : trans_choice('{1} 1 day|[2,*] :count days', $record->duration_days),
                    'sale' => (bool) $record->is_active,
                ],
            ],
            default => [
                (string) $record->reference_name,
                (string) ($record->model?->title ?? $record->deep_link),
                $titleImage($record->model),
                'poster',
                'megaphone_fill',
                ['badge' => ucwords(strtolower(str_replace('_', ' ', (string) $record->badge))), 'state' => ucwords(strtolower(str_replace('_', ' ', (string) $record->state))), 'publishes' => $date($record->publishes_at), 'ends' => $date($record->ends_at)],
            ],
        };

        return [
            'key' => $record->getKey(),
            'url' => route('staff.content.edit', [$this->kind, $record->getKey()]),
            'label' => $label,
            'detail' => $detail,
            'isDetailRepeated' => in_array($this->kind, ['explore-categories', 'editorials', 'app-themes', 'kotodama-puzzles'], true),
            'image' => $image,
            'imageShape' => $shape,
            'isNSFW' => match (true) {
                $record instanceof Editorial, $record instanceof AppStoreEvent => EntryPresentation::isAboveViewerTvRating($record->model),
                default => $subjectImages[$record->id]['isNSFW'] ?? false,
            },
            'symbol' => $symbol,
            'cells' => $cells,
        ];
    }
}
