<?php

namespace App\Livewire\Edit;

use App\Models\Anime;
use App\Models\Game;
use App\Models\LiveAction;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Studio;
use App\Services\CatalogRefreshService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class EntryRefresh extends Component
{
    /**
     * The entry being refreshed.
     *
     * @var Model $entry
     */
    #[Locked]
    public Model $entry;

    /**
     * Whether the refresh dialog is open.
     *
     * @var bool $isRefreshing
     */
    public bool $isRefreshing = false;

    /**
     * The keys of the picked sources.
     *
     * @var array $sourceKeys
     */
    public array $sourceKeys = [];

    /**
     * Prepare the component.
     *
     * @param Model $entry
     *
     * @return void
     */
    public function mount(Model $entry): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->entry = $entry;
    }

    /**
     * The sources the entry can be refreshed from.
     *
     * @return array
     */
    #[Computed]
    public function sources(): array
    {
        return app(CatalogRefreshService::class)->sources($this->entry);
    }

    /**
     * Open the refresh dialog with every available source picked.
     *
     * @return void
     */
    #[On('start-entry-refresh')]
    public function startRefresh(): void
    {
        $this->resetErrorBag();
        unset($this->sources);
        $this->sourceKeys = array_keys(array_filter($this->sources, fn (array $source) => $source['missing'] === null));
        $this->isRefreshing = true;
    }

    /**
     * Refresh the entry from the picked sources.
     *
     * @param CatalogRefreshService $catalogRefreshService
     *
     * @return void
     */
    public function refresh(CatalogRefreshService $catalogRefreshService): void
    {
        $this->resetErrorBag();

        try {
            $catalogRefreshService->refresh($this->entry, $this->sourceKeys, auth()->user());
        } catch (ValidationException $exception) {
            $this->addError('sources', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException $exception) {
            $this->addError('sources', $exception->getMessage());
            return;
        }

        session()->flash('success', __('It’s refreshing in the background. The changes show in History as they arrive.'));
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
            $this->entry instanceof Anime => route('anime.edit', $this->entry),
            $this->entry instanceof Manga => route('manga.edit', $this->entry),
            $this->entry instanceof Game => route('games.edit', $this->entry),
            $this->entry instanceof LiveAction => route('live-action.edit', $this->entry),
            $this->entry instanceof Person => route('people.edit', $this->entry),
            $this->entry instanceof Studio => route('studios.edit', $this->entry),
            default => route('characters.edit', $this->entry),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.edit.entry-refresh');
    }
}
