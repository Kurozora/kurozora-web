<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\ParentalGuideReportReason;
use App\Enums\ReportReason;
use App\Enums\ReportResolution;
use App\Enums\StaffActionKind;
use App\Models\Report;
use App\Models\StaffAction;
use App\Support\EntryPresentation;
use App\Support\ModeratedItemCards;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ReportQueue extends Component
{
    use WithPagination;

    /**
     * The most reported items a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 15;

    /**
     * Whether the page lists resolved reports.
     *
     * @var bool $isShowingResolved
     */
    public bool $isShowingResolved = false;

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);
    }

    /**
     * Start from the first page when the list changes.
     *
     * @return void
     */
    public function updatedIsShowingResolved(): void
    {
        $this->resetPage();
    }

    /**
     * The reported items, most recently reported first.
     *
     * @return Paginator
     */
    #[Computed]
    public function groups(): Paginator
    {
        return Report::query()
            ->select(['reportable_type', 'reportable_id'])
            ->selectRaw('MAX(id) as latest_report_id, COUNT(*) as reports_count')
            ->when($this->isShowingResolved, fn ($query) => $query->whereNotNull('resolved_at'), fn ($query) => $query->whereNull('resolved_at'))
            ->groupBy(['reportable_type', 'reportable_id'])
            ->orderByDesc('latest_report_id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * The reports of the items on the page, with their reporters.
     *
     * @return Collection
     */
    #[Computed]
    public function reports(): Collection
    {
        $groups = collect($this->groups->items());

        if ($groups->isEmpty()) {
            return new Collection;
        }

        return Report::query()
            ->with([
                'user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'resolvedBy:id,username',
            ])
            ->where(function ($query) use ($groups) {
                foreach ($groups as $group) {
                    $query->orWhere(fn ($query) => $query->where('reportable_type', '=', $group->reportable_type)->where('reportable_id', '=', $group->reportable_id));
                }
            })
            ->when($this->isShowingResolved, fn ($query) => $query->whereNotNull('resolved_at'), fn ($query) => $query->whereNull('resolved_at'))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The reported items on the page as cards.
     *
     * @return array
     */
    #[Computed]
    public function cards(): array
    {
        $items = collect($this->groups->items())
            ->groupBy('reportable_type')
            ->flatMap(function ($groups, string $modelClass) {
                if (!class_exists($modelClass)) {
                    return [];
                }

                return $modelClass::withoutGlobalScopes()
                    ->with(ModeratedItemCards::eagerLoads($modelClass))
                    ->whereKey($groups->pluck('reportable_id')->all())
                    ->get();
            });

        return ModeratedItemCards::make($items);
    }

    /**
     * Keep a reported item and close its open reports.
     *
     * @param string $reportableType
     * @param int    $reportableID
     *
     * @return void
     */
    public function dismiss(string $reportableType, int $reportableID): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $reports = $this->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        DB::transaction(function () use ($reports, $reportableType, $reportableID) {
            $this->resolve($reports, ReportResolution::Dismissed);
            StaffAction::record(StaffActionKind::DismissReport, $reports->first(), auth()->user(), ['reportable_type' => $reportableType, 'reportable_id' => $reportableID, 'reports' => $reports->count()]);
        });

        $this->forgetPage();
    }

    /**
     * Replace the text of a reported item.
     *
     * @param string $reportableType
     * @param int    $reportableID
     * @param string $text
     *
     * @return bool
     *
     * @throws ValidationException
     */
    public function saveText(string $reportableType, int $reportableID, string $text): bool
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $reports = $this->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        $item = $reports->first()->reportable()->withoutGlobalScopes()->first();
        abort_if($item === null, 404);

        ModeratedItemCards::replaceText($item, $text, auth()->user());
        $this->forgetPage();

        return true;
    }

    /**
     * Delete a reported item and close its open reports.
     *
     * @param string $reportableType
     * @param int    $reportableID
     *
     * @return void
     */
    public function remove(string $reportableType, int $reportableID): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $reports = $this->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        DB::transaction(function () use ($reports) {
            $reports->first()->reportable()->withoutGlobalScopes()->first()?->delete();
            $this->resolve($reports, ReportResolution::Removed);
        });

        $this->forgetPage();
    }

    /**
     * The name of a report's reason.
     *
     * @param Report $report
     *
     * @return string
     */
    public function reasonOf(Report $report): string
    {
        return match (true) {
            ReportReason::hasValue($report->reason_key) => ReportReason::getDescription($report->reason_key),
            ParentalGuideReportReason::hasValue($report->reason_key) => ParentalGuideReportReason::getDescription($report->reason_key),
            default => (string) $report->reason_key,
        };
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.report-queue', [
            'reportsOf' => fn (Model $group) => $this->reports->where('reportable_type', '=', $group->reportable_type)->where('reportable_id', '=', $group->reportable_id)->values(),
        ]);
    }

    /**
     * The open reports of an item.
     *
     * @param string $reportableType
     * @param int    $reportableID
     *
     * @return Collection
     */
    private function openReportsOf(string $reportableType, int $reportableID): Collection
    {
        return Report::whereNull('resolved_at')
            ->where('reportable_type', '=', $reportableType)
            ->where('reportable_id', '=', $reportableID)
            ->get();
    }

    /**
     * Forget the page's lists after a change.
     *
     * @return void
     */
    private function forgetPage(): void
    {
        unset($this->groups, $this->reports, $this->cards);
    }

    /**
     * Close the reports with a resolution.
     *
     * @param iterable $reports
     * @param int      $resolution
     *
     * @return void
     */
    private function resolve(iterable $reports, int $resolution): void
    {
        foreach ($reports as $report) {
            $report->update([
                'resolution' => $resolution,
                'resolved_by_id' => auth()->id(),
                'resolved_at' => now(),
            ]);
        }
    }
}
