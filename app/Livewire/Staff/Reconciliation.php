<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\ReconciliationRow;
use App\Models\ReconciliationRun;
use App\Models\ReconciliationUserImpact;
use App\Models\StaffAction;
use App\Models\StoreProduct;
use App\Models\User;
use App\Services\ReconciliationImpactService;
use App\Support\EntryPresentation;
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
            $this->runID = (string) (ReconciliationRun::max('id') ?? '');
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
        return ReconciliationRun::orderByDesc('id')->get(['id', 'source', 'environment', 'started_at', 'completed_at']);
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
        return $this->run === null ? new Collection : ReconciliationUserImpact::where('reconciliation_run_id', '=', $this->run->id)->orderBy('id')->get();
    }

    /**
     * The accounts of the people in the impacts by UUID.
     *
     * @return Collection
     */
    #[Computed]
    public function impactUsers(): Collection
    {
        return User::whereIn('uuid', $this->impacts->pluck('user_id'))->with(EntryPresentation::withImages(MediaCollection::Profile))->get(['id', 'uuid', 'username', 'slug'])->keyBy('uuid');
    }

    /**
     * The accounts of the people in the rows on the page by UUID.
     *
     * @return Collection
     */
    #[Computed]
    public function rowUsers(): Collection
    {
        $userIDs = collect($this->rows?->items() ?? [])->pluck('user_id')->filter()->unique();

        return User::whereIn('uuid', $userIDs)->with(EntryPresentation::withImages(MediaCollection::Profile))->get(['id', 'uuid', 'username', 'slug'])->keyBy('uuid');
    }

    /**
     * The names of the store products by product ID.
     *
     * @return array
     */
    #[Computed]
    public function productNames(): array
    {
        return StoreProduct::pluck('name', 'product_id')->all();
    }

    /**
     * The run's rows of the status.
     *
     * @return Paginator|null
     */
    #[Computed]
    public function rows(): ?Paginator
    {
        if ($this->run === null) {
            return null;
        }

        return ReconciliationRow::where('reconciliation_run_id', '=', $this->run->id)
            ->where('status', '=', $this->rowStatus)
            ->orderBy('id')
            ->simplePaginate(self::PER_PAGE, ['id', 'source', 'user_id', 'original_transaction_id', 'transaction_id', 'product_id', 'notification_uuid', 'status', 'payload']);
    }

    /**
     * The names of the row statuses.
     *
     * @return array
     */
    #[Computed]
    public function statusNames(): array
    {
        return [
            ReconciliationRow::STATUS_MISSING => __('Missing Here'),
            ReconciliationRow::STATUS_ORPHAN => __('Only Here'),
            ReconciliationRow::STATUS_PRESENT => __('In Both'),
        ];
    }

    /**
     * Apply a person's missing transactions.
     *
     * @param int                         $impactID
     * @param ReconciliationImpactService $reconciliationImpactService
     *
     * @return void
     */
    public function apply(int $impactID, ReconciliationImpactService $reconciliationImpactService): void
    {
        abort_unless(auth()->user()?->can('manage-store'), 403);

        $impact = ReconciliationUserImpact::findOrFail($impactID);
        $isApplied = $reconciliationImpactService->apply($impact);
        $impact->refresh();
        StaffAction::record(StaffActionKind::ApplyReconciliationImpact, $impact, auth()->user(), [
            'applied' => $isApplied,
            'count' => $impact->applied_count,
            'error' => $impact->applied_error,
        ]);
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
