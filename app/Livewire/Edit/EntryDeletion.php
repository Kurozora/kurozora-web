<?php

namespace App\Livewire\Edit;

use App\Enums\ContributionStatus;
use App\Enums\TitleDeletionReason;
use App\Models\Chapter;
use App\Models\Contribution;
use App\Models\Character;
use App\Models\Episode;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Season;
use App\Models\Song;
use App\Models\TitleMerge;
use App\Models\Volume;
use App\Services\ContributionService;
use App\Services\TitleMergeService;
use App\Support\EntryPresentation;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EntryDeletion extends Component
{
    use ConfirmsIdentity;

    /**
     * The season or episode to delete or restore.
     *
     * @var Model $entry
     */
    #[Locked]
    public Model $entry;

    /**
     * Whether the delete dialog is open.
     *
     * @var bool $isDeleting
     */
    public bool $isDeleting = false;

    /**
     * Whether the restore dialog is open.
     *
     * @var bool $isRestoring
     */
    public bool $isRestoring = false;

    /**
     * Why the entry is deleted.
     *
     * @var int|null $reason
     */
    public ?int $reason = null;

    /**
     * The search for the entries this one duplicates.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The IDs of the entries this one duplicates.
     *
     * @var int[] $keeperIDs
     */
    #[Locked]
    public array $keeperIDs = [];

    /**
     * Why the entry is deleted or restored, in the staff member's words.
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
     * @param Model $entry
     *
     * @return void
     */
    public function mount(Model $entry): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        $this->entry = $entry;
    }

    /**
     * The delete waiting to apply to the entry.
     *
     * @return Contribution|null
     */
    #[Computed]
    public function pendingDelete(): ?Contribution
    {
        return app(ContributionService::class)->pendingDelete($this->entry)?->load('user:id,username');
    }

    /**
     * Ask for a note and confirmation before deleting.
     *
     * @return void
     */
    #[On('start-entry-deletion')]
    public function startDelete(): void
    {
        $this->resetErrorBag();
        $this->reason = null;
        $this->search = '';
        $this->keeperIDs = [];
        $this->note = '';
        $this->password = '';
        unset($this->keepers);
        $this->dispatch('confirming-entry-delete');
        $this->isDeleting = true;
    }

    /**
     * The merge that took the entry away.
     *
     * @return TitleMerge|null
     */
    #[Computed]
    public function appliedMerge(): ?TitleMerge
    {
        return $this->entry->trashed() ? app(TitleMergeService::class)->appliedMerge($this->entry) : null;
    }

    /**
     * The entries matching the search.
     *
     * @return array Each entry's name, detail line and picture by ID.
     */
    #[Computed]
    public function matches(): array
    {
        return EntryPresentation::entryMatches($this->entry, $this->search, 8);
    }

    /**
     * The entries this one duplicates, in the order they were picked.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function keepers(): EloquentCollection
    {
        $keepers = $this->entry->newQueryWithoutScopes()
            ->with(EntryPresentation::eagerLoads($this->entry))
            ->whereKey($this->keeperIDs)
            ->get()
            ->keyBy(fn (Model $keeper) => $keeper->getKey());

        return new EloquentCollection(array_values(array_filter(array_map(fn (int $keeperID) => $keepers->get($keeperID), $this->keeperIDs))));
    }

    /**
     * Add or remove an entry this one duplicates.
     *
     * @param int $entryID
     *
     * @return void
     */
    public function toggleKeeper(int $entryID): void
    {
        if (in_array($entryID, $this->keeperIDs, true)) {
            $this->removeKeeper($entryID);
            return;
        }

        if ($this->reason !== TitleDeletionReason::Duplicate || !array_key_exists($entryID, $this->matches) || count($this->keeperIDs) >= ContributionService::DELETE_DUPLICATE_LIMIT) {
            return;
        }

        $this->keeperIDs[] = $entryID;
        $this->resetErrorBag('keepers');
        unset($this->keepers);
    }

    /**
     * Remove an entry this one duplicates.
     *
     * @param int $entryID
     *
     * @return void
     */
    public function removeKeeper(int $entryID): void
    {
        $this->keeperIDs = array_values(array_diff($this->keeperIDs, [$entryID]));
        unset($this->keepers);
    }

    /**
     * Schedule the delete once the staff member confirmed it's them.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function delete(ContributionService $contributionService): void
    {
        $this->resetErrorBag();
        $isDuplicate = $this->reason === TitleDeletionReason::Duplicate;

        Validator::make([
            'reason' => $this->reason,
            'keepers' => $isDuplicate ? $this->keeperIDs : [],
            'note' => $this->note,
        ], [
            'reason' => ['required', Rule::in(TitleDeletionReason::getValues())],
            'keepers' => [Rule::requiredIf($isDuplicate), 'array', 'max:' . ContributionService::DELETE_DUPLICATE_LIMIT],
            'note' => ['required', 'string', 'max:1000'],
        ], [
            'keepers.required' => match (EntryPresentation::kind($this->entry)) {
                'manga' => __('Add the titles this manga duplicates.'),
                'game' => __('Add the titles this game duplicates.'),
                'live-action' => __('Add the titles this live action duplicates.'),
                'person' => __('Add the people this person duplicates.'),
                'character' => __('Add the characters this character duplicates.'),
                'song' => __('Add the songs this song duplicates.'),
                'season' => __('Add the seasons this season duplicates.'),
                'volume' => __('Add the volumes this volume duplicates.'),
                'chapter' => __('Add the chapters this chapter duplicates.'),
                default => __('Add the episodes this episode duplicates.'),
            },
        ])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $contribution = $contributionService->scheduleDelete($this->entry, auth()->user(), trim($this->note), $isDuplicate ? $this->keepers->all() : []);
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isDeleting = false;

        if ($contribution->status->is(ContributionStatus::Applied)) {
            $this->redirect($this->editURL(), navigate: true);
            return;
        }

        unset($this->pendingDelete);
        $this->dispatch('entry-removal-changed', isPending: true);
    }

    /**
     * Withdraw or reject the waiting delete.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    public function cancelDelete(ContributionService $contributionService): void
    {
        if ($this->pendingDelete === null) {
            return;
        }

        try {
            $contributionService->cancelDelete($this->pendingDelete, auth()->user());
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('cancel', $exception->getMessage());
            return;
        }

        unset($this->pendingDelete);
        $this->dispatch('entry-removal-changed', isPending: false);
    }

    /**
     * Apply the waiting delete at once as the owner.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    public function approveDelete(ContributionService $contributionService): void
    {
        if ($this->pendingDelete === null) {
            return;
        }

        try {
            $contributionService->approveDelete($this->pendingDelete, auth()->user());
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('cancel', $exception->getMessage());
            return;
        }

        $this->redirect($this->editURL(), navigate: true);
    }

    /**
     * Ask for a note and confirmation before restoring.
     *
     * @return void
     */
    public function startRestore(): void
    {
        $this->resetErrorBag();
        $this->note = '';
        $this->password = '';
        $this->dispatch('confirming-entry-restore');
        $this->isRestoring = true;
    }

    /**
     * Restore the entry once the staff member confirmed it's them.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function restore(ContributionService $contributionService): void
    {
        $this->resetErrorBag();

        Validator::make(['note' => $this->note], [
            'note' => ['required', 'string', 'max:1000'],
        ])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            if ($this->appliedMerge !== null) {
                app(TitleMergeService::class)->undoMerge($this->appliedMerge, auth()->user(), trim($this->note));
            } else {
                $contributionService->restoreEntity($this->entry, auth()->user(), trim($this->note));
            }
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isRestoring = false;
        $this->redirect($this->editURL(), navigate: true);
    }

    /**
     * The address of the entry's edit page.
     *
     * @return string
     */
    private function editURL(): string
    {
        return match (true) {
            $this->entry instanceof Manga => route('manga.edit', $this->entry),
            $this->entry instanceof Game => route('games.edit', $this->entry),
            $this->entry instanceof LiveAction => route('live-action.edit', $this->entry),
            $this->entry instanceof Person => route('people.edit', $this->entry),
            $this->entry instanceof Character => route('characters.edit', $this->entry),
            $this->entry instanceof Season => route('seasons.edit', $this->entry),
            $this->entry instanceof Episode => route('episodes.edit', $this->entry),
            $this->entry instanceof Song => route('songs.edit', $this->entry),
            $this->entry instanceof Volume => route('volumes.edit', $this->entry),
            $this->entry instanceof Chapter => route('chapters.edit', $this->entry),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.entry-deletion', [
            'isOwner' => auth()->user()->isSuperAdmin(),
            'isDeleted' => $this->entry->trashed(),
            'kind' => EntryPresentation::kind($this->entry),
        ]);
    }
}
