<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Models\ImportRun;
use App\Services\CatalogImportService;
use App\Support\EntryPresentation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class CatalogImports extends Component
{
    /**
     * The most recent imports the page lists.
     *
     * @var int
     */
    const int RECENT_LIMIT = 30;

    /**
     * The key of the picked import.
     *
     * @var string $importKey
     */
    public string $importKey = 'anime';

    /**
     * The values of the import's inputs.
     *
     * @var array $values
     */
    public array $values = [];

    /**
     * Prepare the component.
     *
     * @param CatalogImportService $catalogImportService
     *
     * @return void
     */
    public function mount(CatalogImportService $catalogImportService): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);

        $this->values = $catalogImportService->startingValues();
    }

    /**
     * The imports the staff member can start.
     *
     * @return array
     */
    #[Computed]
    public function imports(): array
    {
        return app(CatalogImportService::class)->importsFor(auth()->user());
    }

    /**
     * Whether the import values differ from the ones the page started with.
     *
     * @return bool
     */
    #[Computed]
    public function hasUnsavedChanges(): bool
    {
        return $this->values != app(CatalogImportService::class)->startingValues();
    }

    /**
     * The picked import.
     *
     * @return array
     */
    #[Computed]
    public function import(): array
    {
        return $this->imports[$this->importKey] ?? reset($this->imports);
    }

    /**
     * The most recent imports.
     *
     * @return Collection
     */
    #[Computed]
    public function recentRuns(): Collection
    {
        return ImportRun::with(['startedBy' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile))])
            ->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)
            ->get();
    }

    /**
     * Keep the picked import to one the staff member can start.
     *
     * @return void
     */
    public function updatedImportKey(): void
    {
        if (!array_key_exists($this->importKey, $this->imports)) {
            $this->importKey = (string) array_key_first($this->imports);
        }

        $this->resetErrorBag();
        unset($this->import);
    }

    /**
     * Start the picked import.
     *
     * @param CatalogImportService $catalogImportService
     *
     * @return void
     */
    public function start(CatalogImportService $catalogImportService): void
    {
        $this->resetErrorBag();

        try {
            $catalogImportService->start($this->importKey, $this->values, auth()->user());
        } catch (ValidationException $exception) {
            $this->addError('import', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException $exception) {
            $this->addError('import', $exception->getMessage());
            return;
        }

        session()->flash('success', __('The import started. It shows under Recent Imports once it runs.'));
        $this->redirectRoute('staff.imports', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.catalog-imports');
    }
}
