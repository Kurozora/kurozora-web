<?php

namespace App\Livewire\Profile;

use App\Contracts\UpdatesUserAccountInformation;
use App\Models\User;
use App\Services\EmailChangeService;
use App\Traits\Livewire\WithRateLimiting;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;
use Livewire\Component;

class UpdateAccountInformationForm extends Component
{
    use WithRateLimiting;

    /**
     * The object containing the user data.
     *
     * @var User $user
     */
    public User $user;

    /**
     * The component's state.
     *
     * @var array
     */
    public array $state = [];

    /**
     * The component's listeners.
     *
     * @var array
     */
    protected $listeners = [
        'refresh-component' => '$refresh'
    ];

    /**
     * The rate limit decay in seconds.
     *
     * @var int $rateLimitDecay
     */
    protected int $rateLimitDecay = 90;

    /**
     * Prepare the component.
     *
     * @param $user
     *
     * @return void
     */
    public function mount($user): void
    {
        $state = $user->only(['slug', 'email']);

        $this->user = $user;
        $this->state = [
            'username' => $state['slug'],
            'email' => $state['email']
        ];
    }

    /**
     * Update the user's account information.
     *
     * @param UpdatesUserAccountInformation $updater
     *
     * @return void
     */
    public function updateAccountInformation(UpdatesUserAccountInformation $updater): void
    {
        $this->authorize('update', $this->user);

        $this->resetErrorBag();

        $updater->update($this->user, $this->state);

        $this->state['email'] = $this->user->email;

        $this->dispatch('saved');
    }

    /**
     * Send a new email verification link to the user.
     *
     * @return void
     */
    public function resendVerificationEmail(): void
    {
        $this->authorize('update', $this->user);

        $this->resetErrorBag();

        if ($this->user->hasVerifiedEmail()) {
            return;
        }

        $this->rateLimit(1, $this->rateLimitDecay);

        $this->user->sendEmailVerificationNotification();

        $this->dispatch('verification-link-sent');
    }

    /**
     * Whether the user has verified their email address.
     *
     * @return bool
     */
    public function getHasVerifiedEmailProperty(): bool
    {
        return $this->user->hasVerifiedEmail();
    }

    /**
     * Get the email address the user is changing to.
     *
     * @return string|null
     */
    public function getPendingEmailProperty(): ?string
    {
        return app(EmailChangeService::class)->pendingEmail($this->user);
    }

    /**
     * Whether the user can change their username.
     *
     * @return bool
     */
    public function getCanChangeUsernameProperty(): bool
    {
        return $this->user->is_subscribed || $this->user->can_change_username;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.update-account-information-form');
    }
}
