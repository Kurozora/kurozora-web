<?php

namespace App\Livewire\Staff;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\Contribution;
use App\Models\TitleDuplicate;
use App\Models\TitleMerge;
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
