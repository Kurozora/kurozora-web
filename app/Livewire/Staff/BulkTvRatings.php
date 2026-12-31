<?php

namespace App\Livewire\Staff;

use App\Enums\ChartKind;
use App\Services\StaffCatalogService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class BulkTvRatings extends Component
{
    /**
     * The most titles the filters list.
     *
     * @var int
     */
    const int MATCH_LIMIT = StaffCatalogService::TV_RATING_MATCH_LIMIT;

    /**
     * The most titles one update changes.
     *
     * @var int
     */
    const int UPDATE_LIMIT = StaffCatalogService::TV_RATING_UPDATE_LIMIT;

    /**
     * The kind of titles.
     *
     * @var string $kind
     */
    public string $kind = 'anime';

    /**
     * The search for titles by name.
     *
     * @var string $search
     */
    public string $search = '';

    /**
     * The year the titles started in.
     *
     * @var string $year
     */
    public string $year = '';

    /**
     * Whether the titles are NSFW, or empty for any.
     *
     * @var string $nsfw
     */
    public string $nsfw = '';

    /**
     * The TV rating the titles have now, or empty for any.
     *
     * @var string $currentTvRating
     */
    public string $currentTvRating = '';

    /**
     * The IDs of the picked titles.
     *
     * @var array $pickedIDs
     */
    public array $pickedIDs = [];

    /**
     * The TV rating the picked titles get.
     *
     * @var string $tvRating
     */
    public string $tvRating = '';

    /**
     * Why the TV rating changes.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('edit-catalog'), 403);
    }

    /**
     * The TV ratings keyed by ID.
     *
     * @return array
     */
    #[Computed]
    public function tvRatings(): array
    {
        return app(StaffCatalogService::class)->tvRatingNames();
    }

    /**
     * Whether a filter is set.
     *
     * @return bool
     */
    #[Computed]
    public function isFiltered(): bool
    {
        return app(StaffCatalogService::class)->isTvRatingSearchFiltered($this->search, $this->year, $this->nsfw, $this->currentTvRating);
    }

    /**
     * The titles matching the filters.
     *
     * @return Collection
     */
    #[Computed]
    public function matches(): Collection
    {
        return app(StaffCatalogService::class)->tvRatingMatches($this->kind, $this->search, $this->year, $this->nsfw, $this->currentTvRating);
    }

    /**
     * Start over with another kind.
     *
     * @return void
     */
    public function updatedKind(): void
    {
        if (!in_array($this->kind, StaffCatalogService::TV_RATING_KINDS, true)) {
            $this->kind = 'anime';
        }

        $this->pickedIDs = [];
        $this->resetErrorBag();
    }

    /**
     * Pick every title the filters list.
     *
     * @return void
     */
    public function pickAllShown(): void
    {
        $this->pickedIDs = collect($this->pickedIDs)
            ->merge($this->matches->modelKeys())
            ->map(fn (mixed $id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Unpick every title.
     *
     * @return void
     */
    public function clearPicks(): void
    {
        $this->pickedIDs = [];
    }

    /**
     * Give the picked titles the TV rating.
     *
     * @return void
     */
    public function apply(): void
    {
        $this->resetErrorBag();

        try {
            $count = app(StaffCatalogService::class)->applyTvRating($this->kind, $this->pickedIDs, $this->tvRating, $this->note, auth()->user());
        } catch (ValidationException $exception) {
            $this->addError('apply', collect($exception->errors())->flatten()->first());
            return;
        } catch (AuthorizationException $exception) {
            $this->addError('apply', $exception->getMessage());
            return;
        }

        session()->flash('success', trans_choice('{0} Every picked title already had that TV rating.|{1} 1 title got the new TV rating.|[2,*] :count titles got the new TV rating.', $count));
        $this->redirectRoute('staff.tv-ratings', navigate: true);
    }

    /**
     * Whether titles, a TV rating or a note are picked but not applied.
     *
     * @return bool
     */
    #[Computed]
    public function hasUnsavedChanges(): bool
    {
        return !empty($this->pickedIDs) || $this->tvRating !== '' || trim($this->note) !== '';
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $dateColumn = app(StaffCatalogService::class)->dateColumnOf($this->kind);

        return view('livewire.staff.bulk-tv-ratings', [
            'libraryKind' => ChartKind::libraryKind($this->kind),
            'yearOf' => fn (Model $title) => $title->getAttribute($dateColumn)?->format('Y'),
        ]);
    }
}
