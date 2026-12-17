<?php

namespace App\Livewire\Staff;

use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Models\TimeoutAppeal;
use App\Services\TimeoutService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class TimeoutAppeals extends Component
{
    use WithPagination;

    /**
     * The most appeals a page lists.
     *
     * @var int
     */
    const int PER_PAGE = 20;

    /**
     * The replies being written.
     *
     * @var array $responses
     */
    public array $responses = [];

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
     * The appeals with the unanswered ones first.
     *
     * @return Paginator
     */
    #[Computed]
    public function appeals(): Paginator
    {
        return TimeoutAppeal::with([
            'respondedBy:id,username',
            'timeout' => fn ($query) => $query->with(['user:id,username,slug', 'issuedBy:id,username']),
        ])
            ->orderByRaw('responded_at IS NOT NULL')
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);
    }

    /**
     * Answer the appeal and end the timeout.
     *
     * @param int            $appealID
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function revoke(int $appealID, TimeoutService $timeoutService): void
    {
        $this->answer($appealID, true, $timeoutService);
    }

    /**
     * Answer the appeal and keep the timeout.
     *
     * @param int            $appealID
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function keep(int $appealID, TimeoutService $timeoutService): void
    {
        $this->answer($appealID, false, $timeoutService);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.timeout-appeals');
    }

    /**
     * Save the reply to an appeal.
     *
     * @param int            $appealID
     * @param bool           $isRevoking
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    private function answer(int $appealID, bool $isRevoking, TimeoutService $timeoutService): void
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can('moderate'), 403);

        $this->resetErrorBag();
        $response = trim((string) ($this->responses[$appealID] ?? ''));
        $validator = Validator::make(['response' => $response], [
            'response' => ['required', 'string', 'max:2000'],
        ], [
            'response.required' => __('Write a reply to the appeal.'),
        ]);

        if ($validator->fails()) {
            $this->addError('responses.' . $appealID, $validator->errors()->first());
            return;
        }

        $appeal = TimeoutAppeal::with('timeout.user')->whereNull('responded_at')->findOrFail($appealID);

        if ($appeal->timeout?->user_id === $staffMember->id) {
            $this->addError('responses.' . $appealID, __('Another staff member has to answer your own appeal.'));
            return;
        }

        DB::transaction(function () use ($appeal, $response, $isRevoking, $staffMember, $timeoutService) {
            $appeal->update([
                'response' => $response,
                'responded_by_id' => $staffMember->id,
                'responded_at' => now(),
            ]);

            $wasRevoked = $isRevoking && $appeal->timeout?->user !== null && $timeoutService->revoke($appeal->timeout->user, $staffMember);
            StaffAction::record(StaffActionKind::AnswerAppeal, $appeal, $staffMember, ['user_id' => (int) $appeal->timeout?->user_id, 'revoked' => $wasRevoked]);
        });

        unset($this->responses[$appealID], $this->appeals);
    }
}
