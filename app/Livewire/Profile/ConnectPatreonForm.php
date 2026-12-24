<?php

namespace App\Livewire\Profile;

use App\Traits\Web\Auth\ConfirmsPasswords;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ConnectPatreonForm extends Component
{
    use ConfirmsPasswords;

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
     * Sends the user to Patreon to connect their account.
     *
     * @return void
     */
    public function connectPatreon(): void
    {
        $this->ensurePasswordIsConfirmed();

        $this->redirectRoute('patreon.connect');
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        return view('livewire.profile.connect-patreon-form');
    }
}
