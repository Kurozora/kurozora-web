<?php

namespace App\Livewire\Staff;

use App\Models\Report;
use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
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
        return app(ModerationService::class)
            ->reportGroups($this->isShowingResolved)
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
        return app(ModerationService::class)->reportsOf(collect($this->groups->items()), $this->isShowingResolved);
    }

    /**
     * The reported items on the page as cards.
     *
     * @return array
     */
    #[Computed]
    public function cards(): array
    {
        return ModeratedItemCards::make(app(ModerationService::class)->reportedItems(collect($this->groups->items())));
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

        app(ModerationService::class)->dismissReports($reportableType, $reportableID, auth()->user());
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

        $reports = app(ModerationService::class)->openReportsOf($reportableType, $reportableID);
        abort_if($reports->isEmpty(), 404);

        $item = $reports->first()->reportable()->withoutGlobalScopes()->first();
        abort_if($item === null, 404);

        app(ModerationService::class)->replaceText($item, $text, auth()->user());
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

        app(ModerationService::class)->removeReported($reportableType, $reportableID, auth()->user());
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
        return ModerationService::reasonOf($report);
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
     * Forget the page's lists after a change.
     *
     * @return void
     */
    private function forgetPage(): void
    {
        unset($this->groups, $this->reports, $this->cards);
    }
}
