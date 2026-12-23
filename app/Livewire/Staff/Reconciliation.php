<?php

namespace App\Livewire\Staff;

use App\Models\ReconciliationRow;
use App\Models\ReconciliationRun;
use App\Services\StaffReconciliationService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Reconciliation extends Component
{
    use WithPagination;

    /**
     * The most rows a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The ID of the run shown.
     *
     * @var string $runID
     */
    #[Url(as: 'run')]
    public string $runID = '';

    /**
     * The status of the rows listed.
     *
     * @var string $rowStatus
     */
    #[Url(as: 'status')]
    public string $rowStatus = ReconciliationRow::STATUS_MISSING;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('manage-store'), 403);

        if ($this->runID === '') {
            $this->runID = (string) (app(StaffReconciliationService::class)->latestRunID() ?? '');
        }
    }

    /**
     * Start from the first page when the filters change.
     *
     * @return void
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * Every run, newest first.
     *
     * @return Collection
     */
    #[Computed]
    public function runs(): Collection
    {
        return app(StaffReconciliationService::class)->runs();
    }

    /**
     * The run shown.
     *
     * @return ReconciliationRun|null
     */
    #[Computed]
    public function run(): ?ReconciliationRun
    {
        return ctype_digit($this->runID) ? ReconciliationRun::find((int) $this->runID) : null;
    }

    /**
     * The people whose entitlements the run's missing transactions change.
     *
     * @return Collection
     */
    #[Computed]
    public function impacts(): Collection
    {
        return $this->run === null ? new Collection : app(StaffReconciliationService::class)->impacts($this->run);
    }

    /**
     * The accounts of the people in the impacts by UUID.
     *
     * @return Collection
     */
    #[Computed]
    public function impactUsers(): Collection
    {
        return app(StaffReconciliationService::class)->usersByUUID($this->impacts->pluck('user_id'));
    }

    /**
     * The accounts of the people in the rows on the page by UUID.
     *
     * @return Collection
     */
    #[Computed]
    public function rowUsers(): Collection
    {
        return app(StaffReconciliationService::class)->usersByUUID(collect($this->rows?->items() ?? [])->pluck('user_id'));
    }

    /**
     * The names of the store products by product ID.
     *
     * @return array
     */
    #[Computed]
    public function productNames(): array
    {
        return app(StaffReconciliationService::class)->productNames();
    }

    /**
     * The run's rows of the status.
     *
     * @return Paginator|null
     */
    #[Computed]
    public function rows(): ?Paginator
    {
        return $this->run === null ? null : app(StaffReconciliationService::class)->rows($this->run, $this->rowStatus)->simplePaginate(self::PER_PAGE);
    }

    /**
     * The names of the row statuses.
     *
     * @return array
     */
    #[Computed]
    public function statusNames(): array
    {
        return app(StaffReconciliationService::class)->statusNames();
    }

    /**
     * Apply a person's missing transactions.
     *
     * @param int $impactID
     *
     * @return void
     */
    public function apply(int $impactID): void
    {
        app(StaffReconciliationService::class)->apply($impactID, auth()->user());
        unset($this->impacts);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.reconciliation');
    }
}
