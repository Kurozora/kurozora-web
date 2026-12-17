<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Enums\StaffActionKind;
use App\Models\StaffAction;
use App\Models\TimeoutAppeal;
use App\Services\TimeoutService;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class TimeoutAppeals extends Component
{
    /**
     * The appeals the list loads at a time.
     *
     * @var int
     */
    const int PAGE_SIZE = 30;

    /**
     * Whether the list shows the waiting or the answered appeals.
     *
     * @var string $status
     */
    #[Url]
    public string $status = 'waiting';

    /**
     * The ID of the appeal shown.
     *
     * @var int|null $appealID
     */
    #[Url(as: 'appeal')]
    public ?int $appealID = null;

    /**
     * The most appeals the list shows.
     *
     * @var int $limit
     */
    public int $limit = self::PAGE_SIZE;

    /**
     * The reply to the appeal shown.
     *
     * @var string $response
     */
    public string $response = '';

    /**
     * Prepare the component.
     *
     * @return void
     */
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        if ($this->appealID === null) {
            $this->appealID = $this->query()->value('id');
        }
    }

    /**
     * Show the first appeal of the other list.
     *
     * @return void
     */
    public function updatedStatus(): void
    {
        $this->limit = self::PAGE_SIZE;
        $this->appealID = $this->query()->value('id');
        $this->response = '';
        $this->resetErrorBag();
    }

    /**
     * The appeals of the list.
     *
     * @return Collection
     */
    #[Computed]
    public function appeals(): Collection
    {
        return $this->query()
            ->with(['timeout' => fn ($query) => $query->with(['user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile))])])
            ->limit($this->limit + 1)
            ->get();
    }

    /**
     * The number of appeals waiting for a reply.
     *
     * @return int
     */
    #[Computed]
    public function waitingCount(): int
    {
        return TimeoutAppeal::whereNull('responded_at')->count();
    }

    /**
     * The appeal shown.
     *
     * @return TimeoutAppeal|null
     */
    #[Computed]
    public function appeal(): ?TimeoutAppeal
    {
        return $this->appealID === null ? null : TimeoutAppeal::with([
            'respondedBy:id,username',
            'timeout' => fn ($query) => $query->with([
                'user' => fn ($query) => $query->select(['id', 'username', 'slug'])->with(EntryPresentation::withImages(MediaCollection::Profile)),
                'issuedBy:id,username',
            ]),
        ])->find($this->appealID);
    }

    /**
     * Show an appeal.
     *
     * @param int $appealID
     *
     * @return void
     */
    public function select(int $appealID): void
    {
        $this->appealID = $appealID;
        $this->response = '';
        $this->resetErrorBag();
        unset($this->appeal);
    }

    /**
     * Load more appeals into the list.
     *
     * @return void
     */
    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
        unset($this->appeals);
    }

    /**
     * Reply and end the timeout.
     *
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function revoke(TimeoutService $timeoutService): void
    {
        $this->answer(true, $timeoutService);
    }

    /**
     * Reply and keep the timeout.
     *
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function keep(TimeoutService $timeoutService): void
    {
        $this->answer(false, $timeoutService);
    }

    /**
     * Delete an answered appeal.
     *
     * @return void
     */
    public function delete(): void
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can('moderate'), 403);

        $appeal = TimeoutAppeal::whereNotNull('responded_at')->findOrFail($this->appealID);

        DB::transaction(function () use ($appeal, $staffMember) {
            StaffAction::record(StaffActionKind::DeleteAppeal, $appeal, $staffMember, [
                'user_id' => (int) $appeal->timeout?->user_id,
                'message' => $appeal->message,
                'response' => $appeal->response,
            ]);
            $appeal->delete();
        });

        unset($this->appeals, $this->appeal);
        $this->appealID = $this->query()->value('id');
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
     * The query of the list's appeals, newest first.
     *
     * @return Builder
     */
    private function query(): Builder
    {
        return TimeoutAppeal::query()
            ->when($this->status === 'answered', fn ($query) => $query->whereNotNull('responded_at'), fn ($query) => $query->whereNull('responded_at'))
            ->orderByDesc('id');
    }

    /**
     * Reply to the appeal shown and keep or end its timeout.
     *
     * @param bool           $isRevoking
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    private function answer(bool $isRevoking, TimeoutService $timeoutService): void
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can('moderate'), 403);

        $this->resetErrorBag();
        $response = trim($this->response);
        $validator = Validator::make(['response' => $response], [
            'response' => ['required', 'string', 'max:2000'],
        ], [
            'response.required' => __('Write a reply to the appeal.'),
        ]);

        if ($validator->fails()) {
            $this->addError('response', $validator->errors()->first());
            return;
        }

        $appeal = TimeoutAppeal::with('timeout.user')->whereNull('responded_at')->findOrFail($this->appealID);

        if ($appeal->timeout?->user_id === $staffMember->id) {
            $this->addError('response', __('Another staff member has to answer your own appeal.'));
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

        $this->response = '';
        unset($this->appeals, $this->appeal, $this->waitingCount);
        $this->appealID = $this->query()->value('id');
    }
}
