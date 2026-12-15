<?php

namespace App\Livewire\Anime;

use App\Enums\ContributionStatus;
use App\Enums\MediaCollection;
use App\Enums\TitleDeletionReason;
use App\Models\Anime;
use App\Models\Contribution;
use App\Models\TitleDuplicate;
use App\Services\ContributionService;
use App\Support\EntryPresentation;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TitleDeletion extends Component
{
    use ConfirmsIdentity;

    /**
     * The number of titles a search lists.
     *
     * @var int
     */
    const int SEARCH_LIMIT = 6;

    /**
     * The anime to delete.
     *
     * @var Anime $anime
     */
    #[Locked]
    public Anime $anime;

    /**
     * Whether the delete dialog is open.
     *
     * @var bool $isDeleting
     */
    public bool $isDeleting = false;

    /**
     * Why the anime is deleted.
     *
     * @var int|null $reason
     */
    public ?int $reason = null;

    /**
     * The search for the titles the anime duplicates.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The IDs of the titles the anime duplicates.
     *
     * @var int[] $keeperIDs
     */
    #[Locked]
    public array $keeperIDs = [];

    /**
     * Why the anime is deleted, in the staff member's words.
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
     * @param Anime $anime
     *
     * @return void
     */
    public function mount(Anime $anime): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);

        $this->anime = $anime;
    }

    /**
     * The delete waiting to apply to the anime.
     *
     * @return Contribution|null
     */
    #[Computed]
    public function pendingDelete(): ?Contribution
    {
        return app(ContributionService::class)->pendingDelete($this->anime)?->load(['user:id,username', ...TitleDuplicate::withKeepers()]);
    }

    /**
     * The titles matching the search.
     *
     * @return array Each title's name, detail line and poster by ID.
     */
    #[Computed]
    public function matches(): array
    {
        return EntryPresentation::titleMatches(Anime::class, $this->search, [$this->anime->id], self::SEARCH_LIMIT);
    }

    /**
     * The titles the anime duplicates, in the order they were picked.
     *
     * @return EloquentCollection
     */
    #[Computed]
    public function keepers(): EloquentCollection
    {
        $keepers = Anime::withoutGlobalScopes()
            ->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])
            ->whereKey($this->keeperIDs)
            ->get()
            ->keyBy('id');

        return new EloquentCollection(array_values(array_filter(array_map(fn (int $keeperID) => $keepers->get($keeperID), $this->keeperIDs))));
    }

    /**
     * Ask for a reason, a note and confirmation before deleting.
     *
     * @return void
     */
    #[On('start-title-deletion')]
    public function startDelete(): void
    {
        $this->resetErrorBag();
        $this->reason = null;
        $this->search = '';
        $this->keeperIDs = [];
        $this->note = '';
        $this->password = '';
        unset($this->keepers);
        $this->dispatch('confirming-delete');
        $this->isDeleting = true;
    }

    /**
     * Add or remove a title the anime duplicates.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function toggleKeeper(int $animeID): void
    {
        if (in_array($animeID, $this->keeperIDs, true)) {
            $this->removeKeeper($animeID);
            return;
        }

        if ($this->reason !== TitleDeletionReason::Duplicate || !array_key_exists($animeID, $this->matches) || count($this->keeperIDs) >= ContributionService::DELETE_DUPLICATE_LIMIT) {
            return;
        }

        $this->keeperIDs[] = $animeID;
        $this->resetErrorBag('keepers');
        unset($this->keepers);
    }

    /**
     * Remove a title the anime duplicates.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function removeKeeper(int $animeID): void
    {
        $this->keeperIDs = array_values(array_diff($this->keeperIDs, [$animeID]));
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
            'keepers.required' => __('Add the titles this anime duplicates.'),
        ])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $contribution = $contributionService->scheduleDelete($this->anime, auth()->user(), trim($this->note), $isDuplicate ? $this->keepers->all() : []);
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isDeleting = false;

        if ($contribution->status->is(ContributionStatus::Applied)) {
            $this->redirectRoute('staff.deleted', navigate: true);
            return;
        }

        unset($this->pendingDelete);
        $this->dispatch('title-removal-changed', isPending: true);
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
        $this->dispatch('title-removal-changed', isPending: false);
    }

    /**
     * Apply a delete that waits for the owner.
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

        $this->redirectRoute('staff.deleted', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.anime.title-deletion', [
            'isOwner' => auth()->user()->isSuperAdmin(),
        ]);
    }
}
