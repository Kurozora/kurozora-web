<?php

namespace App\Livewire\Staff;

use App\Enums\ParentalGuideReportReason;
use App\Enums\ReportReason;
use App\Enums\ReportResolution;
use App\Enums\StaffActionKind;
use App\Models\FeedMessage;
use App\Models\MediaRating;
use App\Models\ParentalGuideEntry;
use App\Models\Report;
use App\Models\StaffAction;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class ReportQueue extends Component
{
    use WithPagination;

    /**
     * The most reports a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 25;

    /**
     * Whether the page lists the resolved reports.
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
     * The reports of the list.
     *
     * @return Paginator
     */
    #[Computed]
    public function reports(): Paginator
    {
        return Report::with([
            'user:id,username,slug',
            'resolvedBy:id,username',
            'reportable' => fn (MorphTo $morphTo) => $morphTo->withoutGlobalScopes()->morphWith([
                MediaRating::class => ['user:id,username,slug', 'model' => fn ($query) => $query->withoutGlobalScopes()],
                FeedMessage::class => ['user:id,username,slug'],
                ParentalGuideEntry::class => ['user:id,username,slug'],
            ]),
        ])
            ->when($this->isShowingResolved, fn ($query) => $query->whereNotNull('resolved_at')->orderByDesc('resolved_at'), fn ($query) => $query->whereNull('resolved_at'))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * Close the report and keep what it reported.
     *
     * @param int $reportID
     *
     * @return void
     */
    public function dismiss(int $reportID): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $report = Report::whereNull('resolved_at')->findOrFail($reportID);
        $this->resolve(collect([$report]), ReportResolution::Dismissed);
        StaffAction::record(StaffActionKind::DismissReport, $report, auth()->user(), ['reportable_type' => $report->reportable_type, 'reportable_id' => (int) $report->reportable_id]);
        unset($this->reports);
    }

    /**
     * Remove what the report is about and close every open report of it.
     *
     * @param int $reportID
     *
     * @return void
     */
    public function remove(int $reportID): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $report = Report::whereNull('resolved_at')->findOrFail($reportID);

        DB::transaction(function () use ($report) {
            $reportable = $report->reportable()->withoutGlobalScopes()->first();
            $reportable?->delete();
            $this->resolve(
                Report::whereNull('resolved_at')
                    ->where('reportable_type', '=', $report->reportable_type)
                    ->where('reportable_id', '=', $report->reportable_id)
                    ->get(),
                ReportResolution::Removed
            );
        });

        unset($this->reports);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.report-queue', [
            'reasonOf' => fn (Report $report) => match (true) {
                ReportReason::hasValue($report->reason_key) => ReportReason::getDescription($report->reason_key),
                ParentalGuideReportReason::hasValue($report->reason_key) => ParentalGuideReportReason::getDescription($report->reason_key),
                default => (string) $report->reason_key,
            },
            'kindOf' => fn (?Model $reportable) => match (true) {
                $reportable instanceof MediaRating => __('Review'),
                $reportable instanceof FeedMessage => __('Feed Message'),
                $reportable instanceof ParentalGuideEntry => __('Parental Guide Entry'),
                default => __('Removed'),
            },
            'textOf' => fn (?Model $reportable) => match (true) {
                $reportable instanceof MediaRating => (string) $reportable->description,
                $reportable instanceof FeedMessage => (string) $reportable->content,
                $reportable instanceof ParentalGuideEntry => (string) $reportable->reason,
                default => '',
            },
        ]);
    }

    /**
     * Mark the reports resolved.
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
