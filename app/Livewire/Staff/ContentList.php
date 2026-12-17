<?php

namespace App\Livewire\Staff;

use App\Enums\StaffActionKind;
use App\Livewire\Staff\Content\ExploreCategoryForm;
use App\Models\Achievement;
use App\Models\AppStoreEvent;
use App\Models\AppTheme;
use App\Models\Editorial;
use App\Models\ExploreCategory;
use App\Models\Minigames\Kotodama\DailyPuzzle;
use App\Models\Minigames\Kotodama\Word;
use App\Models\StaffAction;
use App\Models\StoreProduct;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator as SimplePaginator;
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
        $query = $this->query();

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
        return view('livewire.staff.content-list', [
            'rowOf' => fn (Model $record) => $this->row($record),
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
            'editorials' => $query->with('model')->when($search !== '', fn (Builder $query) => $query->where('body', 'like', $like))->orderByDesc('id'),
            'kotodama-words' => $query->with('subject')->when($search !== '', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%'))->orderBy('answer'),
            'kotodama-puzzles' => $query->with('word')->when($search !== '', fn (Builder $query) => ctype_digit($search) ? $query->where('puzzle_number', '=', (int) $search) : $query->whereHas('word', fn (Builder $query) => $query->where('answer', 'like', mb_strtolower(addcslashes($search, '%_\\')) . '%')))->orderByDesc('puzzle_date'),
            'store-products' => $query->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('product_id', 'like', $like)))->orderBy('name'),
            'app-store-events' => $query->when($search !== '', fn (Builder $query) => $query->where('reference_name', 'like', $like))->orderByDesc('publishes_at'),
            default => $query->when($search !== '', fn (Builder $query) => $query->where('name', 'like', $like))->orderBy('name'),
        };
    }

    /**
     * A record as a row of the list.
     *
     * @param Model $record
     *
     * @return array
     */
    private function row(Model $record): array
    {
        return match (true) {
            $record instanceof ExploreCategory => ['label' => $record->title, 'detail' => $record->is_enabled ? (ExploreCategoryForm::typeNames()[$record->type] ?? $record->type) : __(':x · Hidden', ['x' => ExploreCategoryForm::typeNames()[$record->type] ?? $record->type])],
            $record instanceof Editorial => ['label' => (string) ($record->model?->title ?? __('Missing title')), 'detail' => $record->published_at === null ? __('Draft') : __('Published :x', ['x' => $record->published_at->isoFormat('ll')])],
            $record instanceof Word => ['label' => mb_strtoupper((string) $record->answer), 'detail' => $record->is_active ? (string) $record->difficulty?->description : __(':x · Inactive', ['x' => $record->difficulty?->description])],
            $record instanceof DailyPuzzle => ['label' => __('#:x · :y', ['x' => $record->puzzle_number, 'y' => $record->puzzle_date?->isoFormat('ll')]), 'detail' => mb_strtoupper((string) $record->word?->answer)],
            $record instanceof StoreProduct => ['label' => (string) $record->name, 'detail' => $record->is_active ? (string) $record->product_id : __(':x · Not for sale', ['x' => $record->product_id])],
            $record instanceof AppStoreEvent => ['label' => (string) $record->reference_name, 'detail' => __(':x · Publishes :y', ['x' => $record->state, 'y' => $record->publishes_at?->isoFormat('ll')])],
            $record instanceof AppTheme => ['label' => (string) $record->name, 'detail' => __('Version :x', ['x' => $record->version])],
            default => ['label' => (string) $record->getAttribute('name'), 'detail' => (string) $record->getAttribute('description')],
        };
    }
}
