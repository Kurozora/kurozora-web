<?php

namespace App\Livewire\Staff;

use App\Services\StaffContentService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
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
    const array KINDS = StaffContentService::KINDS;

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
        abort_unless(auth()->user()?->can(StaffContentService::gateOf($kind)), 403);

        $this->kind = $kind;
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
        return app(StaffContentService::class)->isSortable($this->kind, $this->search);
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
        return app(StaffContentService::class)->records($this->kind, $this->search);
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
        abort_unless($this->isSortable, 403);

        app(StaffContentService::class)->moveExploreCategory((int) $key, $position, auth()->user());
        unset($this->records);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $rows = app(StaffContentService::class)->rows($this->kind, collect($this->records->items()));

        return view('livewire.staff.content-list', [
            'rows' => array_map(fn (array $row) => [...$row, 'url' => route('staff.content.edit', [$this->kind, $row['key']])], $rows),
        ]);
    }
}
