<?php

namespace App\Livewire\Profile;

use App\Enums\ChangeStatus;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Models\User;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContributionsList extends Component
{
    use WithPagination;

    /**
     * The user whose contributions staff are looking at, or null for the signed-in user's own.
     *
     * @var User|null $user
     */
    #[Locked]
    public ?User $user = null;

    /**
     * Prepare the component.
     *
     * @param User|null $user
     *
     * @return void
     */
    public function mount(?User $user = null): void
    {
        if ($user !== null && $user->id !== auth()->id()) {
            abort_unless(auth()->user()?->can('edit-catalog'), 403);
            $this->user = $user;
        }
    }

    /**
     * Take back one of the person's changes waiting for review.
     *
     * @param ContributionService $contributionService
     * @param int                 $changeID
     *
     * @return void
     */
    public function withdraw(ContributionService $contributionService, int $changeID): void
    {
        $user = auth()->user();
        abort_if($user === null || $this->user !== null, 403);

        $this->resetErrorBag();

        try {
            $contributionService->withdrawChange(ContributionChange::findOrFail($changeID), $user);
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('contributions', $exception->getMessage());
        }
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $contributions = Contribution::where('user_id', '=', $this->user?->id ?? auth()->id())
            ->whereNull('import_run_id')
            ->with(['fieldChanges'])
            ->orderByDesc('id')
            ->paginate(25);

        foreach ($contributions as $contribution) {
            $contribution->fieldChanges->each->setRelation('contribution', $contribution);
        }

        $viewer = auth()->user();

        return view('livewire.profile.contributions-list', [
            'contributions' => $contributions,
            'formatter' => ContributionFormatter::forChanges($contributions->getCollection()->flatMap->fieldChanges->values()),
            'pendingStatus' => ChangeStatus::Pending,
            'canWithdraw' => $this->user === null,
            'progress' => $this->user === null && $viewer !== null && !$viewer->can('edit-catalog') ? app(ContributionService::class)->contributorProgress($viewer) : null,
        ]);
    }
}
