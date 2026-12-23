<?php

namespace App\Livewire\Staff\Content;

use App\Models\Anime;
use App\Services\StaffContentService;
use App\Support\StaffSubjectSearch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AppStoreEventForm extends Component
{
    /**
     * The values of the event.
     *
     * @var array $values
     */
    public array $values = [];

    /**
     * The search for the anime.
     *
     * @var string $animeSearch
     */
    public string $animeSearch = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can(StaffContentService::gateOf('app-store-events')), 403);

        $this->values = app(StaffContentService::class)->appStoreEventDefaults();
    }

    /**
     * Whether the event has values the person hasn't asked for yet.
     *
     * @return bool
     */
    #[Computed]
    public function hasUnsavedChanges(): bool
    {
        return $this->values != app(StaffContentService::class)->appStoreEventDefaults();
    }

    /**
     * The anime matching the search.
     *
     * @return array
     */
    #[Computed]
    public function animeMatches(): array
    {
        return StaffSubjectSearch::matches(Anime::class, $this->animeSearch);
    }

    /**
     * The anime picked.
     *
     * @return Anime|null
     */
    #[Computed]
    public function anime(): ?Anime
    {
        return $this->values['anime_id'] === '' ? null : Anime::withoutGlobalScopes()->find((int) $this->values['anime_id']);
    }

    /**
     * The names of the badges.
     *
     * @return array
     */
    #[Computed]
    public function badgeNames(): array
    {
        return StaffContentService::appStoreEventBadgeNames();
    }

    /**
     * The names of the locales.
     *
     * @return array
     */
    #[Computed]
    public function localeNames(): array
    {
        return StaffContentService::appStoreEventLocaleNames();
    }

    /**
     * Pick the anime and fill in its event copy and schedule.
     *
     * @param int $animeID
     *
     * @return void
     */
    public function pickAnime(int $animeID): void
    {
        $anime = Anime::withoutGlobalScopes()->find($animeID);

        if ($anime === null) {
            return;
        }

        $this->values = [...$this->values, ...app(StaffContentService::class)->appStoreEventValuesOf($anime)];
        $this->animeSearch = '';
        unset($this->anime);
    }

    /**
     * Clear the anime picked.
     *
     * @return void
     */
    public function clearAnime(): void
    {
        $this->values['anime_id'] = '';
        unset($this->anime);
    }

    /**
     * Create the event in the background.
     *
     * @return void
     */
    public function create(): void
    {
        abort_unless(auth()->user()?->can(StaffContentService::gateOf('app-store-events')), 403);

        $this->resetErrorBag();
        app(StaffContentService::class)->requestAppStoreEvent($this->values, auth()->user());

        session()->flash('success', __('The event is being created. It shows in the list once App Store Connect has it.'));
        $this->redirectRoute('staff.content.index', 'app-store-events', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.content.app-store-event-form');
    }
}
