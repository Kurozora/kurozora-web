<?php

namespace App\Livewire\Profile;

use App\Models\User;
use App\Services\EntitlementService;
use App\Traits\Web\Auth\ConfirmsIdentity;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class UnlinkUserForm extends Component
{
    use ConfirmsIdentity;

    /**
     * The object containing the user data.
     *
     * @var User
     */
    public User $user;

    /**
     * Indicates if user disconnecting is being confirmed.
     *
     * @var bool
     */
    public bool $confirmingUserDisconnect = false;

    /**
     * The user's current password.
     *
     * @var string
     */
    public string $password = '';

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
     * Confirm that the user would like to disconnect their account.
     *
     * @return void
     */
    public function confirmUserDisconnect(): void
    {
        $this->resetErrorBag();

        $this->password = '';

        $this->dispatch('confirming-disconnect-user');

        $this->confirmingUserDisconnect = true;
    }

    /**
     * Disconnect the child user.
     *
     * @return void
     * @throws ValidationException
     */
    public function disconnectUser(): void
    {
        $this->authorize('view_settings', $this->user);

        $this->resetErrorBag();

        $this->ensureIdentityIsConfirmed($this->password);

        // Remove parent_id from the child's account
        $this->user->update([
            'parent_id' => null
        ]);

        EntitlementService::refreshFlags($this->user);

        session()->flash('message', __('Child account disconnected successfully.'));

        $this->redirectRoute('profile.settings.account', navigate: true);
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.unlink-user-form');
    }
}

