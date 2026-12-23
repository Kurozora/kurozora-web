<?php

namespace App\Livewire\Staff;

use App\Enums\MediaCollection;
use App\Models\TimeoutAppeal;
use App\Services\TimeoutAppealService;
use App\Support\EntryPresentation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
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
        return app(TimeoutAppealService::class)->waitingCount();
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
     * @param TimeoutAppealService $timeoutAppealService
     *
     * @return void
     * @throws ValidationException
     */
    public function revoke(TimeoutAppealService $timeoutAppealService): void
    {
        $this->answer(true, $timeoutAppealService);
    }

    /**
     * Reply and keep the timeout.
     *
     * @param TimeoutAppealService $timeoutAppealService
     *
     * @return void
     * @throws ValidationException
     */
    public function keep(TimeoutAppealService $timeoutAppealService): void
    {
        $this->answer(false, $timeoutAppealService);
    }

    /**
     * Delete an answered appeal.
     *
     * @param TimeoutAppealService $timeoutAppealService
     *
     * @return void
     */
    public function delete(TimeoutAppealService $timeoutAppealService): void
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can('moderate'), 403);

        $timeoutAppealService->delete((int) $this->appealID, $staffMember);

        unset($this->appeals, $this->appeal);
        $this->appealID = $this->query()->value('id');
    }

    /**
     * Whether a reply is written but not sent.
     *
     * @return bool
     */
    #[Computed]
    public function hasUnsavedChanges(): bool
    {
        return $this->appealID !== null && trim($this->response) !== '';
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
        return app(TimeoutAppealService::class)->appeals($this->status === 'answered');
    }

    /**
     * Reply to the appeal shown and keep or end its timeout.
     *
     * @param bool                 $isRevoking
     * @param TimeoutAppealService $timeoutAppealService
     *
     * @return void
     * @throws ValidationException
     */
    private function answer(bool $isRevoking, TimeoutAppealService $timeoutAppealService): void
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

        $timeoutAppealService->answer((int) $this->appealID, $response, $isRevoking, $staffMember);

        $this->response = '';
        unset($this->appeals, $this->appeal, $this->waitingCount);
        $this->appealID = $this->query()->value('id');
    }
}
