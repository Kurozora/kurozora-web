<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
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
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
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

        return $this->withContext($query)
            ->orderBy($model->qualifyColumn($column))
            ->simplePaginate(self::PER_PAGE);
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
            'studios' => ['type' => __('Type'), 'titles' => __('Titles'), 'founded' => __('Founded'), 'nsfw' => __('NSFW')],
            'songs' => ['artist' => __('Artist'), 'titles' => __('Titles'), 'lyrics' => __('Lyrics')],
            'franchises', 'tags' => ['titles' => __('Titles')],
            'genres', 'themes' => ['titles' => __('Titles'), 'nsfw' => __('NSFW')],
            'staff-roles' => ['credits' => __('Credits')],
            'languages' => ['code' => __('Code'), 'titles' => __('Titles')],
            'platforms' => ['type' => __('Type'), 'generation' => __('Generation'), 'titles' => __('Games')],
            'players' => ['website' => __('Website')],
            default => ['website' => __('Website'), 'public' => __('Public')],
        };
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
            'rows' => collect($this->lookups->items())->map(fn (Model $lookup) => $this->row($lookup))->all(),
        ]);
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
        $unscoped = fn ($query) => $query->withoutGlobalScopes();
        $titleCounts = ['animes as animes_count' => $unscoped, 'mangas as mangas_count' => $unscoped, 'games as games_count' => $unscoped];

        return match ($this->kind) {
            'studios' => $query->with(EntryPresentation::withImages(MediaCollection::Profile))->withCount(['anime as animes_count' => $unscoped, 'manga as mangas_count' => $unscoped, 'games as games_count' => $unscoped]),
            'songs' => $query->with(['translation', ...EntryPresentation::withImages(MediaCollection::Artwork)])->withCount(['mediaSongs', 'lyrics']),
            'genres', 'themes' => $query->with(EntryPresentation::withImages(MediaCollection::Symbol))->withCount($titleCounts),
            'franchises' => $query->withCount($titleCounts),
            'tags' => $query->withCount('mediaTags'),
            'staff-roles' => $query->select('staff_roles.*')->selectSub(DB::table('media_staff')->selectRaw('COUNT(*)')->whereColumn('media_staff.staff_role_id', 'staff_roles.id'), 'credits_count'),
            'languages' => $query->withCount('mediaLanguages'),
            'platforms' => $query->with(EntryPresentation::withImages(MediaCollection::Logo))->withCount(['games' => $unscoped]),
            default => $query->with(EntryPresentation::withImages(MediaCollection::Logo)),
        };
    }

    /**
     * A lookup as a row of the list.
     *
     * @param Model $lookup
     *
     * @return array
     */
    private function row(Model $lookup): array
    {
        $titles = fn () => (int) $lookup->getAttribute('animes_count') + (int) $lookup->getAttribute('mangas_count') + (int) $lookup->getAttribute('games_count');
        $count = fn (int $value) => Number::format($value);
        [$image, $shape, $symbol, $cells, $detail] = match ($this->kind) {
            'studios' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Profile, 'studio_profile'),
                'circle',
                'building_2_fill',
                ['type' => (string) $lookup->type?->description, 'titles' => $count($titles()), 'founded' => (string) $lookup->founded_at?->year, 'nsfw' => (bool) $lookup->is_nsfw],
                trim($lookup->type?->description . ' · ' . trans_choice('{0} No titles|{1} 1 title|[2,*] :count titles', $titles()), ' ·'),
            ],
            'songs' => [
                EntryPresentation::firstImage($lookup, MediaCollection::Artwork, 'music_album'),
                'square',
                'music_note',
                ['artist' => (string) $lookup->artist, 'titles' => $count((int) $lookup->media_songs_count), 'lyrics' => (int) $lookup->lyrics_count > 0],
                (string) $lookup->artist,
            ],
            'franchises', 'genres', 'themes' => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Symbol, 'empty') : null,
                'square',
                $this->kind === 'franchises' ? 'rectangle_stack_fill' : 'theatermasks',
                ['titles' => $count($titles()), 'nsfw' => (bool) $lookup->getAttribute('is_nsfw')],
                trans_choice('{0} No titles|{1} 1 title|[2,*] :count titles', $titles()),
            ],
            'tags' => [null, 'square', 'list_bullet', ['titles' => $count((int) $lookup->media_tags_count)], (string) $lookup->description],
            'staff-roles' => [null, 'square', 'person_badge_key_fill', ['credits' => $count((int) $lookup->credits_count)], (string) $lookup->description],
            'languages' => [null, 'square', 'globe', ['code' => (string) $lookup->code, 'titles' => $count((int) $lookup->media_languages_count)], (string) $lookup->code],
            'platforms' => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Logo, 'empty') : null,
                'square',
                'gamecontroller',
                ['type' => (string) $lookup->type?->description, 'generation' => (string) $lookup->generation, 'titles' => $count((int) $lookup->games_count)],
                (string) $lookup->type?->description,
            ],
            default => [
                $lookup->relationLoaded('media') && $lookup->getRelation('media')->isNotEmpty() ? EntryPresentation::firstImage($lookup, MediaCollection::Logo, 'empty') : null,
                'square',
                'play_fill',
                ['website' => (string) parse_url((string) $lookup->getAttribute('url'), PHP_URL_HOST), 'public' => (bool) $lookup->getAttribute('is_public')],
                (string) parse_url((string) $lookup->getAttribute('url'), PHP_URL_HOST),
            ],
        };

        return [
            'key' => $lookup->getKey(),
            'url' => $this->editURL($lookup),
            'label' => (string) $lookup->getAttribute($this->nameColumn()),
            'detail' => $detail,
            'isDetailRepeated' => !in_array($this->kind, ['tags', 'staff-roles'], true),
            'image' => $image,
            'imageShape' => $shape,
            'symbol' => $symbol,
            'cells' => $cells,
        ];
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
