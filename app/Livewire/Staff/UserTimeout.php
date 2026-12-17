<?php

namespace App\Livewire\Staff;

use App\Enums\TimeoutDuration;
use App\Enums\TimeoutReason;
use App\Models\Timeout;
use App\Models\User;
use App\Services\TimeoutService;
use BenSampo\Enum\Rules\EnumValue;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class UserTimeout extends Component
{
    /**
     * The user the timeout is about.
     *
     * @var User $user
     */
    #[Locked]
    public User $user;

    /**
     * How long the new timeout lasts.
     *
     * @var string $duration
     */
    public string $duration = '';

    /**
     * Why the user is timed out.
     *
     * @var string $reason
     */
    public string $reason = '';

    /**
     * The note staff keep with the timeout.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Prepare the component.
     *
     * @param User $user
     *
     * @return void
     */
    public function mount(User $user): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $this->user = $user;
    }

    /**
     * The user's active timeout.
     *
     * @return Timeout|null
     */
    #[Computed]
    public function activeTimeout(): ?Timeout
    {
        return $this->user->timeouts()
            ->active()
            ->with('issuedBy:id,username')
            ->latest('id')
            ->first();
    }

    /**
     * Why the user can't be timed out from here.
     *
     * @return string|null
     */
    #[Computed]
    public function blocker(): ?string
    {
        return match (true) {
            $this->user->id === auth()->id() => __('You can’t time yourself out.'),
            $this->user->holdsUserRoles() => __('Staff accounts can’t be timed out. Remove their roles first.'),
            default => null,
        };
    }

    /**
     * Put the user in a timeout.
     *
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function issue(TimeoutService $timeoutService): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);
        abort_if($this->blocker !== null, 403);

        $this->validate([
            'duration' => ['required', 'integer', new EnumValue(TimeoutDuration::class, false)],
            'reason' => ['required', 'integer', new EnumValue(TimeoutReason::class, false)],
            'note' => ['required', 'string', 'max:2000'],
        ], [
            'note.required' => __('Add a note saying why.'),
        ]);

        $timeoutService->issue($this->user, auth()->user(), (int) $this->duration, (int) $this->reason, trim($this->note));
        $this->reset('duration', 'reason', 'note');
        unset($this->activeTimeout);
    }

    /**
     * End the user's timeout.
     *
     * @param TimeoutService $timeoutService
     *
     * @return void
     */
    public function revoke(TimeoutService $timeoutService): void
    {
        abort_unless(auth()->user()?->can('moderate'), 403);

        $timeoutService->revoke($this->user, auth()->user());
        unset($this->activeTimeout);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.staff.user-timeout');
    }
}
