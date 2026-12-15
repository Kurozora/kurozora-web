<?php

namespace App\Livewire\Staff;

use App\Enums\ChangeStatus;
use App\Enums\TimeoutDuration;
use App\Enums\TimeoutReason;
use App\Models\ContributionChange;
use App\Models\User;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContributorTools extends Component
{
    use ConfirmsIdentity;

    /**
     * How far back each period reaches, in hours.
     *
     * @var array
     */
    const array PERIOD_HOURS = [
        'hour' => 1,
        'day' => 24,
        'week' => 168,
        'month' => 720,
    ];

    /**
     * The user the tools act on.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * How far back a rollback or freeze reaches.
     *
     * @var string $period
     */
    public string $period = 'day';

    /**
     * Why the user is rolled back or frozen.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * How long a freeze keeps the user in a timeout.
     *
     * @var int $duration
     */
    public int $duration = TimeoutDuration::SevenDays;

    /**
     * The reason a freeze gives for the timeout.
     *
     * @var int|null $reasonKey
     */
    public ?int $reasonKey = null;

    /**
     * The staff member's current password, when it confirms their identity.
     *
     * @var string $password
     */
    public string $password = '';

    /**
     * Whether a rollback or freeze is being set up.
     *
     * @var bool $isRollingBack
     */
    public bool $isRollingBack = false;

    /**
     * Whether the rollback being set up also puts the user in a timeout.
     *
     * @var bool $isFreezing
     */
    #[Locked]
    public bool $isFreezing = false;

    /**
     * Whether a reset to Newcomer is being confirmed.
     *
     * @var bool $isResetting
     */
    public bool $isResetting = false;

    /**
     * What the last action did.
     *
     * @var string|null $result
     */
    #[Locked]
    public ?string $result = null;

    /**
     * The title and field of each change the last rollback left in place.
     *
     * @var array $skippedChanges
     */
    #[Locked]
    public array $skippedChanges = [];

    /**
     * Prepare the component.
     *
     * @param User $user
     *
     * @return void
     */
    public function mount(User $user): void
    {
        $this->user = $user;
    }

    /**
     * Set up a rollback, or a freeze when it also puts the user in a timeout.
     *
     * @param bool $isFreezing
     *
     * @return void
     */
    public function startRollback(bool $isFreezing = false): void
    {
        abort_unless(auth()->user()?->can($isFreezing ? 'administer' : 'edit-catalog'), 403);

        $this->resetErrorBag();
        $this->isFreezing = $isFreezing;
        $this->note = '';
        $this->password = '';
        $this->result = null;
        $this->skippedChanges = [];
        $this->dispatch('confirming-rollback');
        $this->isRollingBack = true;
    }

    /**
     * Run the rollback or freeze once the staff member confirmed it's them.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     * @throws ValidationException
     */
    public function rollBack(ContributionService $contributionService): void
    {
        $staffMember = auth()->user();
        abort_unless($staffMember?->can($this->isFreezing ? 'administer' : 'edit-catalog'), 403);

        $this->resetErrorBag();

        Validator::make([
            'period' => $this->period,
            'note' => $this->note,
            'duration' => $this->duration,
            'reasonKey' => $this->reasonKey,
        ], [
            'period' => ['required', Rule::in([...array_keys(self::PERIOD_HOURS), 'all'])],
            'note' => ['required', 'string', 'max:1000'],
            'duration' => $this->isFreezing ? ['required', Rule::in(TimeoutDuration::getValues())] : [],
            'reasonKey' => $this->isFreezing ? ['required', Rule::in(TimeoutReason::getValues())] : [],
        ], [], ['reasonKey' => __('reason')])->validate();

        $this->ensureIdentityIsConfirmed($this->password);
        $this->password = '';

        try {
            $skippedChanges = $this->isFreezing
                ? $contributionService->freezeUser($this->user, $this->since(), $staffMember, trim($this->note), $this->duration, $this->reasonKey)
                : $contributionService->rollbackUser($this->user, $this->since(), $staffMember, trim($this->note));
        } catch (AuthorizationException|HttpException $exception) {
            $this->addError('note', $exception->getMessage());
            return;
        }

        $this->isRollingBack = false;
        $this->result = $skippedChanges->isEmpty()
            ? __('Done. Every change in the period was reverted.')
            : trans_choice('{1} Done. :count change was left in place because a later change touched its field.|[2,*] Done. :count changes were left in place because a later change touched their fields.', $skippedChanges->count());
        $formatter = ContributionFormatter::forChanges($skippedChanges);
        $this->skippedChanges = $skippedChanges
            ->map(fn (ContributionChange $change) => [
                'title' => $change->contribution->model?->title ?? __('Unknown Title'),
                'field' => $formatter->fieldName($change->contribution, $change),
            ])
            ->values()
            ->all();
    }

    /**
     * Ask to confirm sending the user back to Newcomer.
     *
     * @return void
     */
    public function startReset(): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $this->resetErrorBag();
        $this->result = null;
        $this->isResetting = true;
    }

    /**
     * Send the user back to the Newcomer tier.
     *
     * @param ContributionService $contributionService
     *
     * @return void
     */
    public function resetTier(ContributionService $contributionService): void
    {
        $moderator = auth()->user();
        abort_unless($moderator?->can('moderate'), 403);

        try {
            $contributionService->resetContributorTier($this->user, $moderator);
        } catch (AuthorizationException $exception) {
            $this->isResetting = false;
            $this->addError('tools', $exception->getMessage());
            return;
        }

        $this->user->refresh();
        $this->isResetting = false;
        $this->result = __('Sent back to Newcomer.');
    }

    /**
     * The number of changes a rollback over the chosen period would revert and withdraw.
     *
     * @return array
     */
    #[Computed]
    public function rollbackCounts(): array
    {
        $contributionService = app(ContributionService::class);

        return [
            'reverted' => $contributionService->rollbackChanges($this->user, $this->since())->count(),
            'withdrawn' => ContributionChange::awaitingReview()
                ->whereRelation('contribution', 'user_id', '=', $this->user->id)
                ->count(),
        ];
    }

    /**
     * Where the user stands as a contributor.
     *
     * @return array
     */
    #[Computed]
    public function summary(): array
    {
        $counts = ContributionChange::whereRelation('contribution', function ($query) {
            $query->where('user_id', '=', $this->user->id)
                ->whereNull('import_run_id');
        })
            ->selectRaw('status, COUNT(*) AS count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return [
            'tier' => $this->user->effectiveContributorTier()->description,
            'earnedTier' => $this->user->contributor_tier?->description,
            'pending' => (int) ($counts[ChangeStatus::Pending] ?? 0),
            'applied' => (int) ($counts[ChangeStatus::Applied] ?? 0),
            'rejected' => (int) ($counts[ChangeStatus::Rejected] ?? 0),
        ];
    }

    /**
     * The periods a rollback or freeze can reach back over.
     *
     * @return array
     */
    #[Computed]
    public function periods(): array
    {
        return [
            'hour' => __('Last Hour'),
            'day' => __('Last 24 Hours'),
            'week' => __('Last 7 Days'),
            'month' => __('Last 30 Days'),
            'all' => __('All Time'),
        ];
    }

    /**
     * The start of the chosen period.
     *
     * @return Carbon
     */
    private function since(): Carbon
    {
        return array_key_exists($this->period, self::PERIOD_HOURS)
            ? now()->subHours(self::PERIOD_HOURS[$this->period])
            : Carbon::createFromTimestamp(0);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.contributor-tools', [
            'durations' => TimeoutDuration::asSelectArray(),
            'reasons' => TimeoutReason::asSelectArray(),
        ]);
    }
}
