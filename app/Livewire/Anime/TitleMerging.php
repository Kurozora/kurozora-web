<?php

namespace App\Livewire\Anime;

use App\Enums\MediaCollection;
use App\Models\Anime;
use App\Models\TitleMerge;
use App\Services\TitleMergeService;
use App\Support\EntryPresentation;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TitleMerging extends Component
{
    use ConfirmsIdentity;

    /**
     * The number of titles a search lists.
     *
     * @var int
     */
    const int SEARCH_LIMIT = 6;

    /**
     * The anime to merge away.
     *
     * @var Anime $anime
     */
    #[Locked]
    public Anime $anime;

    /**
     * Whether the merge dialog is open.
     *
     * @var bool $isMerging
     */
    public bool $isMerging = false;

    /**
     * The search for the title that stays.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The ID of the title that stays.
     *
     * @var int|null $keeperID
     */
    #[Locked]
    public ?int $keeperID = null;

    /**
     * Why the anime is merged.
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
     * The merge waiting to apply to the anime.
     *
     * @return TitleMerge|null
     */
    #[Computed]
    public function pendingMerge(): ?TitleMerge
    {
        return app(TitleMergeService::class)->pendingMerge($this->anime);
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
     * The title that stays.
     *
     * @return Anime|null
     */
    #[Computed]
    public function keeper(): ?Anime
    {
        return $this->keeperID === null
            ? null
            : Anime::withoutGlobalScopes()->with(['translation', ...EntryPresentation::withImages(MediaCollection::Poster)])->find($this->keeperID);
    }

    /**
     * What the merge would do.
     *
     * @return array|null
     */
    #[Computed]
    public function plan(): ?array
    {
        return $this->keeper === null ? null : app(TitleMergeService::class)->plan($this->anime, $this->keeper);
    }

    /**
     * Ask which title stays before merging.
     *
     * @return void
     */
    #[On('start-title-merge')]
    public function startMerge(): void
    {
        $this->resetErrorBag();
        $this->search = '';
        $this->keeperID = null;
        $this->note = '';
        $this->password = '';
        $this->dispatch('confirming-merge');
        $this->isMerging = true;
    }

    /**
     * Pick the title that stays.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function pickKeeper(int $animeID): void
    {
        if (!array_key_exists($animeID, $this->matches)) {
            return;
        }

        $this->keeperID = $animeID;
        unset($this->keeper, $this->plan);
    }

    /**
     * Remove the title that stays.
     *
     * @return void
     */
    public function clearKeeper(): void
    {
        $this->keeperID = null;
        unset($this->keeper, $this->plan);
    }

    /**
     * Schedule the merge once the staff member confirmed it's them.
     *
     * @param TitleMergeService $titleMergeService
     *
     * @return void
     * @throws ValidationException
     */
    public function merge(TitleMergeService $titleMergeService): void
    {
        $this->resetErrorBag();

        Validator::make(['keeper' => $this->keeperID, 'note' => $this->note], [
            'keeper' => ['required'],
            'note' => ['required', 'string', 'max:1000'],
        ], [], ['keeper' => __('title that stays')])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $merge = $titleMergeService->scheduleMerge($this->anime, $this->keeper, auth()->user(), trim($this->note));
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isMerging = false;

        if ($merge->applied_at !== null) {
            $this->redirectRoute('anime.edit', $this->keeper, navigate: true);
            return;
        }

        unset($this->pendingMerge);
        $this->dispatch('title-removal-changed', isPending: true);
    }

    /**
     * Withdraw or reject the waiting merge.
     *
     * @param TitleMergeService $titleMergeService
     *
     * @return void
     */
    public function cancelMerge(TitleMergeService $titleMergeService): void
    {
        if ($this->pendingMerge === null) {
            return;
        }

        try {
            $titleMergeService->cancelMerge($this->pendingMerge, auth()->user());
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('cancel', $exception->getMessage());
            return;
        }

        unset($this->pendingMerge);
        $this->dispatch('title-removal-changed', isPending: false);
    }

    /**
     * Apply a merge that waits for the owner.
     *
     * @param TitleMergeService $titleMergeService
     *
     * @return void
     */
    public function approveMerge(TitleMergeService $titleMergeService): void
    {
        $pendingMerge = $this->pendingMerge;

        if ($pendingMerge === null) {
            return;
        }

        try {
            $titleMergeService->approveMerge($pendingMerge, auth()->user());
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('cancel', $exception->getMessage());
            return;
        }

        $this->redirectRoute('anime.edit', $pendingMerge->keeper(), navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.anime.title-merging', [
            'isOwner' => auth()->user()->isSuperAdmin(),
        ]);
    }
}
