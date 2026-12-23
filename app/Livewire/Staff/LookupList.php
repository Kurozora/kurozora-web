<?php

namespace App\Livewire\Staff;

use App\Services\StaffLookupService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class LookupList extends Component
{
    use WithPagination;

    /**
     * The kinds of lookups and their models.
     *
     * @var array
     */
    const array KINDS = StaffLookupService::KINDS;

    /**
     * The most lookups a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The kind of lookups listed.
     *
     * @var string $kind
     */
    #[Locked]
    public string $kind;

    /**
     * The search by name.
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
        abort_unless(app(StaffLookupService::class)->canBrowse($kind, auth()->user()), 403);

        $this->kind = $kind;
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
     * The lookups matching the search.
     *
     * @return Paginator
     */
    #[Computed]
    public function lookups(): Paginator
    {
        return app(StaffLookupService::class)->lookups($this->kind, $this->search)->simplePaginate(self::PER_PAGE);
    }

    /**
     * The names of the columns.
     *
     * @return array
     */
    #[Computed]
    public function columns(): array
    {
        return match ($this->kind) {
            'people' => ['cast' => __('Voice Roles'), 'staff' => __('Staff Credits')],
            'characters' => ['titles' => __('Titles')],
            'studios' => ['type' => __('Type'), 'titles' => __('Titles'), 'founded' => __('Founded'), 'nsfw' => __('NSFW')],
            'songs' => ['artist' => __('Artist'), 'titles' => __('Titles'), 'lyrics' => __('Lyrics')],
            'franchises', 'tags' => ['titles' => __('Titles')],
            'genres', 'themes' => ['titles' => __('Titles'), 'nsfw' => __('NSFW')],
            'platforms' => ['type' => __('Type'), 'generation' => __('Generation'), 'titles' => __('Games')],
            'players' => ['website' => __('Website')],
            default => ['website' => __('Website'), 'public' => __('Public')],
        };
    }

    /**
     * The title of the list.
     *
     * @return string
     */
    #[Computed]
    public function title(): string
    {
        return self::titleOf($this->kind);
    }

    /**
     * The title of a kind of lookups.
     *
     * @param string $kind
     *
     * @return string
     */
    public static function titleOf(string $kind): string
    {
        return match ($kind) {
            'people' => __('People'),
            'characters' => __('Characters'),
            'studios' => __('Studios'),
            'songs' => __('Songs'),
            'franchises' => __('Franchises'),
            'tags' => __('Tags'),
            'genres' => __('Genres'),
            'themes' => __('Themes'),
            'platforms' => __('Platforms'),
            'players' => __('Players'),
            default => __('Providers'),
        };
    }

    /**
     * The address of the form for a new lookup, with the search as its name.
     *
     * @return string
     */
    #[Computed]
    public function newURL(): string
    {
        $search = trim($this->search);
        $newURL = match ($this->kind) {
            'people' => route('contributions.create.people'),
            'characters' => route('contributions.create.characters'),
            'studios' => route('contributions.create.studios'),
            'songs' => route('contributions.create.songs'),
            'franchises' => route('contributions.create.franchises'),
            'tags' => route('contributions.create.tags'),
            'genres' => route('contributions.create.genres'),
            'themes' => route('contributions.create.themes'),
            'platforms' => route('contributions.create.platforms'),
            'players' => route('contributions.create.players'),
            default => route('contributions.create.providers'),
        };

        return $search === '' ? $newURL : $newURL . '?' . http_build_query(['name' => $search]);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $staffLookupService = app(StaffLookupService::class);

        return view('livewire.staff.lookup-list', [
            'rows' => collect($this->lookups->items())->map(fn (Model $lookup) => [
                ...$staffLookupService->row($this->kind, $lookup),
                'url' => $this->editURL($lookup),
            ])->all(),
        ]);
    }

    /**
     * The address of a lookup's edit form.
     *
     * @param Model $lookup
     *
     * @return string
     */
    private function editURL(Model $lookup): string
    {
        return match ($this->kind) {
            'people' => route('people.edit', $lookup),
            'characters' => route('characters.edit', $lookup),
            'studios' => route('studios.edit', $lookup),
            'songs' => route('songs.edit', $lookup),
            'franchises' => route('franchises.edit', $lookup),
            'tags' => route('tags.edit', $lookup),
            'genres' => route('genres.edit', $lookup),
            'themes' => route('themes.edit', $lookup),
            'platforms' => route('platforms.edit', $lookup),
            'players' => route('players.edit', $lookup),
            default => route('providers.edit', $lookup),
        };
    }
}
