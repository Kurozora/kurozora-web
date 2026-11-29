<?php

namespace App\Livewire\Profile;

use App\Contracts\UpdatesUserPasswords;
use App\Traits\Web\Auth\ConfirmsPasswords;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class UpdatePasswordForm extends Component
{
    use ConfirmsPasswords;

    /**
     * The component's state.
     *
     * @var array
     */
    public array $state = [
        'password'              => '',
        'password_confirmation' => '',
    ];

    /**
     * Whether a recent confirmation skips asking again.
     *
     * @return bool
     */
    protected function reusesPasswordConfirmation(): bool
    {
        return false;
    }

    /**
     * Update the user's password.
     *
     * @param UpdatesUserPasswords $updater
     * @return void
     */
    public function updatePassword(UpdatesUserPasswords $updater): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->resetErrorBag();

        $updater->update(auth()->user(), $this->state);

        $this->state = [
            'password' => '',
            'password_confirmation' => '',
        ];

        $this->dispatch('saved');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.update-password-form');
    }
}
