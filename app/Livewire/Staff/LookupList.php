<?php

namespace App\Livewire\Staff;

use App\Models\Franchise;
use App\Models\Genre;
use App\Models\Language;
use App\Models\Platform;
use App\Models\Player;
use App\Models\Provider;
use App\Models\Song;
use App\Models\StaffRole;
use App\Models\Studio;
use App\Models\Tag;
use App\Models\Theme;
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
     * The lookups the page lists.
     *
     * @var array
     */
    const array KINDS = [
        'studios' => Studio::class,
        'songs' => Song::class,
        'franchises' => Franchise::class,
        'tags' => Tag::class,
        'genres' => Genre::class,
        'themes' => Theme::class,
        'staff-roles' => StaffRole::class,
        'languages' => Language::class,
        'platforms' => Platform::class,
        'players' => Player::class,
        'providers' => Provider::class,
    ];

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
        abort_unless(auth()->user()?->can('edit-catalog') && self::KINDS[$kind]::isContributionEditableBy(auth()->user()), 403);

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
        $modelClass = self::KINDS[$this->kind];
        /** @var Model $model */
        $model = new $modelClass;
        $column = $this->nameColumn();
        $search = trim($this->search);
        $query = $modelClass::withoutGlobalScopes();

        if (method_exists($model, 'trashed')) {
            $query->whereNull($model->qualifyColumn('deleted_at'));
        }

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($query) use ($column, $like, $model) {
                $query->where($column, 'like', $like);

                if (method_exists($model, 'translations')) {
                    $translatedColumn = $model instanceof Song ? 'title' : 'name';
                    $query->orWhereHas('translations', fn ($query) => $query->where($translatedColumn, 'like', $like));
                }
            });
        }

        return $query->orderBy($column)
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * The title of the page.
     *
     * @return string
     */
    #[Computed]
    public function title(): string
    {
        return self::titleOf($this->kind);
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
            'studios' => __('Studios'),
            'songs' => __('Songs'),
            'franchises' => __('Franchises'),
            'tags' => __('Tags'),
            'genres' => __('Genres'),
            'themes' => __('Themes'),
            'staff-roles' => __('Staff Roles'),
            'languages' => __('Languages'),
            'platforms' => __('Platforms'),
            'players' => __('Players'),
            default => __('Providers'),
        };
    }

    /**
     * The address of the page that adds a lookup of the kind.
     *
     * @return string
     */
    #[Computed]
    public function newURL(): string
    {
        return match ($this->kind) {
            'studios' => route('contributions.create.studios'),
            'songs' => route('contributions.create.songs'),
            'franchises' => route('contributions.create.franchises'),
            'tags' => route('contributions.create.tags'),
            'genres' => route('contributions.create.genres'),
            'themes' => route('contributions.create.themes'),
            'staff-roles' => route('contributions.create.staff-roles'),
            'languages' => route('contributions.create.languages'),
            'platforms' => route('contributions.create.platforms'),
            'players' => route('contributions.create.players'),
            default => route('contributions.create.providers'),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.lookup-list', [
            'nameOf' => fn (Model $lookup) => (string) $lookup->getAttribute($this->nameColumn()),
            'editURLOf' => fn (Model $lookup) => $this->editURL($lookup),
        ]);
    }

    /**
     * The address of a lookup's edit page.
     *
     * @param Model $lookup
     *
     * @return string
     */
    private function editURL(Model $lookup): string
    {
        return match ($this->kind) {
            'studios' => route('studios.edit', $lookup),
            'songs' => route('songs.edit', $lookup),
            'franchises' => route('franchises.edit', $lookup),
            'tags' => route('tags.edit', $lookup),
            'genres' => route('genres.edit', $lookup),
            'themes' => route('themes.edit', $lookup),
            'staff-roles' => route('staff-roles.edit', $lookup),
            'languages' => route('languages.edit', $lookup),
            'platforms' => route('platforms.edit', $lookup),
            'players' => route('players.edit', $lookup),
            default => route('providers.edit', $lookup),
        };
    }

    /**
     * The column holding a lookup's name.
     *
     * @return string
     */
    private function nameColumn(): string
    {
        return match ($this->kind) {
            'songs' => 'original_title',
            'platforms', 'players', 'providers' => 'original_name',
            default => 'name',
        };
    }
}
