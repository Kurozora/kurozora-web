<?php

namespace App\Livewire\Edit;

use App\Models\Chapter;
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
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class EntryMerging extends Component
{
    use ConfirmsIdentity;

    /**
     * The season or episode to merge away.
     *
     * @var Model $entry
     */
    #[Locked]
    public Model $entry;

    /**
     * Whether the merge dialog is open.
     *
     * @var bool $isMerging
     */
    public bool $isMerging = false;

    /**
     * The search for the one that stays.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The ID of the one that stays.
     *
     * @var int|null $keeperID
     */
    #[Locked]
    public ?int $keeperID = null;

    /**
     * Why the entry is merged.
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
     * The merge waiting to apply to the entry.
     *
     * @return TitleMerge|null
     */
    #[Computed]
    public function pendingMerge(): ?TitleMerge
    {
        return app(TitleMergeService::class)->pendingMerge($this->entry);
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
     * The one that stays.
     *
     * @return Model|null
     */
    #[Computed]
    public function keeper(): ?Model
    {
        return $this->keeperID === null
            ? null
            : $this->entry->newQueryWithoutScopes()
                ->with(EntryPresentation::eagerLoads($this->entry))
                ->find($this->keeperID);
    }

    /**
     * What the merge would do.
     *
     * @return array|null
     */
    #[Computed]
    public function plan(): ?array
    {
        return $this->keeper === null ? null : app(TitleMergeService::class)->plan($this->entry, $this->keeper);
    }

    /**
     * Ask which one stays before merging.
     *
     * @return void
     */
    #[On('start-entry-merge')]
    public function startMerge(): void
    {
        $this->resetErrorBag();
        $this->search = '';
        $this->keeperID = null;
        $this->note = '';
        $this->password = '';
        $this->dispatch('confirming-entry-merge');
        $this->isMerging = true;
    }

    /**
     * Pick the one that stays.
     *
     * @param int $entryID
     *
     * @return void
     */
    public function pickKeeper(int $entryID): void
    {
        if (!array_key_exists($entryID, $this->matches)) {
            return;
        }

        $this->keeperID = $entryID;
        unset($this->keeper, $this->plan);
    }

    /**
     * Remove the one that stays.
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
        ], [], ['keeper' => match (EntryPresentation::kind($this->entry)) {
            'manga', 'game', 'live-action' => __('title that stays'),
            'person' => __('person that stays'),
            'character' => __('character that stays'),
            'song' => __('song that stays'),
            'season' => __('season that stays'),
            'volume' => __('volume that stays'),
            'chapter' => __('chapter that stays'),
            default => __('episode that stays'),
        }])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $merge = $titleMergeService->scheduleMerge($this->entry, $this->keeper, auth()->user(), trim($this->note));
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isMerging = false;

        if ($merge->applied_at !== null) {
            $this->redirect($this->editURL($this->keeper), navigate: true);
            return;
        }

        unset($this->pendingMerge);
        $this->dispatch('entry-removal-changed', isPending: true);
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
        $this->dispatch('entry-removal-changed', isPending: false);
    }

    /**
     * Apply the waiting merge at once as the owner.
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

        $this->redirect($this->editURL($pendingMerge->keeper()), navigate: true);
    }

    /**
     * The address of an entry's edit page.
     *
     * @param Model|null $entry
     *
     * @return string
     */
    private function editURL(?Model $entry): string
    {
        return match (true) {
            $entry instanceof Manga => route('manga.edit', $entry),
            $entry instanceof Game => route('games.edit', $entry),
            $entry instanceof LiveAction => route('live-action.edit', $entry),
            $entry instanceof Person => route('people.edit', $entry),
            $entry instanceof Character => route('characters.edit', $entry),
            $entry instanceof Season => route('seasons.edit', $entry),
            $entry instanceof Episode => route('episodes.edit', $entry),
            $entry instanceof Song => route('songs.edit', $entry),
            $entry instanceof Volume => route('volumes.edit', $entry),
            $entry instanceof Chapter => route('chapters.edit', $entry),
            default => url('/'),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.entry-merging', [
            'isOwner' => auth()->user()->isSuperAdmin(),
            'kind' => EntryPresentation::kind($this->entry),
        ]);
    }
}
