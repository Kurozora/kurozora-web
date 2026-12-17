<?php

namespace App\Livewire\Staff\Content;

use App\Enums\ExploreCategorySize;
use App\Enums\ExploreCategoryTypes;
use App\Livewire\Staff\RecordForm;
use App\Models\Anime;
use App\Models\Character;
use App\Models\ExploreCategory;
use App\Models\ExploreCategoryItem;
use App\Models\Game;
use App\Models\Genre;
use App\Models\Manga;
use App\Models\MediaSong;
use App\Models\Person;
use App\Models\Theme;
use App\Support\StaffSubjectSearch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class ExploreCategoryForm extends RecordForm
{
    /**
     * The kinds of entries a category can list.
     *
     * @var string[]
     */
    const array ITEM_KINDS = [Anime::class, Manga::class, Game::class, Character::class, Person::class, MediaSong::class, Genre::class, Theme::class];

    /**
     * The category's items in order.
     *
     * @var array $items
     */
    public array $items = [];

    /**
     * The items the category started with.
     *
     * @var array $startingItems
     */
    #[Locked]
    public array $startingItems = [];

    /**
     * The kind of entry to add.
     *
     * @var string $itemKind
     */
    public string $itemKind = Anime::class;

    /**
     * The search for an entry to add.
     *
     * @var string $itemSearch
     */
    public string $itemSearch = '';

    /**
     * Prepare the component.
     *
     * @param ExploreCategory|null $exploreCategory
     *
     * @return void
     */
    public function mount(?ExploreCategory $exploreCategory = null): void
    {
        $exploreCategory = $exploreCategory?->exists ? $exploreCategory : null;
        $this->mountRecord($exploreCategory);
        $this->items = $exploreCategory === null ? [] : ExploreCategoryItem::withoutGlobalScopes()
            ->where('explore_category_id', '=', $exploreCategory->id)
            ->whereNull('deleted_at')
            ->orderBy('position')
            ->get(['id', 'model_type', 'model_id'])
            ->map(fn (ExploreCategoryItem $item) => ['key' => (string) $item->id, 'id' => $item->id, 'type' => $item->model_type, 'modelID' => (int) $item->model_id])
            ->all();
        $this->startingItems = $this->items;
        $this->itemKind = match ($this->values['type']) {
            ExploreCategoryTypes::Characters => Character::class,
            ExploreCategoryTypes::People => Person::class,
            ExploreCategoryTypes::Genres => Genre::class,
            ExploreCategoryTypes::Themes => Theme::class,
            ExploreCategoryTypes::Songs => MediaSong::class,
            default => match (true) {
                str_contains($this->values['type'], 'literatures') => Manga::class,
                str_contains($this->values['type'], 'games') => Game::class,
                default => Anime::class,
            },
        };
    }

    /**
     * The sections of the form with their fields.
     *
     * @return array
     */
    public function sections(): array
    {
        return [
            'general' => [
                'name' => __('General'),
                'fields' => [
                    'title' => ['name' => __('Title'), 'type' => 'text', 'placeholder' => __('Name the category'), 'help' => __('Fill it in even when the explore page doesn’t show it.')],
                    'description' => ['name' => __('Description'), 'type' => 'text', 'isStacked' => true, 'placeholder' => __('What ties the entries together')],
                    'type' => ['name' => __('Type'), 'type' => 'select', 'isRequired' => true, 'default' => ExploreCategoryTypes::Shows, 'options' => self::typeNames(), 'help' => __('Most popular, upcoming, continuing and seasonal shows, characters and people fill themselves.')],
                    'size' => ['name' => __('Size'), 'type' => 'select', 'isRequired' => true, 'default' => ExploreCategorySize::Small, 'options' => collect(ExploreCategorySize::getInstances())->mapWithKeys(fn (ExploreCategorySize $size) => [$size->value => $size->description])->all(), 'help' => __('Genres use Medium. Video is only for shows.')],
                    'is_enabled' => ['name' => __('Shown'), 'type' => 'toggle', 'default' => true, 'help' => __('Whether people see the category.')],
                    'is_global' => ['name' => __('On Genre and Theme Pages'), 'type' => 'toggle', 'help' => __('Whether the category also shows on the explore page of every genre and theme.')],
                ],
            ],
            'links' => [
                'name' => __('Links'),
                'fields' => [
                    'slug' => ['name' => __('Slug'), 'type' => 'text', 'placeholder' => __('Made from the title when empty'), 'help' => __('The category’s address after /explore/.')],
                    'secondary_slug' => ['name' => __('See All Address'), 'type' => 'text', 'isStacked' => true, 'placeholder' => __('A path on the website'), 'help' => __('Where See All leads instead of the category itself, as a path from the website’s root.')],
                ],
            ],
        ];
    }

    /**
     * The names of the types of categories.
     *
     * @return array
     */
    public static function typeNames(): array
    {
        return [
            ExploreCategoryTypes::Shows => __('Shows'),
            ExploreCategoryTypes::MostPopularShows => __('Most Popular Shows'),
            ExploreCategoryTypes::ContinuingShows => __('Continuing Shows'),
            ExploreCategoryTypes::ShowsSeason => __('Shows of the Season'),
            ExploreCategoryTypes::UpcomingShows => __('Upcoming Shows'),
            ExploreCategoryTypes::NewShows => __('New Shows'),
            ExploreCategoryTypes::RecentlyUpdateShows => __('Recently Updated Shows'),
            ExploreCategoryTypes::RecentlyFinishedShows => __('Recently Finished Shows'),
            ExploreCategoryTypes::Literatures => __('Literature'),
            ExploreCategoryTypes::MostPopularLiteratures => __('Most Popular Literature'),
            ExploreCategoryTypes::ContinuingLiteratures => __('Continuing Literature'),
            ExploreCategoryTypes::LiteraturesSeason => __('Literature of the Season'),
            ExploreCategoryTypes::UpcomingLiteratures => __('Upcoming Literature'),
            ExploreCategoryTypes::NewLiteratures => __('New Literature'),
            ExploreCategoryTypes::RecentlyUpdateLiteratures => __('Recently Updated Literature'),
            ExploreCategoryTypes::RecentlyFinishedLiteratures => __('Recently Finished Literature'),
            ExploreCategoryTypes::Games => __('Games'),
            ExploreCategoryTypes::MostPopularGames => __('Most Popular Games'),
            ExploreCategoryTypes::GamesSeason => __('Games of the Season'),
            ExploreCategoryTypes::UpcomingGames => __('Upcoming Games'),
            ExploreCategoryTypes::NewGames => __('New Games'),
            ExploreCategoryTypes::RecentlyUpdateGames => __('Recently Updated Games'),
            ExploreCategoryTypes::Characters => __('Characters'),
            ExploreCategoryTypes::UpNextEpisodes => __('Up Next Episodes'),
            ExploreCategoryTypes::Episodes => __('Episodes'),
            ExploreCategoryTypes::People => __('People'),
            ExploreCategoryTypes::Genres => __('Genres'),
            ExploreCategoryTypes::Themes => __('Themes'),
            ExploreCategoryTypes::Songs => __('Songs'),
            ExploreCategoryTypes::ReCAP => __('Re:CAP'),
        ];
    }

    /**
     * The entries matching the search.
     *
     * @return array
     */
    #[Computed]
    public function itemMatches(): array
    {
        return in_array($this->itemKind, self::ITEM_KINDS, true) ? StaffSubjectSearch::matches($this->itemKind, $this->itemSearch) : [];
    }

    /**
     * The rows of the category's items.
     *
     * @return array
     */
    #[Computed]
    public function itemRows(): array
    {
        return StaffSubjectSearch::rows(array_map(fn (array $item) => [$item['type'], $item['modelID']], $this->items));
    }

    /**
     * The names of the kinds of entries a category can list.
     *
     * @return array
     */
    #[Computed]
    public function itemKindNames(): array
    {
        return collect(self::ITEM_KINDS)->mapWithKeys(fn (string $kind) => [$kind => StaffSubjectSearch::kindName($kind)])->all();
    }

    /**
     * Whether the person can remove items.
     *
     * @return bool
     */
    #[Computed]
    public function canRemoveItems(): bool
    {
        return auth()->user()?->can('delete', new ExploreCategoryItem) ?? false;
    }

    /**
     * Start a new search when the kind changes.
     *
     * @return void
     */
    public function updatedItemKind(): void
    {
        $this->itemSearch = '';
    }

    /**
     * Add an entry to the end of the category.
     *
     * @param int $modelID
     *
     * @return void
     */
    public function addItem(int $modelID): void
    {
        if (!in_array($this->itemKind, self::ITEM_KINDS, true) || collect($this->items)->contains(fn (array $item) => $item['type'] === $this->itemKind && $item['modelID'] === $modelID)) {
            return;
        }

        $this->items[] = ['key' => 'new-' . Str::random(8), 'id' => null, 'type' => $this->itemKind, 'modelID' => $modelID];
        $this->itemSearch = '';
        unset($this->itemRows, $this->changeCount);
    }

    /**
     * Move an item to a new position.
     *
     * @param string $key
     * @param int    $position
     *
     * @return void
     */
    public function sortItems(string $key, int $position): void
    {
        $index = collect($this->items)->search(fn (array $item) => $item['key'] === $key);

        if ($index === false) {
            return;
        }

        $item = $this->items[$index];
        array_splice($this->items, $index, 1);
        array_splice($this->items, max(0, min($position, count($this->items))), 0, [$item]);
        unset($this->changeCount);
    }

    /**
     * Take an item out of the category.
     *
     * @param string $key
     *
     * @return void
     */
    public function removeItem(string $key): void
    {
        $item = collect($this->items)->firstWhere('key', $key);

        if ($item === null || ($item['id'] !== null && !$this->canRemoveItems)) {
            return;
        }

        $this->items = array_values(array_filter($this->items, fn (array $item) => $item['key'] !== $key));
        unset($this->itemRows, $this->changeCount);
    }

    /**
     * Put every field and item back to how it started.
     *
     * @return void
     */
    public function discard(): void
    {
        parent::discard();
        $this->items = $this->startingItems;
        unset($this->itemRows);
    }

    /**
     * The validation rules of the values.
     *
     * @return array
     */
    protected function valueRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(ExploreCategoryTypes::getValues())],
            'size' => ['required', Rule::in(ExploreCategorySize::getValues())],
            'is_enabled' => ['boolean'],
            'is_global' => ['boolean'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique(ExploreCategory::class, 'slug')->ignore($this->recordID)],
            'secondary_slug' => ['nullable', 'string', 'max:2083'],
        ];
    }

    /**
     * The number of changes to the items.
     *
     * @return int
     */
    protected function extraChangeCount(): int
    {
        $startingIDs = array_column($this->startingItems, 'id');
        $keptIDs = array_values(array_filter(array_column($this->items, 'id')));
        $added = count(array_filter($this->items, fn (array $item) => $item['id'] === null));
        $removed = count(array_diff($startingIDs, $keptIDs));
        $isReordered = $keptIDs !== array_values(array_intersect($startingIDs, $keptIDs));

        return $added + $removed + ($isReordered ? 1 : 0);
    }

    /**
     * Save the items in their order.
     *
     * @param Model $record
     *
     * @return array The changes to record.
     */
    protected function saveExtras(Model $record): array
    {
        if ($this->extraChangeCount() === 0) {
            return [];
        }

        $keptIDs = array_values(array_filter(array_column($this->items, 'id')));
        $removedIDs = array_values(array_diff(array_column($this->startingItems, 'id'), $keptIDs));

        if (!empty($removedIDs)) {
            abort_unless($this->canRemoveItems, 403);

            ExploreCategoryItem::withoutGlobalScopes()->whereKey($removedIDs)->get()->each->delete();
        }

        $orderedIDs = collect($this->items)
            ->map(fn (array $item) => $item['id'] ?? ExploreCategoryItem::withoutGlobalScopes()->forceCreate([
                'explore_category_id' => $record->getKey(),
                'model_type' => $item['type'],
                'model_id' => $item['modelID'],
            ])->id)
            ->all();

        if (!empty($orderedIDs)) {
            ExploreCategoryItem::setNewOrder($orderedIDs, 1, null, fn ($query) => $query->withoutGlobalScopes());
        }

        $describe = fn (array $item) => $item['type'] . ':' . $item['modelID'];

        return [
            'items' => [
                'old' => array_map($describe, $this->startingItems),
                'new' => array_map($describe, $this->items),
            ],
        ];
    }

    /**
     * The view of the parts of the form beyond its fields.
     *
     * @return string|null
     */
    protected function extrasView(): ?string
    {
        return 'livewire.staff.content.explore-category-items';
    }

    /**
     * The model of the records the form edits.
     *
     * @return string
     */
    protected function modelClass(): string
    {
        return ExploreCategory::class;
    }

    /**
     * The gate someone needs to use the form.
     *
     * @return string
     */
    protected function gate(): string
    {
        return 'administer';
    }

    /**
     * The address of the page listing the records.
     *
     * @return string
     */
    public function indexURL(): string
    {
        return route('staff.content.index', 'explore-categories');
    }

    /**
     * The address of a record's edit page.
     *
     * @param Model $record
     *
     * @return string
     */
    protected function editURL(Model $record): string
    {
        return route('staff.content.edit', ['explore-categories', $record->getKey()]);
    }
}
