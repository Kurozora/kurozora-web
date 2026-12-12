<?php

namespace App\Livewire\Profile;

use App\Contracts\Web\Profile\ImportsUserLibrary;
use App\Enums\ImportBehavior;
use App\Enums\ImportService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class ImportLibraryForm extends Component
{
    use WithFileUploads;

    /**
     * The component's state.
     *
     * @var array
     */
    public array $state = [];

    /**
     * Imports the export file into the user's library.
     *
     * @param ImportsUserLibrary $updater
     */
    public function importUserLibrary(ImportsUserLibrary $updater): void
    {
        $this->resetErrorBag();

        $updater->update(auth()->user(), $this->state);

        $this->dispatch('saved');
    }

    /**
     * The service selected to import from.
     *
     * @return ImportService|null
     */
    public function getImportServiceProperty(): ?ImportService
    {
        return ImportService::coerce((int) ($this->state['import_service'] ?? -1));
    }

    /**
     * The behavior selected for the import.
     *
     * @return ImportBehavior|null
     */
    public function getImportBehaviorProperty(): ?ImportBehavior
    {
        return ImportBehavior::coerce((int) ($this->state['import_behavior'] ?? -1));
    }

    /**
     * The URL of the icon shown for the selected service.
     *
     * @return string
     */
    public function getServiceIconUrlProperty(): string
    {
        return match ($this->importService?->value) {
            ImportService::MAL => versioned_asset('images/brands/MyAnimeList.svg'),
            ImportService::Kitsu => versioned_asset('images/brands/Kitsu.svg'),
            default => versioned_asset('images/icons/library.arrow.down.document.svg'),
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.import-library-form');
    }
}
