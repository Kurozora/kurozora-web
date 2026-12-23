<?php

namespace App\Livewire\Staff;

use App\Models\StaffAction;
use App\Services\StaffLogService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StaffLog extends Component
{
    use WithPagination;

    /**
     * The most actions a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 50;

    /**
     * The kind of action listed, or every kind when empty.
     *
     * @var string $action
     */
    #[Url]
    public string $action = '';

    /**
     * The username of the staff member whose actions are listed.
     *
     * @var string $username
     */
    #[Url]
    public string $username = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('administer'), 403);
    }

    /**
     * Start from the first page when a filter changes.
     *
     * @return void
     */
    public function updated(): void
    {
        $this->resetPage();
    }

    /**
     * The names of the kinds of actions by value.
     *
     * @return array
     */
    #[Computed]
    public function actionNames(): array
    {
        return app(StaffLogService::class)->actionNames();
    }

    /**
     * The actions matching the filters, newest first.
     *
     * @return Paginator
     */
    #[Computed]
    public function actions(): Paginator
    {
        return app(StaffLogService::class)->actions($this->action, $this->username)->simplePaginate(self::PER_PAGE);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $staffLogService = app(StaffLogService::class);

        return view('livewire.staff.staff-log', [
            'subjectOf' => fn (StaffAction $staffAction) => $staffLogService->subject($staffAction),
            'detailsOf' => fn (StaffAction $staffAction) => $staffLogService->details($staffAction),
        ]);
    }
}
