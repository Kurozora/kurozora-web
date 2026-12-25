<?php

namespace App\Livewire\Staff;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Chapter;
use App\Models\Contribution;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Models\TitleDuplicate;
use App\Models\TitleMerge;
use App\Models\Volume;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use App\Support\EntryPresentation;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DeletedTitles extends Component
{
    use ConfirmsIdentity,
        WithPagination;

    /**
     * The anime being restored.
     *
     * @var int|null $restoringID
     */
    #[Locked]
    public ?int $restoringID = null;

    /**
     * The merge being undone.
     *
     * @var int|null $undoingMergeID
     */
    #[Locked]
    public ?int $undoingMergeID = null;

    /**
     * Whether the restore dialog is open.
     *
     * @var bool $isRestoring
     */
    public bool $isRestoring = false;

    /**
     * Why the anime is restored.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * The staff member's password.
     *
     * @var string $password
     */
    public string $password = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);
    }

    /**
     * The deletes waiting to apply, soonest first.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function waitingDeletes(): EloquentCollection
    {
        $waitingDeletes = Contribution::where('model_type', '=', (new Anime)->getMorphClass())
            ->whereIn('kind', [ContributionKind::Delete, ContributionKind::Merge])
            ->where('status', '=', ContributionStatus::Pending)
            ->with(['user:id,username', 'titleMerge', ...TitleDuplicate::withKeepers()])
            ->orderByRaw('takes_effect_at IS NULL')
            ->orderBy('takes_effect_at')
            ->get();
        $titles = $this->titles([
            ...$waitingDeletes->pluck('model_id')->all(),
            ...$waitingDeletes->pluck('titleMerge.keeper_id')->filter()->all(),
        ]);

        return $waitingDeletes->each(fn (Contribution $contribution) => $contribution
            ->setRelation('model', $titles->get($contribution->model_id))
            ->setRelation('keeper', $titles->get($contribution->titleMerge?->keeper_id)));
    }

    /**
     * The deleted anime, most recently deleted first.
     *
     * @return LengthAwarePaginator
     */
    #[Computed]
    public function deletedTitles(): LengthAwarePaginator
    {
        $deletedTitles = Anime::withoutGlobalScopes()
            ->whereNotNull(Anime::TABLE_NAME . '.deleted_at')
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->orderByDesc('deleted_at')
            ->paginate(25);
        $deletes = Contribution::where('model_type', '=', (new Anime)->getMorphClass())
            ->whereIn('model_id', $deletedTitles->getCollection()->modelKeys())
            ->whereIn('kind', [ContributionKind::Delete, ContributionKind::Merge])
            ->where('status', '=', ContributionStatus::Applied)
            ->with(['user:id,username', 'titleMerge', ...TitleDuplicate::withKeepers()])
            ->orderByDesc('id')
            ->get()
            ->unique('model_id')
            ->keyBy('model_id');
        $keepers = $this->titles($deletes->pluck('titleMerge.keeper_id')->filter()->all());

        $deletedTitles->getCollection()->each(function (Anime $anime) use ($deletes, $keepers) {
            $contribution = $deletes->get($anime->id);
            $merge = $contribution?->titleMerge?->undone_at === null ? $contribution?->titleMerge : null;

            $anime->setRelation('deleteContribution', $contribution)
                ->setRelation('titleMerge', $merge)
                ->setRelation('keeper', $keepers->get($merge?->keeper_id));
        });

        return $deletedTitles;
    }

    /**
     * The entries besides anime waiting to be deleted or deleted on their own, newest first.
     *
     * @return array Each entry's name, what happens to it, and the address of its edit page.
     */
    #[Computed]
    public function deletedEntries(): array
    {
        $entryTypes = [(new Manga)->getMorphClass(), (new Game)->getMorphClass(), (new Person)->getMorphClass(), (new Character)->getMorphClass(), (new Season)->getMorphClass(), (new Episode)->getMorphClass(), (new Volume)->getMorphClass(), (new Chapter)->getMorphClass()];
        $waitingDeletes = Contribution::whereIn('model_type', $entryTypes)
            ->whereIn('kind', [ContributionKind::Delete, ContributionKind::Merge])
            ->where('status', '=', ContributionStatus::Pending)
            ->with(['user:id,username', 'titleMerge', 'model' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('takes_effect_at')
            ->get();
        $seasons = Season::withoutGlobalScopes()
            ->whereNotNull(Season::TABLE_NAME . '.deleted_at')
            ->whereHas('anime', fn ($query) => $query->withoutGlobalScopes()->whereNull(Anime::TABLE_NAME . '.deleted_at'))
            ->with(['translation', 'anime' => fn ($query) => $query->withoutGlobalScopes()->with('translation')])
            ->orderByDesc('deleted_at')
            ->limit(25)
            ->get();
        $episodes = Episode::withoutGlobalScopes()
            ->whereNotNull(Episode::TABLE_NAME . '.deleted_at')
            ->whereHas('season', fn ($query) => $query->withoutGlobalScopes()->whereNull(Season::TABLE_NAME . '.deleted_at'))
            ->with(['translation', 'season' => fn ($query) => $query->withoutGlobalScopes()->with(['anime' => fn ($query) => $query->withoutGlobalScopes()->with('translation')])])
            ->orderByDesc('deleted_at')
            ->limit(25)
            ->get();
        $mangaCatalog = collect([Volume::class, Chapter::class])
            ->flatMap(fn (string $entryClass) => $entryClass::withoutGlobalScopes()
                ->whereNotNull((new $entryClass)->getTable() . '.deleted_at')
                ->whereHas('manga', fn ($query) => $query->withoutGlobalScopes()->whereNull(Manga::TABLE_NAME . '.deleted_at'))
                ->with(['translation', 'manga' => fn ($query) => $query->withoutGlobalScopes()->with('translation')])
                ->orderByDesc('deleted_at')
                ->limit(25)
                ->get());
        $titles = collect([Manga::class, Game::class, LiveAction::class, Person::class, Character::class])
            ->flatMap(fn (string $titleClass) => $titleClass::withoutGlobalScopes()
                ->whereNotNull((new $titleClass)->getTable() . '.deleted_at')
                ->when($titleClass !== Person::class, fn ($query) => $query->with('translation'))
                ->orderByDesc('deleted_at')
                ->limit(25)
                ->get());
        $name = fn (Model $entry) => match (true) {
            $entry instanceof Season => __(':x · :y', ['x' => $entry->anime?->title, 'y' => $entry->title]),
            $entry instanceof Episode => __(':x · Episode :y', ['x' => $entry->season?->anime?->title, 'y' => $entry->number_total]),
            $entry instanceof Volume, $entry instanceof Chapter => __(':x · :y', ['x' => $entry->manga?->title, 'y' => $entry->label]),
            default => (string) EntryPresentation::displayName($entry),
        };
        $editURL = fn (Model $entry) => match (true) {
            $entry instanceof Manga => route('manga.edit', $entry),
            $entry instanceof Game => route('games.edit', $entry),
            $entry instanceof LiveAction => route('live-action.edit', $entry),
            $entry instanceof Person => route('people.edit', $entry),
            $entry instanceof Character => route('characters.edit', $entry),
            $entry instanceof Season => route('seasons.edit', $entry),
            $entry instanceof Volume => route('volumes.edit', $entry),
            $entry instanceof Chapter => route('chapters.edit', $entry),
            default => route('episodes.edit', $entry),
        };
        $mergesByEntry = TitleMerge::whereIn('model_type', $entryTypes)
            ->where(fn ($query) => $query->whereIn('duplicate_id', $titles->map(fn (Model $title) => $title->getKey())->all())->orWhereIn('duplicate_id', $seasons->modelKeys())->orWhereIn('duplicate_id', $episodes->modelKeys())->orWhereIn('duplicate_id', $mangaCatalog->modelKeys()))
            ->whereNotNull('applied_at')
            ->whereNull('undone_at')
            ->get()
            ->keyBy(fn (TitleMerge $merge) => $merge->model_type . ':' . $merge->duplicate_id);

        return [
            'waiting' => $waitingDeletes->filter(fn (Contribution $contribution) => $contribution->model !== null)->map(fn (Contribution $contribution) => [
                'key' => 'waiting-' . $contribution->id,
                'name' => $name($contribution->model),
                'state' => match (true) {
                    $contribution->takes_effect_at === null => __('Waits for the owner'),
                    $contribution->kind->is(ContributionKind::Merge) => __('Merging into :x :y', ['x' => EntryPresentation::displayName($contribution->titleMerge?->keeper()) ?? __('another entry'), 'y' => $contribution->takes_effect_at->isoFormat('lll')]),
                    default => __('Deleting :x', ['x' => $contribution->takes_effect_at->isoFormat('lll')]),
                },
                'detail' => __('Asked by :x', ['x' => $contribution->user?->username ?? __('Unknown')]),
                'note' => $contribution->note,
                'editURL' => $editURL($contribution->model),
            ])->values()->all(),
            'deleted' => $titles->concat($seasons)->concat($episodes)->concat($mangaCatalog)
                ->sortByDesc('deleted_at')
                ->take(25)
                ->map(fn (Model $entry) => [
                    'key' => class_basename($entry) . '-' . $entry->id,
                    'name' => $name($entry),
                    'state' => ($merge = $mergesByEntry->get($entry->getMorphClass() . ':' . $entry->id)) !== null
                        ? __('Merged into :x :y', ['x' => EntryPresentation::displayName($merge->keeper()) ?? __('another entry'), 'y' => $entry->deleted_at->diffForHumans()])
                        : __('Deleted :x', ['x' => $entry->deleted_at->diffForHumans()]),
                    'detail' => null,
                    'note' => null,
                    'editURL' => $editURL($entry),
                ])->values()->all(),
        ];
    }

    /**
     * Ask for a note and confirmation before restoring.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function startRestore(int $animeID, ?int $mergeID = null): void
    {
        $this->resetErrorBag();
        $this->restoringID = $animeID;
        $this->undoingMergeID = $mergeID;
        $this->note = '';
        $this->password = '';
        $this->dispatch('confirming-restore');
        $this->isRestoring = true;
    }

    /**
     * Restore the anime or undo its merge once the staff member confirmed it's them.
     *
     * @param ContributionService $contributionService
     * @param TitleMergeService   $titleMergeService
     *
     * @return void
     * @throws ValidationException
     */
    public function restore(ContributionService $contributionService, TitleMergeService $titleMergeService): void
    {
        $this->resetErrorBag();

        Validator::make(['note' => $this->note], [
            'note' => ['required', 'string', 'max:1000'],
        ])->validate();

        $anime = Anime::withoutGlobalScopes()->find($this->restoringID);

        if ($anime === null) {
            $this->isRestoring = false;
            return;
        }

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        $merge = $this->undoingMergeID === null
            ? null
            : TitleMerge::where('duplicate_id', '=', $anime->id)->find($this->undoingMergeID);

        try {
            if ($merge !== null) {
                $titleMergeService->undoMerge($merge, auth()->user(), trim($this->note));
            } else {
                $contributionService->restoreEntity($anime, auth()->user(), trim($this->note));
            }
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isRestoring = false;
        $this->restoringID = null;
        $this->undoingMergeID = null;
        unset($this->deletedTitles);
    }

    /**
     * The anime with the given IDs and their posters.
     *
     * @param array $animeIDs
     *
     * @return EloquentCollection
     */
    private function titles(array $animeIDs): EloquentCollection
    {
        return Anime::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->whereKey($animeIDs)
            ->get()
            ->keyBy('id');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.deleted-titles');
    }
}
