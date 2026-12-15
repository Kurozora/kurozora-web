<?php

namespace App\Livewire\Anime;

use App\Enums\ContributionStatus;
use App\Models\Anime;
use App\Models\Contribution;
use App\Services\ContributionService;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TitleDeletion extends Component
{
    use ConfirmsIdentity;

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
        return app(ContributionService::class)->pendingDelete($this->anime)?->load('user:id,username');
    }

    /**
     * Ask for a note and confirmation before deleting.
     *
     * @return void
     */
    public function startDelete(): void
    {
        $this->resetErrorBag();
        $this->note = '';
        $this->password = '';
        $this->dispatch('confirming-delete');
        $this->isDeleting = true;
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

        Validator::make(['note' => $this->note], [
            'note' => ['required', 'string', 'max:1000'],
        ])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $contribution = $contributionService->scheduleDelete($this->anime, auth()->user(), trim($this->note));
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
